<?php
/**
 * actions/login-action.php
 * Authenticates against the Users table with password_verify(),
 * regenerates the session ID on success (session-fixation defence),
 * and never reveals whether it was the email or the password that
 * was wrong — just a single generic error message.
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../login.php');
}
require_csrf();

$email = trim(strtolower($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$rememberMe = isset($_POST['remember_me']);
$_SESSION['old_email'] = $email;

$pdo = get_db();
$stmt = $pdo->prepare("SELECT user_id, password, account_status FROM Users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    flash('error', 'Incorrect email or password.');
    redirect('../login.php');
}

if ($user['account_status'] !== 'Active') {
    flash('error', 'Your account is currently ' . strtolower($user['account_status']) . '. Contact support for help.');
    redirect('../login.php');
}

unset($_SESSION['old_email']);
login_user((int)$user['user_id']);

if ($rememberMe) {
    // Extend the session cookie's lifetime to 30 days instead of "until browser closes".
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), time() + 30 * 24 * 60 * 60, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

$redirectTo = $_SESSION['redirect_after_login'] ?? '../dashboard.php';
unset($_SESSION['redirect_after_login']);
redirect($redirectTo);
