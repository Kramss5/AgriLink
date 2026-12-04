<?php
require_once __DIR__ . '/../includes/functions.php';require_role('admin');require_once __DIR__ . '/../config/db.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=filter_input(INPUT_POST,'listing_id',FILTER_VALIDATE_INT);$reason=trim((string)($_POST['reason']??''));
 if(!$id||$reason===''||mb_strlen($reason)>450){set_message('danger','Choose a listing and enter a short reason.');redirect('/agrilink_new/admin/listings.php');}
 $pdo->beginTransaction();
 try{$lock=$pdo->prepare('SELECT listing_id,farmer_id,produce_name,listing_status FROM produce_listings WHERE listing_id=? FOR UPDATE');$lock->execute([$id]);$listing=$lock->fetch();if(!$listing)throw new RuntimeException('Listing not found.');if($listing['listing_status']==='Removed')throw new RuntimeException('That listing is already removed.');$update=$pdo->prepare("UPDATE produce_listings SET listing_status='Removed' WHERE listing_id=?");$update->execute([$id]);$clearCart=$pdo->prepare('DELETE FROM cart_items WHERE listing_id=?');$clearCart->execute([$id]);create_notification($pdo,'farmer',(int)$listing['farmer_id'],'Your listing “'.$listing['produce_name'].'” was removed by an administrator. Reason: '.$reason);$pdo->commit();set_message('success','Listing removed and the farmer was notified.');}
 catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();set_message('danger',$ex instanceof RuntimeException?$ex->getMessage():'Could not remove the listing.');}
 redirect('/agrilink_new/admin/listings.php');
}
$rows=$pdo->query('SELECT l.listing_id,l.produce_name,l.unit_price,l.available_qty,l.listing_status,l.harvest_date,f.farm_name,f.full_name,f.email FROM produce_listings l JOIN farmers f ON f.farmer_id=l.farmer_id ORDER BY CASE WHEN l.listing_status="Removed" THEN 1 ELSE 0 END,l.listing_id DESC')->fetchAll();
$layout='sidebar';$pageTitle='Listings Monitor';require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Listings monitor</h1><p>Review produce listings. Removing one hides it from buyers and notifies its farmer.</p></div></div>
<div class="d-grid gap-3"><?php foreach($rows as $row): ?><article class="order-card"><div class="order-head"><h2><?= e($row['produce_name']) ?></h2><?= status_pill($row['listing_status']) ?></div><div class="product-meta"><?= e($row['farm_name']) ?> · <?= e($row['full_name']) ?> · <?= e($row['email']) ?></div><p class="mb-2">₱<?= number_format((float)$row['unit_price'],2) ?>/kg · <?= number_format((float)$row['available_qty'],2) ?> kg<?php if($row['harvest_date']): ?> · Harvested <?= e(date('M j, Y',strtotime($row['harvest_date']))) ?><?php endif; ?></p>
<?php if($row['listing_status']!=='Removed'): ?><form method="post" class="row g-2 align-items-end" onsubmit="return confirm('Remove this listing and notify its farmer?')"><?= csrf_field() ?><input type="hidden" name="listing_id" value="<?= (int)$row['listing_id'] ?>"><div class="col-md-9"><label class="form-label" for="reason-<?= (int)$row['listing_id'] ?>">Reason to farmer</label><input class="form-control" id="reason-<?= (int)$row['listing_id'] ?>" name="reason" maxlength="450" required></div><div class="col-md-3"><button class="btn btn-outline-danger w-100" type="submit">Remove listing</button></div></form><?php endif; ?></article><?php endforeach; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
