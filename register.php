<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect('dashboard.php');

$pdo = get_db();
$universities = $pdo->query("SELECT university_id, university_name, email_domain FROM Universities ORDER BY university_name")->fetchAll();

$pageTitle = 'Create your account';
$extraCss = ['auth'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
  <div class="auth-side">
    <a href="index.php" class="navbar__brand" style="color:#fff;"><span class="mark" style="background:var(--warning);"><i class="fa-solid fa-route"></i></span> RouteMate</a>
    <div>
      <h2 style="color:#fff;font-size:22px;max-width:340px;">Verified students. Shared routes. Safer commutes.</h2>
      <div class="route-timeline" style="margin-top:24px;">
        <div class="step done"><div class="step-title" style="color:#fff;">Create your account</div><div class="step-meta" style="color:#9FC6C2;">Use your NSU email address</div></div>
        <div class="step"><div class="step-title" style="color:#fff;">Verify your student ID</div><div class="step-meta" style="color:#9FC6C2;">One quick upload, reviewed fast</div></div>
        <div class="step"><div class="step-title" style="color:#fff;">Start matching</div><div class="step-meta" style="color:#9FC6C2;">Find partners on your exact route</div></div>
      </div>
    </div>
    <div class="text-faint" style="color:#9FC6C2;">© <?= date('Y') ?> RouteMate</div>
  </div>
  <div class="auth-wrap">
    <div class="auth-card">
      <h2>Create your account</h2>
      <p class="text-secondary" style="font-size:12.8px;margin-bottom:20px;">Use your university email — you'll verify your student status right after.</p>

      <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>

      <form action="actions/register-action.php" method="POST" autocomplete="off">
        <?php csrf_field(); ?>
        <div class="field">
          <label for="full_name">Full name</label>
          <input class="form-input" type="text" id="full_name" name="full_name" required maxlength="100" value="<?= e($_SESSION['old']['full_name'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="university_id">University</label>
          <select class="form-input" id="university_id" name="university_id" required>
            <?php foreach ($universities as $u): ?>
              <option value="<?= (int)$u['university_id'] ?>"><?= e($u['university_name']) ?> (@<?= e($u['email_domain']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="email">University email</label>
          <input class="form-input" type="email" id="email" name="email" required placeholder="you@northsouth.edu" value="<?= e($_SESSION['old']['email'] ?? '') ?>">
          <p class="hint">Must match your selected university's email domain.</p>
        </div>
        <div class="field">
          <label for="phone_number">Phone number</label>
          <input class="form-input" type="tel" id="phone_number" name="phone_number" required placeholder="+880 1XXX-XXXXXX">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="form-input" type="password" id="password" name="password" required minlength="8">
        </div>
        <div class="field">
          <label for="confirm_password">Confirm password</label>
          <input class="form-input" type="password" id="confirm_password" name="confirm_password" required minlength="8">
        </div>
        <label class="checkline"><input type="checkbox" name="agree_terms" required> I agree to RouteMate's Terms and Safety Guidelines</label>
        <button type="submit" class="btn btn-primary btn-block mt-sm">Create account</button>
      </form>
      <p class="text-secondary" style="text-align:center;font-size:12.6px;margin-top:16px;">Already have an account? <a href="login.php">Log in</a></p>
    </div>
  </div>
</div>
<?php unset($_SESSION['old']); require_once __DIR__ . '/includes/footer.php'; ?>
