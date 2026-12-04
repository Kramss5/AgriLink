<?php
require_once __DIR__ . '/../includes/functions.php';require_role('farmer');require_once __DIR__ . '/../config/db.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT)?:filter_input(INPUT_POST,'listing_id',FILTER_VALIDATE_INT);if(!$id){set_message('danger','That produce was not found.');redirect('/agrilink_new/farmer/listings.php');}
$stmt=$pdo->prepare('SELECT produce_name,listing_status FROM produce_listings WHERE listing_id=? AND farmer_id=?');$stmt->execute([$id,(int)$_SESSION['actor_id']]);$listing=$stmt->fetch();if(!$listing){http_response_code(404);exit('Listing not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$pdo->beginTransaction();
 try{$lock=$pdo->prepare('SELECT listing_status FROM produce_listings WHERE listing_id=? AND farmer_id=? FOR UPDATE');$lock->execute([$id,(int)$_SESSION['actor_id']]);if(!$lock->fetch())throw new RuntimeException('Listing not found.');$update=$pdo->prepare("UPDATE produce_listings SET listing_status='Removed' WHERE listing_id=? AND farmer_id=?");$update->execute([$id,(int)$_SESSION['actor_id']]);$cart=$pdo->prepare('DELETE FROM cart_items WHERE listing_id=?');$cart->execute([$id]);$pdo->commit();set_message('success','Produce removed from the marketplace. Past order history is kept.');redirect('/agrilink_new/farmer/listings.php');}
 catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();set_message('danger','Could not remove this produce.');redirect('/agrilink_new/farmer/listings.php');}
}
$layout='sidebar';$pageTitle='Remove Produce';require __DIR__.'/../includes/header.php';
?>
<div class="row"><div class="col-xl-7"><div class="form-card"><h1 class="h2 mb-3">Remove this produce?</h1><p class="fs-5">Remove <strong><?= e($listing['produce_name']) ?></strong> from the marketplace? Buyers will no longer see it. Past order history will stay saved.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="listing_id" value="<?= (int)$id ?>"><div class="d-grid gap-2 d-sm-flex"><button class="btn btn-danger btn-lg" type="submit"><i class="bi bi-eye-slash"></i> Yes, remove it</button><a class="btn btn-success btn-lg" href="/agrilink_new/farmer/listings.php">Cancel</a></div></form></div></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
