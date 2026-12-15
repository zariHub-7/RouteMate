<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM Emergency_Contacts WHERE user_id = ? ORDER BY priority_level ASC, contact_id ASC");
$stmt->execute([$userId]);
$contacts = $stmt->fetchAll();

$alertJourneyId = (int)($_GET['alert'] ?? 0);

$pageTitle = 'Emergency Contacts';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">Safety</span><h1>Emergency contacts</h1><p>People we notify if you send an emergency alert during a journey.</p></div></div>

<?php if ($alertJourneyId): ?>
<div class="card" style="border:2px solid var(--danger-light);margin-bottom:20px;">
  <div class="card-title" style="color:var(--danger);">Send emergency alert for journey #<?= $alertJourneyId ?></div>
  <p class="text-secondary" style="font-size:12.8px;">This notifies your priority-1 emergency contact and logs the alert. This is a demo control — it does not contact real emergency services.</p>
  <form action="actions/emergency-contact-action.php" method="POST">
    <?php csrf_field(); ?>
    <input type="hidden" name="op" value="send_alert">
    <input type="hidden" name="journey_id" value="<?= $alertJourneyId ?>">
    <button type="submit" class="btn btn-danger btn-block" data-confirm="This immediately notifies your emergency contacts." data-confirm-title="Send emergency alert?" data-confirm-label="Send alert" data-danger="true"><i class="fa-solid fa-triangle-exclamation"></i> Send emergency alert now</button>
  </form>
</div>
<?php endif; ?>

<div class="grid grid-2">
  <?php foreach ($contacts as $c): ?>
  <div class="card">
    <div class="flex-between">
      <div><div style="font-weight:700;font-size:14px;"><?= e($c['contact_name']) ?></div><div class="text-faint"><?= e($c['relationship'] ?? '') ?></div></div>
      <?php if ((int)$c['priority_level'] === 1): ?><span class="badge badge-info">Primary</span><?php endif; ?>
    </div>
    <div class="divider"></div>
    <div class="text-secondary" style="font-size:12.6px;"><i class="fa-solid fa-phone"></i> <?= e($c['phone_number']) ?></div>
    <?php if ($c['email']): ?><div class="text-secondary mt-sm" style="font-size:12.6px;"><i class="fa-solid fa-envelope"></i> <?= e($c['email']) ?></div><?php endif; ?>
    <div class="flex gap-sm mt-md">
      <button class="btn btn-secondary btn-sm" onclick="document.getElementById('edit-<?= $c['contact_id'] ?>').classList.toggle('open-form')"><i class="fa-solid fa-pen"></i> Edit</button>
      <form action="actions/emergency-contact-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="delete"><input type="hidden" name="contact_id" value="<?= $c['contact_id'] ?>"><button class="btn btn-ghost btn-sm" style="color:var(--danger);" data-confirm="You can add them again later if needed." data-confirm-title="Remove <?= e($c['contact_name']) ?>?" data-confirm-label="Remove" data-danger="true"><i class="fa-solid fa-trash"></i></button></form>
    </div>
    <form action="actions/emergency-contact-action.php" method="POST" id="edit-<?= $c['contact_id'] ?>" style="display:none;margin-top:12px;">
      <?php csrf_field(); ?>
      <input type="hidden" name="op" value="update"><input type="hidden" name="contact_id" value="<?= $c['contact_id'] ?>">
      <div class="form-row">
        <div class="field"><label>Name</label><input class="form-input" name="contact_name" value="<?= e($c['contact_name']) ?>" required></div>
        <div class="field"><label>Relationship</label><input class="form-input" name="relationship" value="<?= e($c['relationship'] ?? '') ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Phone</label><input class="form-input" name="phone_number" value="<?= e($c['phone_number']) ?>" required></div>
        <div class="field"><label>Email</label><input class="form-input" type="email" name="email" value="<?= e($c['email'] ?? '') ?>"></div>
      </div>
      <div class="field"><label>Priority (1 = primary)</label><input class="form-input" type="number" min="1" max="5" name="priority_level" value="<?= (int)$c['priority_level'] ?>"></div>
      <button class="btn btn-primary btn-sm">Save</button>
    </form>
  </div>
  <?php endforeach; ?>

  <div class="card" style="border-style:dashed;">
    <div class="card-title">Add emergency contact</div>
    <form action="actions/emergency-contact-action.php" method="POST">
      <?php csrf_field(); ?><input type="hidden" name="op" value="create">
      <div class="form-row">
        <div class="field"><label>Contact name</label><input class="form-input" name="contact_name" required></div>
        <div class="field"><label>Relationship</label><input class="form-input" name="relationship" placeholder="Mother, Brother, Friend…"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Phone number</label><input class="form-input" name="phone_number" required></div>
        <div class="field"><label>Email</label><input class="form-input" type="email" name="email"></div>
      </div>
      <div class="field"><label>Priority (1 = primary)</label><input class="form-input" type="number" min="1" max="5" value="1" name="priority_level"></div>
      <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-plus"></i> Add contact</button>
    </form>
  </div>
</div>
<style>.open-form{display:block !important;}</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
