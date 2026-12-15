<?php
/**
 * includes/functions/matching.php
 * ---------------------------------------------------------------------
 * The route-matching algorithm. This is deliberately isolated in its
 * own file so it can be pointed to, read top-to-bottom, and explained
 * on its own — nothing UI-related happens here.
 *
 * SCORING FORMULA (documented per the project brief):
 *   Route compatibility        — 40%
 *   Departure-time compatibility — 25%
 *   Transportation compatibility — 15%
 *   Safety/preference compatibility — 10%
 *   Rating / verification       — 10%
 *   ------------------------------------
 *   Total (0–100), stored in Route_Matches.match_score
 *
 * Two requests are skipped entirely (never scored, never inserted)
 * if any MANDATORY condition fails:
 *   - same user
 *   - either user has blocked the other (Blocked_Users)
 *   - either account is not 'Active'
 *   - either Commute_Requests.status is not 'Active'
 *   - destinations are not even in the same city
 *   - request requires verified_only but the other user isn't 'Verified'
 *   - request requires prefer_same_gender but genders differ
 * ---------------------------------------------------------------------
 */

/**
 * Computes and stores Route_Matches rows for one newly created/updated
 * commute request, comparing it against every other Active request.
 * Called right after a request is inserted (create-request-action.php).
 */
function generate_matches_for_request(PDO $pdo, int $requestId): int
{
    $request = fetch_request_with_context($pdo, $requestId);
    if (!$request) {
        return 0;
    }

    $stmt = $pdo->prepare(
        "SELECT request_id FROM Commute_Requests
         WHERE status = 'Active' AND request_id != ? AND user_id != ?"
    );
    $stmt->execute([$requestId, $request['user_id']]);
    $candidateIds = array_column($stmt->fetchAll(), 'request_id');

    $created = 0;
    foreach ($candidateIds as $candidateId) {
        $candidate = fetch_request_with_context($pdo, $candidateId);
        if (!$candidate) continue;

        $score = calculate_match_score($request, $candidate);
        if ($score === null) {
            continue; // a mandatory filter failed — not a match
        }

        upsert_route_match($pdo, $requestId, $candidateId, $score);
        $created++;
    }

    return $created;
}

/** Pulls a Commute_Requests row plus everything the scoring function needs. */
function fetch_request_with_context(PDO $pdo, int $requestId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT cr.*, u.account_status,
                pl.area AS pickup_area, pl.city AS pickup_city,
                dl.area AS drop_area, dl.city AS drop_city,
                up.gender,
                sv.verification_status
         FROM Commute_Requests cr
         JOIN Users u ON u.user_id = cr.user_id
         LEFT JOIN Locations pl ON pl.location_id = cr.pickup_location_id
         LEFT JOIN Locations dl ON dl.location_id = cr.drop_location_id
         LEFT JOIN User_Profile up ON up.user_id = cr.user_id
         LEFT JOIN Student_Verifications sv ON sv.user_id = cr.user_id
         WHERE cr.request_id = ?"
    );
    $stmt->execute([$requestId]);
    return $stmt->fetch() ?: null;
}

/**
 * Returns a 0–100 score, or null if a mandatory filter excludes the pair.
 * $a is the request that "owns" the preferences being checked against $b,
 * and vice versa — both directions must pass for a valid match.
 */
function calculate_match_score(array $a, array $b): ?float
{
    // ---- Mandatory exclusions -----------------------------------------
    if ((int)$a['user_id'] === (int)$b['user_id']) return null;
    if ($a['account_status'] !== 'Active' || $b['account_status'] !== 'Active') return null;
    if ($a['status'] !== 'Active' || $b['status'] !== 'Active') return null;
    if (is_blocked_pair($a['user_id'], $b['user_id'])) return null;
    if (($a['drop_city'] ?? null) !== ($b['drop_city'] ?? null)) return null;

    if (!empty($a['verified_only']) && $b['verification_status'] !== 'Verified') return null;
    if (!empty($b['verified_only']) && $a['verification_status'] !== 'Verified') return null;

    if (!empty($a['prefer_same_gender']) && $a['gender'] && $b['gender'] && $a['gender'] !== $b['gender']) return null;
    if (!empty($b['prefer_same_gender']) && $a['gender'] && $b['gender'] && $a['gender'] !== $b['gender']) return null;

    $minRatingOfB = average_rating((int)$b['user_id']) ?? 70 / 20; // neutral default if unrated
    $minRatingOfA = average_rating((int)$a['user_id']) ?? 70 / 20;
    if ((float)$a['min_partner_rating'] > 0 && $minRatingOfB < (float)$a['min_partner_rating']) return null;
    if ((float)$b['min_partner_rating'] > 0 && $minRatingOfA < (float)$b['min_partner_rating']) return null;

    // ---- Weighted scoring -----------------------------------------------
    $routeScore = score_route($a, $b);              // 0-100
    $timeScore  = score_time($a, $b);                // 0-100
    $transportScore = ((int)$a['transport_id'] === (int)$b['transport_id'] && $a['transport_id']) ? 100 : 0;
    $safetyScore = score_safety($a, $b);             // 0-100
    $ratingScore = score_rating($a, $b);             // 0-100

    $total = $routeScore * 0.40
           + $timeScore * 0.25
           + $transportScore * 0.15
           + $safetyScore * 0.10
           + $ratingScore * 0.10;

    return round($total, 2);
}

function score_route(array $a, array $b): float
{
    if ((int)$a['pickup_location_id'] === (int)$b['pickup_location_id']
        && (int)$a['drop_location_id'] === (int)$b['drop_location_id']) {
        return 100;
    }
    if (($a['pickup_area'] ?? null) === ($b['pickup_area'] ?? null)) {
        return 60;
    }
    if (($a['pickup_city'] ?? null) === ($b['pickup_city'] ?? null)) {
        return 25;
    }
    return 0;
}

function score_time(array $a, array $b): float
{
    if (empty($a['departure_time']) || empty($b['departure_time'])) return 0;
    $minutesA = (int)date('H', strtotime($a['departure_time'])) * 60 + (int)date('i', strtotime($a['departure_time']));
    $minutesB = (int)date('H', strtotime($b['departure_time'])) * 60 + (int)date('i', strtotime($b['departure_time']));
    $gap = abs($minutesA - $minutesB);

    $tolerance = max((int)$a['flexible_minutes'], (int)$b['flexible_minutes'], 15);
    $score = 100 - ($gap / $tolerance) * 100;
    return max(0, round($score, 2));
}

function score_safety(array $a, array $b): float
{
    $score = 100;
    if ($a['verification_status'] !== 'Verified') $score -= 20;
    if ($b['verification_status'] !== 'Verified') $score -= 20;
    // Both requests carrying a same-gender preference and actually
    // matching on gender is treated as a small safety bonus rather than
    // required (the hard requirement was already enforced above).
    return max(0, $score);
}

function score_rating(array $a, array $b): float
{
    $ratingB = average_rating((int)$b['user_id']);
    $ratingA = average_rating((int)$a['user_id']);
    $pctB = $ratingB !== null ? ($ratingB / 5) * 100 : 70; // neutral default for new users
    $pctA = $ratingA !== null ? ($ratingA / 5) * 100 : 70;
    return round(($pctA + $pctB) / 2, 2);
}

function is_blocked_pair(int $userA, int $userB): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT 1 FROM Blocked_Users
         WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)
         LIMIT 1"
    );
    $stmt->execute([$userA, $userB, $userB, $userA]);
    return (bool)$stmt->fetch();
}

/**
 * Inserts a Route_Matches row, or updates the score if this pair
 * already exists (the pair_key UNIQUE constraint from migrations.sql
 * makes "already exists" easy to detect and handle safely).
 */
function upsert_route_match(PDO $pdo, int $requestId1, int $requestId2, float $score): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO Route_Matches (request_id_1, request_id_2, match_score, match_status, matched_at)
         VALUES (?, ?, ?, 'Pending', NOW())
         ON DUPLICATE KEY UPDATE match_score = VALUES(match_score), matched_at = NOW()"
    );
    $stmt->execute([$requestId1, $requestId2, $score]);
}
