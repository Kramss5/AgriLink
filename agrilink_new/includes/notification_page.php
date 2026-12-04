<?php
require_once __DIR__ . '/functions.php';
$role=current_role();
if(!in_array($role,['farmer','buyer','admin'],true)){set_message('warning','Please log in first.');redirect('/agrilink_new/auth/login.php');}
require_role($role);
require_once __DIR__ . '/../config/db.php';
$recipientId=(int)$_SESSION['actor_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=filter_input(INPUT_POST,'notification_id',FILTER_VALIDATE_INT);
 if(!$id){set_message('danger','Choose a notification first.');redirect(dashboard_for($role));}
 $stmt=$pdo->prepare('UPDATE notifications SET is_read=1 WHERE notification_id=? AND recipient_role=? AND recipient_id=?');
 $stmt->execute([$id,$role,$recipientId]);
 set_message('success',$stmt->rowCount()?'Notification marked as read.':'That notification is already read or unavailable.');
 redirect($role==='admin'?'/agrilink_new/admin/notifications.php':($role==='farmer'?'/agrilink_new/farmer/notifications.php':'/agrilink_new/buyer/notifications.php'));
}
$stmt=$pdo->prepare('SELECT notification_id,message,is_read,created_at FROM notifications WHERE recipient_role=? AND recipient_id=? ORDER BY is_read ASC,created_at DESC,notification_id DESC');
$stmt->execute([$role,$recipientId]);$notifications=$stmt->fetchAll();
$layout='sidebar';$pageTitle='Notifications';require __DIR__ . '/header.php';
?>
<div class="page-title"><div><h1><i class="bi bi-bell text-success"></i> Notifications</h1><p>Updates about your AgriLink activity.</p></div></div>
<?php if(!$notifications): ?><div class="empty-card">You don’t have any notifications yet.</div><?php else: ?><div class="d-grid gap-2"><?php foreach($notifications as $notice): ?><article class="panel p-3 <?= $notice['is_read']?'':'border-success' ?>"><div class="d-flex justify-content-between align-items-start gap-3"><div><p class="mb-1 <?= $notice['is_read']?'':'fw-semibold' ?>"><?= e($notice['message']) ?></p><time class="small text-secondary" datetime="<?= e($notice['created_at']) ?>"><?= e(date('M j, Y g:i A',strtotime($notice['created_at']))) ?></time></div><?php if(!(int)$notice['is_read']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="notification_id" value="<?= (int)$notice['notification_id'] ?>"><button class="btn btn-sm btn-outline-success" type="submit">Mark read</button></form><?php else: ?><span class="badge text-bg-light">Read</span><?php endif; ?></div></article><?php endforeach; ?></div><?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
