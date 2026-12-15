<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = get_db();
$search = trim($_GET['q'] ?? '');

$sql = "SELECT u.user_id, u.full_name, u.email, u.account_status, u.created_at, un.short_name,
               sv.verification_status
        FROM Users u
        LEFT JOIN Universities un ON un.university_id = u.university_id
        LEFT JOIN Student_Verifications sv ON sv.user_id = u.user_id";
$params = [];
if ($search !== '') {
    $sql .= " WHERE u.full_name LIKE ? OR u.email LIKE ?";
    $params = ["%$search%", "%$search%"];
}
$sql .= " ORDER BY u.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
$extraCss = ['dashboard'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/includes/admin-nav.php';
?>
<div class="page-header"><div><span class="eyebrow">Administration</span><h1>Users</h1></div></div>

<form method="GET" class="card" style="margin-bottom:16px;display:flex;gap:10px;">
  <input class="form-input" type="text" name="q" placeholder="Search by name or email" value="<?= e($search) ?>" style="max-width:320px;">
  <button class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
</form>

<div class="card" style="padding:0;">
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Email</th><th>University</th><th>Verification</th><th>Status</th><th>Joined</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td class="flex gap-sm"><div class="avatar avatar-sm"><?= e(initials($u['full_name'])) ?></div><?= e($u['full_name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['short_name'] ?? '—') ?></td>
        <td><span class="badge badge-<?= $u['verification_status'] === 'Verified' ? 'success' : ($u['verification_status'] === 'Rejected' ? 'danger' : 'warning') ?>"><?= e($u['verification_status'] ?? 'Pending') ?></span></td>
        <td><span class="badge badge-<?= $u['account_status'] === 'Active' ? 'success' : 'danger' ?>"><?= e($u['account_status']) ?></span></td>
        <td><?= format_date($u['created_at']) ?></td>
        <td>
          <form action="../actions/admin-users-action.php" method="POST" style="display:inline;">
            <?php csrf_field(); ?><input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
            <?php if ($u['account_status'] === 'Active'): ?>
              <input type="hidden" name="op" value="suspend">
              <button class="btn btn-danger-ghost btn-sm" data-confirm="They will be unable to log in until reactivated." data-confirm-title="Suspend this account?" data-confirm-label="Suspend" data-danger="true">Suspend</button>
            <?php else: ?>
              <input type="hidden" name="op" value="activate">
              <button class="btn btn-secondary btn-sm">Reactivate</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
