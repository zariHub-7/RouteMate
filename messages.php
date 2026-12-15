<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];

// Every conversation this user can legitimately see: the conversation's
// journey must include them as a participant.
$stmt = $pdo->prepare(
    "SELECT c.conversation_id, c.journey_id,
            (SELECT GROUP_CONCAT(u.full_name SEPARATOR ', ') FROM Journey_Participants jp2 JOIN Users u ON u.user_id = jp2.user_id WHERE jp2.journey_id = c.journey_id AND jp2.user_id != ?) AS other_names,
            (SELECT message_text FROM Messages WHERE conversation_id = c.conversation_id ORDER BY sent_at DESC LIMIT 1) AS last_message,
            (SELECT sent_at FROM Messages WHERE conversation_id = c.conversation_id ORDER BY sent_at DESC LIMIT 1) AS last_time,
            (SELECT COUNT(*) FROM Messages WHERE conversation_id = c.conversation_id AND sender_id != ?) AS incoming_count
     FROM Conversations c
     JOIN Journey_Participants jp ON jp.journey_id = c.journey_id AND jp.user_id = ?
     GROUP BY c.conversation_id
     ORDER BY last_time DESC"
);
$stmt->execute([$userId, $userId, $userId]);
$conversations = $stmt->fetchAll();

$pageTitle = 'Messages';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">Connect</span><h1>Messages</h1><p>Conversations open automatically once a partner request is accepted.</p></div></div>

<?php if (!$conversations): ?>
  <div class="card empty-state"><i class="fa-solid fa-message" style="font-size:26px;color:var(--text-faint);"></i><h3>No conversations yet</h3><p>Accept a partner request to start chatting about your shared journey.</p></div>
<?php else: ?>
  <div class="card" style="padding:0;overflow:hidden;">
    <?php foreach ($conversations as $c): ?>
      <a href="conversation.php?id=<?= (int)$c['conversation_id'] ?>" class="conversation-row" style="text-decoration:none;color:inherit;">
        <div class="avatar"><?= e(initials($c['other_names'] ?: '?')) ?></div>
        <div style="flex:1;min-width:0;">
          <div class="flex-between"><strong style="font-size:13.6px;"><?= e($c['other_names'] ?: 'Journey group') ?></strong><span class="text-faint"><?= $c['last_time'] ? time_ago($c['last_time']) : '' ?></span></div>
          <div class="text-secondary" style="font-size:12.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:420px;"><?= e($c['last_message'] ?? 'No messages yet — say hello!') ?></div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
