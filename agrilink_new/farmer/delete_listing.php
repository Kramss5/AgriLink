<?php
require_once __DIR__ . '/../includes/functions.php'; require_role('farmer'); require_once __DIR__ . '/../config/db.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST,'listing_id',FILTER_VALIDATE_INT);
if(!$id){set_message('danger','That produce was not found.');redirect('/agrilink_new/farmer/listings.php');}
$stmt=$pdo->prepare('SELECT produce_name FROM produce_listings WHERE listing_id=? AND farmer_id=?');$stmt->execute([$id,$_SESSION['actor_id']]);$listing=$stmt->fetch();if(!$listing){http_response_code(404);exit('Listing not found.');}
$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();try{$del=$pdo->prepare('DELETE FROM produce_listings WHERE listing_id=? AND farmer_id=?');$del->execute([$id,$_SESSION['actor_id']]);set_message('success','The produce was removed.');redirect('/agrilink_new/farmer/listings.php');}catch(PDOException $exception){$error='This produce already has orders, so it cannot be removed. Instead, press "Change price or stock" and set the kilograms to 0. It will show as Sold Out.';}}
$layout='sidebar';$pageTitle='Remove Produce';require __DIR__.'/../includes/header.php';
?>
<div class="row"><div class="col-xl-7"><div class="form-card">
<h1 class="h2 mb-3">Remove this produce?</h1>
<p class="fs-5">Do you want to remove <strong><?= e($listing['produce_name']) ?></strong> from your list? Buyers will no longer see it.</p>
<?php if($error): ?><div class="alert alert-warning"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="listing_id" value="<?= (int)$id ?>">
<div class="d-grid gap-2 d-sm-flex"><button class="btn btn-danger btn-lg" type="submit"><i class="bi bi-trash3"></i> Yes, remove it</button><a class="btn btn-success btn-lg" href="/agrilink_new/farmer/listings.php">No, keep it</a></div></form>
</div></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
