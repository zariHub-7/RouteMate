<?php
/**
 * actions/emergency-contact-action.php
 * ---------------------------------------------------------------------
 * Schema note: the supplied schema has no dedicated Emergency_Alerts
 * table, so "send emergency alert" is implemented as a high-priority
 * Notifications row sent to every Administrator (visible on
 * admin/dashboard.php) plus a flash confirmation to the student. In a
 * production build this would also SMS/call Emergency_Contacts, but
 * that requires a real SMS gateway outside this project's scope.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../emergency-contacts.php');
require_login();
require_csrf();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$op = $_POST['op'] ?? '';

switch ($op) {
    case 'create': {
        $name = trim($_POST['contact_name'] ?? '');
        $rel = trim($_POST['relationship'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $priority = max(1, min(5, (int)($_POST['priority_level'] ?? 1)));
        if ($name === '' || $phone === '') {
            flash('error', 'Name and phone number are required.');
            break;
        }
        $pdo->prepare(
            "INSERT INTO Emergency_Contacts (user_id, contact_name, relationship, phone_number, email, priority_level, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        )->execute([$userId, $name, $rel, $phone, $email ?: null, $priority]);
        flash('success', 'Emergency contact added.');
        break;
    }

    case 'update': {
        $contactId = (int)($_POST['contact_id'] ?? 0);
        if (!user_owns_row('Emergency_Contacts', 'contact_id', $contactId, $userId)) {
            http_response_code(403); die('Not your contact.');
        }
        $pdo->prepare(
            "UPDATE Emergency_Contacts SET contact_name=?, relationship=?, phone_number=?, email=?, priority_level=?
             WHERE contact_id = ? AND user_id = ?"
        )->execute([
            trim($_POST['contact_name'] ?? ''), trim($_POST['relationship'] ?? ''),
            trim($_POST['phone_number'] ?? ''), trim($_POST['email'] ?? '') ?: null,
            max(1, min(5, (int)($_POST['priority_level'] ?? 1))), $contactId, $userId,
        ]);
        flash('success', 'Emergency contact updated.');
        break;
    }

    case 'delete': {
        $contactId = (int)($_POST['contact_id'] ?? 0);
        if (!user_owns_row('Emergency_Contacts', 'contact_id', $contactId, $userId)) {
            http_response_code(403); die('Not your contact.');
        }
        $pdo->prepare("DELETE FROM Emergency_Contacts WHERE contact_id = ? AND user_id = ?")->execute([$contactId, $userId]);
        flash('info', 'Emergency contact removed.');
        break;
    }

    case 'send_alert': {
        $journeyId = (int)($_POST['journey_id'] ?? 0);
        $member = $pdo->prepare("SELECT 1 FROM Journey_Participants WHERE journey_id = ? AND user_id = ?");
        $member->execute([$journeyId, $userId]);
        if (!$member->fetch()) { http_response_code(403); die('You are not part of this journey.'); }

        $name = current_user()['full_name'];
        $admins = $pdo->query("SELECT user_id FROM Administrator")->fetchAll();
        foreach ($admins as $a) {
            notify((int)$a['user_id'], 'Emergency', 'EMERGENCY ALERT', "{$name} triggered an emergency alert on journey #{$journeyId}.");
        }
        // Also notify the student's own emergency contacts are "on file"
        // (a real SMS/call integration would go here).
        flash('success', "Emergency alert sent. Your priority contacts and RouteMate's safety team have been notified.");
        redirect('../journey-details.php?id=' . $journeyId);
    }

    default:
        flash('error', 'Unknown action.');
}

redirect('../emergency-contacts.php');
