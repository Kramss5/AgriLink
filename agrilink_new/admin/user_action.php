<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
require_once __DIR__ . '/../config/db.php';
$role=(string)($_GET['role']??$_POST['role']??'');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
$action=(string)($_GET['action']??$_POST['action']??'');
$tables=['farmer'=>['farmers','farmer_id'],'buyer'=>['buyers','buyer_id']];
if(!isset($tables[$role])||!$id||!in_array($action,['suspend','reactivate'],true)){http_response_code(400);exit('Invalid account action.');}
[$table,$idColumn]=$tables[$role];
$stmt=$pdo->prepare("SELECT {$idColumn} AS user_id,full_name,email,account_status FROM {$table} WHERE {$idColumn}=?");$stmt->execute([$id]);$user=$stmt->fetch();
if(!$user){http_response_code(404);exit('User not found.');}
$newStatus=$action==='suspend'?'Suspended':'Active';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $pdo->beginTransaction();
 try{$lock=$pdo->prepare("SELECT account_status FROM {$table} WHERE {$idColumn}=? FOR UPDATE");$lock->execute([$id]);if(!$lock->fetch())throw new RuntimeException('User not found.');$update=$pdo->prepare("UPDATE {$table} SET account_status=? WHERE {$idColumn}=?");$update->execute([$newStatus,$id]);$pdo->commit();set_message('success',$user['full_name'].' is now '.$newStatus.'.');redirect('/agrilink_new/admin/users.php');}
 catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();set_message('danger','The account status was not changed.');redirect('/agrilink_new/admin/users.php');}
}
$layout='sidebar';$pageTitle='Confirm User Action';require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7"><div class="form-card"><span class="eyebrow">Confirm action</span><h1 class="h2 mt-2"><?= $action==='suspend'?'Suspend this account?':'Reactivate this account?' ?></h1><p><strong><?= e($user['full_name']) ?></strong> · <?= e($role) ?> · <?= e($user['email']) ?></p><p><?= $action==='suspend'?'This user will be signed out on their next page request and will not be able to log in.':'This user will be able to log in and use AgriLink again.' ?></p><form method="post"><?= csrf_field() ?><input type="hidden" name="role" value="<?= e($role) ?>"><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="action" value="<?= e($action) ?>"><button class="btn <?= $action==='suspend'?'btn-danger':'btn-success' ?> btn-lg" type="submit">Confirm <?= e($action) ?></button> <a class="btn btn-outline-secondary btn-lg" href="/agrilink_new/admin/users.php">Cancel</a></form></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
