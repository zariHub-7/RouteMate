<?php
/**
 * actions/register-action.php
 * ---------------------------------------------------------------------
 * POST target for register.php. Validates everything server-side
 * (client-side validation on the form is convenience only), checks the
 * university email domain, hashes the password, and creates the
 * Users + User_Profile + Student_Verifications rows inside one
 * transaction so a partial account can never exist.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../register.php');
}
require_csrf();

$fullName = trim($_POST['full_name'] ?? '');
$universityId = (int)($_POST['university_id'] ?? 0);
$email = trim(strtolower($_POST['email'] ?? ''));
$phone = trim($_POST['phone_number'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';
$agreed = isset($_POST['agree_terms']);

$_SESSION['old'] = ['full_name' => $fullName, 'email' => $email];

$pdo = get_db();

// ---- Server-side validation (mandatory; the HTML attributes are only convenience) ----
$errors = [];
if ($fullName === '' || mb_strlen($fullName) > 100) $errors[] = 'Please enter your full name.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
if ($phone === '') $errors[] = 'Please enter a phone number.';
if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
if ($password !== $confirm) $errors[] = 'Passwords do not match.';
if (!$agreed) $errors[] = 'You must agree to the Terms and Safety Guidelines.';

$uniStmt = $pdo->prepare("SELECT university_id, university_name, email_domain FROM Universities WHERE university_id = ?");
$uniStmt->execute([$universityId]);
$university = $uniStmt->fetch();
if (!$university) {
    $errors[] = 'Please choose a valid university.';
} elseif (!empty($university['email_domain']) && !str_ends_with($email, '@' . $university['email_domain'])) {
    // The core rule from the brief: validate the email against the
    // university's own domain column, never a hard-coded string.
    $errors[] = "Your email must end with @{$university['email_domain']} to register for {$university['university_name']}.";
}

if (!$errors) {
    $existing = $pdo->prepare("SELECT user_id FROM Users WHERE email = ?");
    $existing->execute([$email]);
    if ($existing->fetch()) {
        $errors[] = 'An account with that email already exists. Try logging in instead.';
    }
}
$existingPhone = $pdo->prepare("SELECT user_id FROM Users WHERE phone_number = ?");
$existingPhone->execute([$phone]);
if (!$errors && $existingPhone->fetch()) {
    $errors[] = 'That phone number is already registered.';
}

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('../register.php');
}

// ---- Create the account -------------------------------------------------
try {
    $pdo->beginTransaction();

    $passwordHash = password_hash($password, PASSWORD_DEFAULT); // never store plaintext
    $stmt = $pdo->prepare(
        "INSERT INTO Users (university_id, full_name, email, password, phone_number, account_status)
         VALUES (?, ?, ?, ?, ?, 'Active')"
    );
    $stmt->execute([$universityId, $fullName, $email, $passwordHash, $phone]);
    $userId = (int)$pdo->lastInsertId();

    // Blank profile row so profile.php / edit-profile.php always has
    // something to UPDATE instead of needing an INSERT-or-UPDATE dance.
    $pdo->prepare("INSERT INTO User_Profile (user_id) VALUES (?)")->execute([$userId]);

    // A pending verification record — the student still has to submit
    // their student ID number and (optionally) an ID card image on
    // verify.php, but we already know their email/university here.
    $pdo->prepare(
        "INSERT INTO Student_Verifications (user_id, student_id, university_id, email, verification_status)
         VALUES (?, ?, ?, ?, 'Pending')"
    )->execute([$userId, 'PENDING-' . $userId, $universityId, $email]);
    // NOTE: student_id is UNIQUE NOT NULL in the schema, so we seed a
    // temporary placeholder the student overwrites with their real ID
    // number on verify.php — this avoids ever inserting NULL into a
    // NOT NULL UNIQUE column.

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Registration failed: ' . $e->getMessage());
    flash('error', 'Something went wrong creating your account. Please try again.');
    redirect('../register.php');
}

unset($_SESSION['old']);
login_user($userId);
flash('success', 'Account created! Submit your student ID to get verified.');
redirect('../verify.php');
