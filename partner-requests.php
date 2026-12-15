<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'received';
$validTabs = ['received', 'sent', 'accepted', 'rejected', 'cancelled'];
if (!in_array($tab, $validTabs, true)) $tab = 'received';

$statusMap = ['received' => 'Pending', 'sent' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];
$ownerColumn = in_array($tab, ['received'], true) ? 'receiver_id'
    : (in_array($tab, ['sent', 'cancelled'], true) ? 'sender_id' : null); // accepted/rejected can be either side

$sql = "SELECT pr.*, sender.full_name AS sender_name, receiver.full_name AS receiver_name,
               un.short_name AS sender_uni, sv.verification_status,
               rm.match_score
        FROM Partner_Requests pr
        JOIN Users sender ON sender.user_id = pr.sender_id
        JOIN Users receiver ON receiver.user_id = pr.receiver_id
        LEFT JOIN Universities un ON un.university_id = sender.university_id
        LEFT JOIN Student_Verifications sv ON sv.user_id = sender.user_id
        LEFT JOIN Route_Matches rm ON rm.match_id = pr.match_id
        WHERE pr.request_status = ? AND (pr.sender_id = ? OR pr.receiver_id = ?)";
$params = [$statusMap[$tab], $userId, $userId];
if ($tab === 'received') { $sql .= " AND pr.receiver_id = ?"; $params[] = $userId; }
if ($tab === 'sent' || $tab === 'cancelled') { $sql .= " AND pr.sender_id = ?"; $params[] = $userId; }
$sql .= " ORDER BY pr.sent_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$counts = [];
foreach ($validTabs as $t) {
    $s = $statusMap[$t];
    $c = $pdo->prepare("SELECT COUNT(*) AS c FROM Partner_Requests WHERE request_status = ? AND " .
        ($t === 'received' ? 'receiver_id = ?' : 'sender_id = ?'));
    $c->execute([$s, $userId]);
    $counts[$t] = (int)$c->fetch()['c'];
}

$pageTitle = 'Partner Requests';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">Commuting</span><h1>Partner requests</h1></div></div>

<div class="tabs">
  <?php foreach ($validTabs as $t): ?>
    <a class="tab-link <?= $tab === $t ? 'active' : '' ?>" href="?tab=<?= e($t) ?>"><?= ucfirst($t) ?> (<?= $counts[$t] ?>)</a>
  <?php endforeach; ?>
</div>

<?php if (!$requests): ?>
  <div class="card empty-state"><i class="fa-solid fa-user-group" style="font-size:26px;color:var(--text-faint);"></i><h3>Nothing here yet</h3><p>You'll see partner requests here once you send or receive one from the matches page.</p></div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($requests as $r):
        $isReceiver = (int)$r['receiver_id'] === $userId;
        $otherName = $isReceiver ? $r['sender_name'] : $r['receiver_name'];
        $otherId = $isReceiver ? $r['sender_id'] : $r['receiver_id'];
    ?>
    <div class="card">
      <div class="flex gap-md">
        <div class="avatar"><?= e(initials($otherName)) ?></div>
        <div style="flex:1;">
          <div style="font-weight:700;font-size:14px;"><?= e($otherName) ?> <?php if ($r['verification_status'] === 'Verified'): ?><i class="fa-solid fa-shield-halved" style="color:var(--primary);font-size:11px;"></i><?php endif; ?></div>
          <div class="text-faint"><?= e($r['sender_uni'] ?? '') ?> <?= $r['match_score'] ? '· ' . round($r['match_score']) . '% match' : '' ?></div>
        </div>
        <span class="badge badge-<?= $r['request_status'] === 'Accepted' ? 'success' : ($r['request_status'] === 'Rejected' ? 'danger' : 'warning') ?>"><?= e($r['request_status']) ?></span>
      </div>
      <div class="text-faint mt-sm"><i class="fa-solid fa-calendar"></i> Sent <?= time_ago($r['sent_at']) ?></div>
      <div class="flex gap-sm mt-md" style="flex-wrap:wrap;">
        <?php if ($tab === 'received'): ?>
          <form action="actions/partner-request-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="accept"><input type="hidden" name="partner_request_id" value="<?= (int)$r['partner_request_id'] ?>"><button class="btn btn-primary btn-sm">Accept</button></form>
          <form action="actions/partner-request-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="reject"><input type="hidden" name="partner_request_id" value="<?= (int)$r['partner_request_id'] ?>"><button class="btn btn-danger-ghost btn-sm">Reject</button></form>
        <?php elseif ($tab === 'sent'): ?>
          <form action="actions/partner-request-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="cancel"><input type="hidden" name="partner_request_id" value="<?= (int)$r['partner_request_id'] ?>"><button class="btn btn-danger-ghost btn-sm" data-confirm="The other student will no longer see this request." data-confirm-title="Cancel this request?" data-confirm-label="Cancel request" data-danger="true">Cancel</button></form>
        <?php endif; ?>
        <a href="view-profile.php?id=<?= (int)$otherId ?>" class="btn btn-secondary btn-sm">View profile</a>
        <?php if ($r['request_status'] === 'Accepted'): ?><a href="messages.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-message"></i> Message</a><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
