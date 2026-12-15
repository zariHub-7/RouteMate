<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) {
    redirect('dashboard.php');
}
$pageTitle = 'Find Safe Commute Partners';
$extraCss = ['auth'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="landing-nav">
  <a href="index.php" class="navbar__brand"><span class="mark"><i class="fa-solid fa-route"></i></span> RouteMate</a>
  <nav class="links">
    <a href="#features">Features</a>
    <a href="#how-it-works">How It Works</a>
    <a href="#safety">Safety</a>
    <a href="login.php">Log in</a>
  </nav>
  <a href="register.php" class="btn btn-primary btn-sm">Sign up</a>
</div>

<section class="hero">
  <div>
    <span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Verified NSU students only</span>
    <h1>Find Safe Commute Partners from Your University</h1>
    <p class="sub">RouteMate connects verified North South University students who travel along similar routes, at similar times, so no one has to commute across Dhaka alone.</p>
    <div class="flex gap-md">
      <a href="register.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Get Started</a>
      <a href="#how-it-works" class="btn btn-secondary">Learn more</a>
    </div>
    <div class="trust-row">
      <div><div class="num">1</div><div class="lbl">partner university (NSU)</div></div>
      <div><div class="num">10</div><div class="lbl">Dhaka areas covered</div></div>
      <div><div class="num">100%</div><div class="lbl">verified students only</div></div>
    </div>
  </div>
  <div class="hero-art">
    <div class="flex-between" style="margin-bottom:14px;">
      <span style="font-size:12px;color:#9FC6C2;">Sample match</span>
      <span class="badge badge-warning">94% match</span>
    </div>
    <div class="map">
      <svg viewBox="0 0 320 240" width="100%" height="100%">
        <path d="M30 200 C 90 160, 130 110, 210 90 S 280 60, 290 40" stroke="#2A6E69" stroke-width="3" fill="none" stroke-dasharray="6 7"/>
        <circle cx="30" cy="200" r="7" fill="#EE9E2E"/>
        <circle cx="290" cy="40" r="7" fill="#5B6FDE"/>
      </svg>
    </div>
    <div class="flex gap-md mt-md">
      <div class="avatar avatar-sm" style="background:#2A6E69;color:#EAF4F2;">FK</div>
      <div><div style="font-weight:700;font-size:13px;">Farhana Kabir · NSU</div><div style="font-size:11.5px;color:#9FC6C2;">Dhanmondi → NSU · 8:15 AM · Car</div></div>
    </div>
  </div>
</section>

<section class="section" id="features">
  <span class="eyebrow">Why RouteMate</span>
  <div class="grid grid-3 mt-md">
    <div class="card">
      <div class="stat-card" style="width:40px;height:40px;padding:0;display:flex;align-items:center;justify-content:center;margin-bottom:12px;border:none;"><i class="fa-solid fa-shield-halved" style="color:var(--primary);font-size:18px;"></i></div>
      <h3>Verified Students Only</h3>
      <p class="text-secondary" style="font-size:12.8px;">Only students with a verified NSU student ID and university email can join and be matched.</p>
    </div>
    <div class="card">
      <div class="stat-card" style="width:40px;height:40px;padding:0;display:flex;align-items:center;justify-content:center;margin-bottom:12px;border:none;"><i class="fa-solid fa-route" style="color:var(--primary);font-size:18px;"></i></div>
      <h3>Smart Route Matching</h3>
      <p class="text-secondary" style="font-size:12.8px;">A transparent, weighted algorithm compares route, schedule, transport and preferences — never a random score.</p>
    </div>
    <div class="card">
      <div class="stat-card" style="width:40px;height:40px;padding:0;display:flex;align-items:center;justify-content:center;margin-bottom:12px;border:none;"><i class="fa-solid fa-lock" style="color:var(--primary);font-size:18px;"></i></div>
      <h3>Safety First</h3>
      <p class="text-secondary" style="font-size:12.8px;">Verification, blocking, reporting, ratings and safety preferences are built into every step of the journey.</p>
    </div>
  </div>
</section>

<section class="section" id="how-it-works">
  <span class="eyebrow">How it works</span>
  <div class="grid grid-4 mt-md">
    <?php $steps = [['Verify your account','Upload your NSU student ID and email.'],['Create a commute request','Route, date, time and transport in one form.'],['Review your matches','See compatible, verified students ranked by match score.'],['Connect & commute','Send a partner request, message, and travel together.']]; ?>
    <?php foreach ($steps as $i => $s): ?>
    <div class="card">
      <div style="font-family:monospace;font-weight:700;color:var(--primary);font-size:13px;">0<?= $i + 1 ?></div>
      <h3 style="font-size:14.5px;margin-top:6px;"><?= e($s[0]) ?></h3>
      <p class="text-secondary" style="font-size:12.6px;"><?= e($s[1]) ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section-dark" id="safety">
  <div class="inner section">
    <span class="eyebrow" style="color:var(--warning);">Built around safety</span>
    <h2 style="color:#fff;font-size:24px;max-width:560px;">Every feature is designed with one question: does this make the commute safer?</h2>
    <div class="grid grid-4 mt-lg">
      <?php $safety = [['fa-id-card','Student-ID verification'],['fa-address-book','Emergency contacts'],['fa-ban','Block & report'],['fa-star','Rating after every journey']]; ?>
      <?php foreach ($safety as $s): ?>
      <div style="background:rgba(255,255,255,.06);border-radius:14px;padding:16px;">
        <i class="fa-solid <?= e($s[0]) ?>" style="color:var(--warning);font-size:18px;"></i>
        <div style="font-size:13px;font-weight:600;color:#fff;margin-top:8px;"><?= e($s[1]) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <span class="eyebrow">What students say</span>
  <div class="grid grid-3 mt-md">
    <?php $testimonials = [
      ['Sarah Ahmed','CSE, NSU','"I stopped worrying about my 8 AM commute the day I found a partner going the exact same way."'],
      ['Tanvir Rahman','BBA, NSU','"The match score actually made sense — route, time and transport all lined up."'],
      ['Farhana Kabir','EEE, NSU','"Verification made me trust the platform enough to actually message a stranger."'],
    ]; ?>
    <?php foreach ($testimonials as $t): ?>
    <div class="card">
      <p style="font-size:13px;font-style:italic;"><?= e($t[2]) ?></p>
      <div class="flex gap-sm mt-sm"><div class="avatar avatar-sm"><?= e(initials($t[0])) ?></div><div><div style="font-weight:700;font-size:12.6px;"><?= e($t[0]) ?></div><div class="text-faint"><?= e($t[1]) ?></div></div></div>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="text-faint" style="text-align:center;margin-top:10px;">Sample testimonials shown for demonstration purposes.</p>
</section>

<section class="section" style="text-align:center;">
  <h2 style="font-size:24px;">Ready to find your commute partner?</h2>
  <p class="text-secondary">It only takes your NSU email to get started.</p>
  <a href="register.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Create your free account</a>
</section>

<footer class="footer">
  <div class="cols">
    <div><h4>Product</h4><ul><li><a href="#features">Features</a></li><li><a href="matches.php">Find a partner</a></li><li><a href="register.php">Get started</a></li></ul></div>
    <div><h4>Safety</h4><ul><li><a href="#safety">Safety centre</a></li><li><a href="register.php">Verification</a></li></ul></div>
    <div><h4>University</h4><ul><li>North South University</li><li>Bashundhara, Dhaka</li></ul></div>
    <div><h4>Contact</h4><ul><li>support@routemate.app</li><li>About RouteMate</li></ul></div>
  </div>
  <div class="bottom">© <?= date('Y') ?> RouteMate. A university commute-safety database project.</div>
</footer>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
