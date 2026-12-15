<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$conversationId = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$pdo = get_db();

// Membership check: the conversation's journey must include this user.
$convStmt = $pdo->prepare(
    "SELECT c.*,
            (SELECT GROUP_CONCAT(u.full_name SEPARATOR ', ') FROM Journey_Participants jp2 JOIN Users u ON u.user_id = jp2.user_id WHERE jp2.journey_id = c.journey_id AND jp2.user_id != ?) AS other_names,
            (SELECT GROUP_CONCAT(jp2.user_id SEPARATOR ',') FROM Journey_Participants jp2 WHERE jp2.journey_id = c.journey_id AND jp2.user_id != ?) AS other_ids
     FROM Conversations c
     JOIN Journey_Participants jp ON jp.journey_id = c.journey_id AND jp.user_id = ?
     WHERE c.conversation_id = ?"
);
$convStmt->execute([$userId, $userId, $userId, $conversationId]);
$conversation = $convStmt->fetch();
if (!$conversation) {
    http_response_code(403);
    die('You do not have access to this conversation.');
}
$otherUserId = (int)explode(',', $conversation['other_ids'] ?? '0')[0];

$msgStmt = $pdo->prepare("SELECT * FROM Messages WHERE conversation_id = ? ORDER BY sent_at ASC");
$msgStmt->execute([$conversationId]);
$messages = $msgStmt->fetchAll();
$lastId = $messages ? end($messages)['message_id'] : 0;

$pageTitle = $conversation['other_names'] ?? 'Conversation';
$extraCss = ['dashboard'];
$extraJs = ['messages'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<div class="page-header">
  <div><span class="eyebrow">Messages</span><h1><?= e($conversation['other_names'] ?: 'Journey group') ?></h1><p>Journey #<?= (int)$conversation['journey_id'] ?></p></div>
  <div class="flex gap-sm">
    <a href="report.php?user_id=<?= $otherUserId ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-flag"></i> Report</a>
    <form action="actions/block-user.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="blocked_id" value="<?= $otherUserId ?>"><button class="btn btn-danger-ghost btn-sm" data-confirm="They won't be able to message you again." data-confirm-title="Block this user?" data-confirm-label="Block user" data-danger="true"><i class="fa-solid fa-ban"></i> Block</button></form>
  </div>
</div>

<div class="alert alert-warning"><i class="fa-solid fa-shield-halved"></i> Never share your home address, financial details, or passwords in chat.</div>

<div class="card">
  <div class="chat-window">
    <div class="chat-scroll" id="chat-scroll" data-last-id="<?= (int)$lastId ?>">
      <?php foreach ($messages as $m): $mine = (int)$m['sender_id'] === $userId; ?>
        <div style="display:flex;flex-direction:column;<?= $mine ? 'align-items:flex-end;' : 'align-items:flex-start;' ?>">
          <div class="msg-bubble <?= $mine ? 'msg-me' : 'msg-them' ?>"><?= e($m['message_text']) ?></div>
          <div class="msg-time"><?= date('g:i A', strtotime($m['sent_at'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <form id="message-form" class="chat-inputbar" data-conversation-id="<?= $conversationId ?>">
      <input type="text" id="message-input" class="form-input" placeholder="Type a message…" maxlength="1000" required>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
