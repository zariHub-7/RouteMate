<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect('dashboard.php');
$pageTitle = 'Log in';
$extraCss = ['auth'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
  <div class="auth-side">
    <a href="index.php" class="navbar__brand" style="color:#fff;"><span class="mark" style="background:var(--warning);"><i class="fa-solid fa-route"></i></span> RouteMate</a>
    <div>
      <h2 style="color:#fff;font-size:22px;max-width:340px;">Welcome back to your safer commute.</h2>
      <p style="color:#9FC6C2;font-size:13px;max-width:320px;">Log in to see your matches, messages and upcoming journeys.</p>
    </div>
    <div class="text-faint" style="color:#9FC6C2;">© <?= date('Y') ?> RouteMate</div>
  </div>
  <div class="auth-wrap">
    <div class="auth-card">
      <h2>Log in</h2>
      <p class="text-secondary" style="font-size:12.8px;margin-bottom:20px;">Enter your university email and password.</p>

      <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>

      <form action="actions/login-action.php" method="POST" autocomplete="off">
        <?php csrf_field(); ?>
        <div class="field">
          <label for="email">University email</label>
          <input class="form-input" type="email" id="email" name="email" required value="<?= e($_SESSION['old_email'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="form-input" type="password" id="password" name="password" required>
        </div>
        <div class="flex-between" style="margin:6px 0 18px;">
          <label class="checkline" style="margin:0;"><input type="checkbox" name="remember_me" checked> Remember me</label>
          <a href="#" style="font-size:12.4px;font-weight:600;" onclick="showToast('Password reset isn\'t wired up in this demo build.','info');return false;">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
      </form>
      <p class="text-secondary" style="text-align:center;font-size:12.6px;margin-top:16px;">New to RouteMate? <a href="register.php">Create an account</a></p>
    </div>
  </div>
</div>
<?php unset($_SESSION['old_email']); require_once __DIR__ . '/includes/footer.php'; ?>
