<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
// Destination is fixed to the university for this deployment — RouteMate
// is single-campus (NSU), so students only ever commute TO campus, they
// don't pick an arbitrary destination.
$nsuLocation = $pdo->query("SELECT location_id, location_name FROM Locations WHERE location_name LIKE 'North South University%' LIMIT 1")->fetch();
$locations = $pdo->query("SELECT location_id, location_name, area FROM Locations WHERE location_id != " . (int)($nsuLocation['location_id'] ?? 0) . " ORDER BY location_name")->fetchAll();
$transports = $pdo->query("SELECT transport_id, transport_name, description FROM Transportation_Methods WHERE status = 'Active' ORDER BY transport_name")->fetchAll();

$transportIcons = ['Car' => 'fa-car', 'CNG' => 'fa-motorcycle'];

$pageTitle = 'Create Commute Request';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header">
  <div><span class="eyebrow">Commute requests</span><h1>Create a commute request</h1><p>Tell RouteMate about your trip — we'll search for compatible, verified partners automatically.</p></div>
  <a href="my-requests.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-list"></i> My requests</a>
</div>

<form action="actions/create-request-action.php" method="POST">
  <?php csrf_field(); ?>
  <div class="grid grid-2">
    <div class="card">
      <div class="card-title">Route details</div>
      <div class="form-row">
        <div class="field">
          <label for="pickup_location_id">Starting location</label>
          <select class="form-input" name="pickup_location_id" id="pickup_location_id" required>
            <option value="">Select a location</option>
            <?php foreach ($locations as $l): ?><option value="<?= (int)$l['location_id'] ?>"><?= e($l['location_name']) ?> (<?= e($l['area']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="drop_location_id">Destination</label>
          <input class="form-input" type="text" value="<?= e($nsuLocation['location_name'] ?? 'North South University (NSU) Campus') ?>" disabled>
          <input type="hidden" name="drop_location_id" value="<?= (int)($nsuLocation['location_id'] ?? 0) ?>">
          <p class="hint">RouteMate currently matches commutes to NSU only.</p>
        </div>
      </div>

      <div class="card-title mt-md">Schedule &amp; timing</div>
      <div class="form-row">
        <div class="field"><label for="travel_date">Travel date</label><input class="form-input" type="date" name="travel_date" id="travel_date" required min="<?= date('Y-m-d') ?>"></div>
        <div class="field"><label for="departure_time">Departure time</label><input class="form-input" type="time" name="departure_time" id="departure_time" required></div>
      </div>
      <div class="field">
        <label for="flexible_minutes">Flexible time window</label>
        <select class="form-input" name="flexible_minutes" id="flexible_minutes">
          <option value="0">Exact time only</option>
          <option value="15" selected>± 15 minutes</option>
          <option value="30">± 30 minutes</option>
          <option value="60">± 60 minutes</option>
        </select>
      </div>

      <div class="card-title mt-md">Trip preferences</div>
      <div class="form-row">
        <div class="field"><label for="available_seats">Available partner positions</label><input class="form-input" type="number" name="available_seats" id="available_seats" min="1" max="6" value="2" required></div>
        <div class="field">
          <label for="trip_frequency">Trip frequency</label>
          <select class="form-input" name="trip_frequency" id="trip_frequency">
            <option value="One-time">One-time trip</option><option value="Daily">Daily</option><option value="Weekdays">Weekdays</option><option value="Weekly">Weekly</option>
          </select>
        </div>
      </div>
      <div class="field"><label for="notes">Notes or special instructions</label><textarea class="form-input" name="notes" id="notes" maxlength="500" placeholder="e.g. Meeting near the main gate…"></textarea></div>

      <button type="submit" class="btn btn-primary btn-block">Post commute request</button>
    </div>

    <div>
      <div class="card mb-md" style="margin-bottom:16px;">
        <div class="card-title">Preferred transportation</div>
        <div class="transport-grid mt-sm">
          <?php foreach ($transports as $i => $t): ?>
          <label class="transport-card <?= $i === 0 ? 'selected' : '' ?>">
            <input type="radio" name="transport_id" value="<?= (int)$t['transport_id'] ?>" <?= $i === 0 ? 'checked' : '' ?>>
            <i class="fa-solid <?= e($transportIcons[$t['transport_name']] ?? 'fa-route') ?>"></i>
            <div class="name"><?= e($t['transport_name']) ?></div>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-title">Safety &amp; partner preferences</div>
        <label class="checkline"><input type="checkbox" name="prefer_same_gender" value="1"> Same-gender partner only</label>
        <label class="checkline"><input type="checkbox" name="verified_only" value="1" checked> Verified students only</label>
        <div class="field mt-sm">
          <label for="min_partner_rating">Minimum partner rating</label>
          <select class="form-input" name="min_partner_rating" id="min_partner_rating">
            <option value="0">No minimum</option><option value="3.5">3.5+</option><option value="4.0" selected>4.0+</option><option value="4.5">4.5+</option>
          </select>
        </div>
        <p class="hint">These filters are enforced by the matching algorithm — a request marked "verified students only" will never be matched to an unverified student.</p>
      </div>
    </div>
  </div>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
