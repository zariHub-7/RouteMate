<?php
/**
 * actions/profile-update.php
 * Updates Users (name/phone) and User_Profile (everything else) in
 * one transaction. Profile picture upload goes through
 * handle_profile_upload() in helpers.php, which validates real image
 * data rather than trusting the filename/extension.
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../edit-profile.php');
require_login();
require_csrf();

$userId = (int)$_SESSION['user_id'];
$fullName = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone_number'] ?? '');
$gender = in_array($_POST['gender'] ?? '', ['Male', 'Female', 'Other'], true) ? $_POST['gender'] : null;
$department = trim($_POST['department'] ?? '');
$bio = trim($_POST['bio'] ?? '');
$transportId = (int)($_POST['transport_id'] ?? 0) ?: null;
$locationId = (int)($_POST['location_id'] ?? 0) ?: null;
$safetyPref = trim($_POST['safety_preference'] ?? '');

if ($fullName === '' || $phone === '') {
    flash('error', 'Full name and phone number are required.');
    redirect('../edit-profile.php');
}

$pdo = get_db();

// Phone numbers are UNIQUE on Users — check before updating so we can
// show a friendly message instead of a raw duplicate-key error.
$dupe = $pdo->prepare("SELECT user_id FROM Users WHERE phone_number = ? AND user_id != ?");
$dupe->execute([$phone, $userId]);
if ($dupe->fetch()) {
    flash('error', 'That phone number is already in use by another account.');
    redirect('../edit-profile.php');
}

$picturePath = null;
if (!empty($_FILES['profile_picture']['tmp_name']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $picturePath = handle_profile_upload($_FILES['profile_picture']);
    if ($picturePath === null) {
        redirect('../edit-profile.php'); // helper already flashed the specific reason
    }
}

try {
    $pdo->beginTransaction();

    $pdo->prepare("UPDATE Users SET full_name = ?, phone_number = ? WHERE user_id = ?")
        ->execute([$fullName, $phone, $userId]);

    $sql = "UPDATE User_Profile SET gender = ?, department = ?, bio = ?, transport_id = ?, location_id = ?, safety_preference = ?" .
           ($picturePath ? ", profile_picture = ?" : "") . " WHERE user_id = ?";
    $params = [$gender, $department, $bio, $transportId, $locationId, $safetyPref];
    if ($picturePath) $params[] = $picturePath;
    $params[] = $userId;
    $pdo->prepare($sql)->execute($params);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Profile update failed: ' . $e->getMessage());
    flash('error', 'Could not save your profile. Please try again.');
    redirect('../edit-profile.php');
}

flash('success', 'Profile updated.');
redirect('../profile.php');
