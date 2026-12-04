<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
require_once __DIR__ . '/../config/db.php';
$farmers=$pdo->query('SELECT farmer_id AS user_id,full_name,email,phone,account_status,farm_name AS detail,\'farmer\' AS user_role FROM farmers ORDER BY full_name')->fetchAll();
$buyers=$pdo->query('SELECT buyer_id AS user_id,full_name,email,phone,account_status,buyer_type AS detail,\'buyer\' AS user_role FROM buyers ORDER BY full_name')->fetchAll();
$users=array_merge($farmers,$buyers);
$layout='sidebar'; $pageTitle='Manage Users'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Users</h1><p>View farmer and buyer accounts. Suspend access or reactivate an account.</p></div></div>
<div class="table-card"><div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th>Name</th><th>Role</th><th>Email</th><th>Details</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($users as $user): $next=$user['account_status']==='Active'?'suspend':'reactivate'; ?>
<tr><td class="fw-semibold"><?= e($user['full_name']) ?><div class="small text-secondary"><?= e($user['phone']) ?></div></td><td><?= e(ucfirst($user['user_role'])) ?></td><td><?= e($user['email']) ?></td><td><?= e($user['detail']) ?></td><td><?= status_pill($user['account_status']) ?></td><td><a class="btn btn-sm <?= $next==='suspend'?'btn-outline-danger':'btn-outline-success' ?>" href="/agrilink_new/admin/user_action.php?role=<?= e($user['user_role']) ?>&id=<?= (int)$user['user_id'] ?>&action=<?= e($next) ?>"><?= $next==='suspend'?'Suspend':'Reactivate' ?></a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
