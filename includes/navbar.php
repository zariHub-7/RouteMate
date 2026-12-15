<?php
/**
 * includes/navbar.php
 * Requires auth.php to already be loaded and require_login() to have
 * passed. Reads the current user fresh from the DB so name/avatar/
 * counts are never stale hard-coded values.
 */
$navUser = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$unreadNotifs = unread_notification_count($navUser['user_id']);
$unreadMsgs = unread_message_count($navUser['user_id']);
$navLinks = [
    'dashboard.php' => ['Home', 'fa-house'],
    'matches.php' => ['Find Partner', 'fa-magnifying-glass'],
    'my-requests.php' => ['My Requests', 'fa-route'],
    'journeys.php' => ['Journeys', 'fa-van-shuttle'],
    'messages.php' => ['Messages', 'fa-message'],
];
$GLOBALS['appShellOpen'] = true; // tells footer.php to close the .app-main wrapper
?>
<header class="navbar">
  <div class="navbar__inner">
    <a href="dashboard.php" class="navbar__brand">
      <span class="mark"><i class="fa-solid fa-route"></i></span> RouteMate
    </a>
    <nav class="navbar__links">
      <?php foreach ($navLinks as $href => [$label, $icon]): ?>
        <a href="<?= e($href) ?>" class="<?= $currentPage === $href ? 'active' : '' ?>">
          <i class="fa-solid <?= e($icon) ?>"></i> <?= e($label) ?>
        </a>
      <?php endforeach; ?>
      <?php if (is_admin()): ?>
        <a href="admin/dashboard.php"><i class="fa-solid fa-user-shield"></i> Admin</a>
      <?php endif; ?>
    </nav>
    <div class="navbar__right">
      <a class="navbar__icon-btn" href="notifications.php" title="Notifications">
        <i class="fa-solid fa-bell"></i>
        <?php if ($unreadNotifs > 0): ?><span class="count"><?= $unreadNotifs > 9 ? '9+' : $unreadNotifs ?></span><?php endif; ?>
      </a>
      <a class="navbar__icon-btn" href="messages.php" title="Messages">
        <i class="fa-solid fa-message"></i>
        <?php if ($unreadMsgs > 0): ?><span class="count"><?= $unreadMsgs > 9 ? '9+' : $unreadMsgs ?></span><?php endif; ?>
      </a>
      <a href="profile.php" class="avatar avatar-sm" title="<?= e($navUser['full_name']) ?>">
        <?php if (!empty($navUser['profile_picture'])): ?>
          <img src="<?= BASE_URL ?>/<?= e($navUser['profile_picture']) ?>" alt="">
        <?php else: ?>
          <?= e(initials($navUser['full_name'])) ?>
        <?php endif; ?>
      </a>
      <a href="logout.php" class="btn btn-secondary btn-sm" title="Log out"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    </div>
  </div>
</header>
<div class="app-main">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>">
      <i class="fa-solid <?= $f['type'] === 'success' ? 'fa-circle-check' : ($f['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info') ?>"></i>
      <span><?= e($f['message']) ?></span>
    </div>
  <?php endforeach; ?>
