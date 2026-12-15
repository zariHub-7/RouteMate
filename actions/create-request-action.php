<?php
/**
 * actions/create-request-action.php
 * INSERT INTO Commute_Requests -> INSERT INTO Routes (distance/time
 * estimate) -> generate_matches_for_request() -> redirect to matches.php.
 * Everything happens in one transaction so a request is never left
 * without its route, and matching only ever runs against fully
 * committed data.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions/matching.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../create-request.php');
require_login();
require_csrf();

$userId = (int)$_SESSION['user_id'];
$pickup = (int)($_POST['pickup_location_id'] ?? 0);
$drop = (int)($_POST['drop_location_id'] ?? 0);
$date = $_POST['travel_date'] ?? '';
$time = $_POST['departure_time'] ?? '';
$transportId = (int)($_POST['transport_id'] ?? 0);
$flexMinutes = (int)($_POST['flexible_minutes'] ?? 0);
$seats = max(1, min(6, (int)($_POST['available_seats'] ?? 1)));
$frequency = in_array($_POST['trip_frequency'] ?? '', ['One-time', 'Daily', 'Weekdays', 'Weekly'], true) ? $_POST['trip_frequency'] : 'One-time';
$notes = trim($_POST['notes'] ?? '');
$sameGender = isset($_POST['prefer_same_gender']) ? 1 : 0;
$verifiedOnly = isset($_POST['verified_only']) ? 1 : 0;
$minRating = (float)($_POST['min_partner_rating'] ?? 0);

if (!$pickup || !$drop || !$date || !$time || !$transportId) {
    flash('error', 'Please fill in the route, schedule and transportation fields.');
    redirect('../create-request.php');
}
if ($pickup === $drop) {
    flash('error', 'Starting location and destination cannot be the same.');
    redirect('../create-request.php');
}
if (strtotime($date) < strtotime(date('Y-m-d'))) {
    flash('error', 'Travel date cannot be in the past.');
    redirect('../create-request.php');
}

$pdo = get_db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO Commute_Requests
            (user_id, pickup_location_id, drop_location_id, travel_date, departure_time, transport_id,
             available_seats, status, flexible_minutes, trip_frequency, notes,
             prefer_same_gender, verified_only, min_partner_rating, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', ?, ?, ?, ?, ?, ?, NOW())"
    );
    $stmt->execute([$userId, $pickup, $drop, $date, $time, $transportId, $seats, $flexMinutes, $frequency, $notes, $sameGender, $verifiedOnly, $minRating]);
    $requestId = (int)$pdo->lastInsertId();

    // Build the Routes row: a straight-line (haversine) distance
    // estimate between the two Locations, and a rough travel-time
    // estimate assuming ~20 km/h average city traffic speed. This is
    // a demo-grade estimate, not a real mapping/directions API call.
    $locStmt = $pdo->prepare("SELECT location_id, latitude, longitude FROM Locations WHERE location_id IN (?, ?)");
    $locStmt->execute([$pickup, $drop]);
    $coords = [];
    foreach ($locStmt->fetchAll() as $row) $coords[$row['location_id']] = $row;

    $distanceKm = null;
    $estimatedTime = 'Varies by traffic';
    if (isset($coords[$pickup]['latitude'], $coords[$drop]['latitude']) && $coords[$pickup]['latitude'] && $coords[$drop]['latitude']) {
        $distanceKm = haversine_km(
            (float)$coords[$pickup]['latitude'], (float)$coords[$pickup]['longitude'],
            (float)$coords[$drop]['latitude'], (float)$coords[$drop]['longitude']
        );
        $minutes = max(10, round(($distanceKm / 20) * 60));
        $estimatedTime = $minutes . ' min';
    }

    $pdo->prepare(
        "INSERT INTO Routes (request_id, start_location_id, destination_location_id, transport_id, estimated_distance, estimated_time, route_description)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    )->execute([$requestId, $pickup, $drop, $transportId, $distanceKm, $estimatedTime, "Auto-generated estimate for request #$requestId"]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Create request failed: ' . $e->getMessage());
    flash('error', 'Could not create your request. Please try again.');
    redirect('../create-request.php');
}

// Matching runs after commit, against fully saved data.
$matchCount = generate_matches_for_request($pdo, $requestId);

flash('success', "Commute request posted. Found {$matchCount} potential match(es).");
redirect('../matches.php?request_id=' . $requestId);

/** Great-circle distance between two lat/lng points, in kilometres. */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c, 2);
}
