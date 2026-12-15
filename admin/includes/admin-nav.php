<?php
/**
 * admin/includes/admin-nav.php
 * Included by every admin/*.php page AFTER require_admin() has passed.
 * Typing an admin URL directly is never enough — require_admin()
 * (includes/auth.php) checks the Administrator table on every request.
 */
$adminUser = current_user();
$adminPage = basename($_SERVER['SCRIPT_NAME']);
$adminLinks = [
    'dashboard.php' => ['Overview', 'fa-gauge'],
    'verifications.php' => ['Verifications', 'fa-shield-halved'],
    'reports.php' => ['User Reports', 'fa-flag'],
    'users.php' => ['Users', 'fa-users'],
];
?>
<header class="navbar">
  <div class="navbar__inner">
    <a href="dashboard.php" class="navbar__brand"><span class="mark"><i class="fa-solid fa-user-shield"></i></span> RouteMate Admin</a>
    <nav class="navbar__links">
      <?php foreach ($adminLinks as $href => [$label, $icon]): ?>
        <a href="<?= e($href) ?>" class="<?= $adminPage === $href ? 'active' : '' ?>"><i class="fa-solid <?= e($icon) ?>"></i> <?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="navbar__right">
      <a href="../dashboard.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Student view</a>
      <a href="../logout.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    </div>
  </div>
</header>
<div class="app-main">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
<?php $GLOBALS['appShellOpen'] = true; ?>
