<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$pdo = get_db();
$transports = $pdo->query("SELECT transport_id, transport_name FROM Transportation_Methods WHERE status='Active' ORDER BY transport_name")->fetchAll();
$locations = $pdo->query("SELECT location_id, location_name FROM Locations ORDER BY location_name")->fetchAll();

$pageTitle = 'Edit Profile';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">You</span><h1>Edit profile</h1></div></div>

<form action="actions/profile-update.php" method="POST" enctype="multipart/form-data" class="grid grid-3">
  <?php csrf_field(); ?>
  <div class="card" style="text-align:center;">
    <div class="avatar avatar-lg" style="margin:0 auto 12px;">
      <?php if ($user['profile_picture']): ?><img src="<?= BASE_URL ?>/<?= e($user['profile_picture']) ?>" alt=""><?php else: ?><?= e(initials($user['full_name'])) ?><?php endif; ?>
    </div>
    <div class="upload-box">
      <i class="fa-solid fa-camera" style="color:var(--text-faint);"></i>
      <p><strong style="color:var(--primary);">Change photo</strong> — JPG, PNG or WEBP, up to 3MB</p>
      <input type="file" name="profile_picture" accept="image/png,image/jpeg,image/webp" style="margin-top:8px;">
    </div>
  </div>

  <div class="card" style="grid-column:span 2;">
    <div class="card-title">Profile information</div>
    <div class="form-row">
      <div class="field"><label for="full_name">Full name</label><input class="form-input" type="text" name="full_name" id="full_name" required maxlength="100" value="<?= e($user['full_name']) ?>"></div>
      <div class="field"><label for="phone_number">Phone number</label><input class="form-input" type="tel" name="phone_number" id="phone_number" required value="<?= e($user['phone_number']) ?>"></div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="gender">Gender</label>
        <select class="form-input" name="gender" id="gender">
          <option value="">Prefer not to say</option>
          <?php foreach (['Male', 'Female', 'Other'] as $g): ?><option value="<?= $g ?>" <?= $user['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="department">Department</label><input class="form-input" type="text" name="department" id="department" maxlength="100" value="<?= e($user['department'] ?? '') ?>"></div>
    </div>
    <div class="field"><label for="bio">Short biography</label><textarea class="form-input" name="bio" id="bio" maxlength="500"><?= e($user['bio'] ?? '') ?></textarea></div>
    <div class="form-row">
      <div class="field">
        <label for="transport_id">Preferred transport</label>
        <select class="form-input" name="transport_id" id="transport_id">
          <option value="">Not set</option>
          <?php foreach ($transports as $t): ?><option value="<?= (int)$t['transport_id'] ?>" <?= (int)$user['transport_id'] === (int)$t['transport_id'] ? 'selected' : '' ?>><?= e($t['transport_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="location_id">Usual location</label>
        <select class="form-input" name="location_id" id="location_id">
          <option value="">Not set</option>
          <?php foreach ($locations as $l): ?><option value="<?= (int)$l['location_id'] ?>" <?= (int)$user['location_id'] === (int)$l['location_id'] ? 'selected' : '' ?>><?= e($l['location_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field"><label for="safety_preference">Safety preference notes</label><input class="form-input" type="text" name="safety_preference" id="safety_preference" maxlength="100" placeholder="e.g. Prefer well-lit meeting points" value="<?= e($user['safety_preference'] ?? '') ?>"></div>
    <div class="flex gap-sm mt-sm">
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a href="profile.php" class="btn btn-secondary">Cancel</a>
    </div>
  </div>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
