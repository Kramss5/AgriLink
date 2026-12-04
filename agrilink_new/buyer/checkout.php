<?php
require_once __DIR__ . '/../includes/functions.php';require_role('buyer');require_once __DIR__ . '/../config/db.php';
$buyerId=(int)$_SESSION['actor_id'];$buyerStmt=$pdo->prepare('SELECT delivery_address FROM buyers WHERE buyer_id=?');$buyerStmt->execute([$buyerId]);$buyerDefaultAddress=(string)($buyerStmt->fetchColumn()?:'');
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$preferredDate=trim((string)($_POST['preferred_date']??''));$preferredTime=trim((string)($_POST['preferred_time']??''));$date=DateTimeImmutable::createFromFormat('!Y-m-d',$preferredDate);$dateErrors=DateTimeImmutable::getLastErrors();
 if(!$date||($dateErrors&&($dateErrors['warning_count']||$dateErrors['error_count']))||$date->format('Y-m-d')!==$preferredDate||$preferredDate<date('Y-m-d')){set_message('danger','Choose a valid preferred date today or later.');redirect('/agrilink_new/buyer/checkout.php');}
 if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$preferredTime)){set_message('danger','Choose a valid preferred time.');redirect('/agrilink_new/buyer/checkout.php');}
 try{
  $pdo->beginTransaction();
  $lock=$pdo->prepare('SELECT ci.listing_id,ci.quantity,l.farmer_id,l.produce_name,l.unit_price,l.available_qty,l.listing_status,f.account_status,f.offers_pickup,f.offers_delivery,f.pickup_address,f.delivery_area,f.farm_location FROM cart_items ci JOIN produce_listings l ON l.listing_id=ci.listing_id JOIN farmers f ON f.farmer_id=l.farmer_id WHERE ci.buyer_id=? ORDER BY l.farmer_id,l.listing_id FOR UPDATE');$lock->execute([$buyerId]);$rows=$lock->fetchAll();
  if(!$rows)throw new RuntimeException('Your cart is empty.');
  $groups=[];
  foreach($rows as $row){
   if($row['account_status']!=='Active'||$row['listing_status']!=='Available'||(float)$row['available_qty']<=0)throw new RuntimeException($row['produce_name'].' is no longer available. Remove it from your cart.');
   if((float)$row['quantity']<=0||(float)$row['quantity']>(float)$row['available_qty'])throw new RuntimeException('There is not enough stock for '.$row['produce_name'].'. Update its quantity.');
   $fid=(int)$row['farmer_id'];$groups[$fid]['rows'][]=$row;$groups[$fid]['seller']=$row;
  }
  $insertOrder=$pdo->prepare('INSERT INTO orders (buyer_id,farmer_id,fulfillment_method,total_amount,payment_method,order_status,preferred_date,preferred_time,delivery_address) VALUES (?,?,?,? ,\'COD\',\'Pending\',?,?,?)');
  $insertItem=$pdo->prepare('INSERT INTO order_items (order_id,listing_id,quantity,unit_price) VALUES (?,?,?,?)');
  $updateStock=$pdo->prepare("UPDATE produce_listings SET available_qty=?,listing_status=? WHERE listing_id=? AND listing_status='Available'");
  foreach($groups as $farmerId=>$group){
   $seller=$group['seller'];$settings=$_POST['fulfillment'][$farmerId]??[];if(!is_array($settings))$settings=[];$method=(string)($settings['method']??'');
   $pickupAllowed=(int)$seller['offers_pickup']===1;$deliveryAllowed=(int)$seller['offers_delivery']===1;
   if(($method==='Farm Pickup'&&!$pickupAllowed)||($method==='Direct Delivery'&&!$deliveryAllowed)||!in_array($method,['Farm Pickup','Direct Delivery'],true))throw new RuntimeException('Choose an available delivery option for '.$seller['produce_name'].'.');
   if(!$pickupAllowed&&!$deliveryAllowed)throw new RuntimeException('A farmer has not enabled pickup or delivery yet. Remove those items and contact the farmer.');
   $address='';
   if($method==='Direct Delivery'){$address=trim((string)($settings['address']??''));if($address===''||mb_strlen($address)>255)throw new RuntimeException('Enter a delivery address for each delivery order.');}
   else{$address=trim((string)($seller['pickup_address']?:$seller['farm_location']));}
   $total=0.0;foreach($group['rows'] as $row)$total+=(float)$row['quantity']*(float)$row['unit_price'];$total=round($total,2);
   $insertOrder->execute([$buyerId,$farmerId,$method,$total,$preferredDate,$preferredTime.':00',$address]);$orderId=(int)$pdo->lastInsertId();
   foreach($group['rows'] as $row){$insertItem->execute([$orderId,(int)$row['listing_id'],$row['quantity'],$row['unit_price']]);$remaining=round((float)$row['available_qty']-(float)$row['quantity'],2);$updateStock->execute([$remaining,$remaining>0?'Available':'Sold Out',(int)$row['listing_id']]);if($updateStock->rowCount()!==1)throw new RuntimeException('Stock changed while checking out. Please try again.');}
   create_notification($pdo,'farmer',(int)$farmerId,'A buyer placed order #'.$orderId.'. Review it in your Orders page.');
  }
  $clear=$pdo->prepare('DELETE FROM cart_items WHERE buyer_id=?');$clear->execute([$buyerId]);
  $pdo->commit();set_message('success','Your orders were placed. Each farmer received a separate order.');redirect('/agrilink_new/buyer/my_orders.php');
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();set_message('danger',$ex instanceof RuntimeException?$ex->getMessage():'Checkout failed. No order was saved. Please try again.');redirect('/agrilink_new/buyer/checkout.php');}
}
$stmt=$pdo->prepare('SELECT ci.quantity,l.listing_id,l.produce_name,l.unit_price,l.available_qty,l.listing_status,l.farmer_id,f.farm_name,f.offers_pickup,f.offers_delivery,f.pickup_address,f.delivery_area,f.farm_location FROM cart_items ci JOIN produce_listings l ON l.listing_id=ci.listing_id JOIN farmers f ON f.farmer_id=l.farmer_id WHERE ci.buyer_id=? ORDER BY f.farm_name,l.produce_name');$stmt->execute([$buyerId]);$cartRows=$stmt->fetchAll();$groups=[];foreach($cartRows as $row){$fid=(int)$row['farmer_id'];$groups[$fid]['rows'][]=$row;$groups[$fid]['seller']=$row;$groups[$fid]['total']=($groups[$fid]['total']??0)+(float)$row['quantity']*(float)$row['unit_price'];}
$layout='sidebar';$pageTitle='Checkout';require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Checkout</h1><p>Choose when you want each farmer’s order and how you will receive it.</p></div></div>
<?php if(!$groups): ?><div class="empty-card">Your cart is empty. <a href="/agrilink_new/buyer/catalog.php">Browse produce</a>.</div><?php else: ?>
<form method="post"><?= csrf_field() ?>
<div class="form-card mb-3"><h2 class="h5">Preferred schedule</h2><div class="row g-3"><div class="col-md-6"><label class="form-label" for="preferred_date">Preferred date</label><input class="form-control form-control-lg" type="date" id="preferred_date" name="preferred_date" min="<?= e(date('Y-m-d')) ?>" required></div><div class="col-md-6"><label class="form-label" for="preferred_time">Preferred time</label><input class="form-control form-control-lg" type="time" id="preferred_time" name="preferred_time" required></div></div></div>
<?php foreach($groups as $farmerId=>$group): $seller=$group['seller']; ?><article class="form-card mb-3"><h2 class="h5"><?= e($seller['farm_name']) ?></h2><ul class="mb-3"><?php foreach($group['rows'] as $item): ?><li><?= e($item['produce_name']) ?> · <?= number_format((float)$item['quantity'],2) ?> kg · ₱<?= number_format((float)$item['quantity']*(float)$item['unit_price'],2) ?></li><?php endforeach; ?></ul><p class="fw-semibold">Subtotal: ₱<?= number_format((float)$group['total'],2) ?></p>
<label class="form-label" for="method-<?= (int)$farmerId ?>">How will you receive it?</label><select class="form-select form-select-lg mb-3" id="method-<?= (int)$farmerId ?>" name="fulfillment[<?= (int)$farmerId ?>][method]" required><?php if((int)$seller['offers_pickup']): ?><option value="Farm Pickup">Farm pickup</option><?php endif; ?><?php if((int)$seller['offers_delivery']): ?><option value="Direct Delivery">Direct delivery</option><?php endif; ?></select>
<?php if((int)$seller['offers_pickup']): ?><div class="small text-secondary mb-2"><strong>Pickup:</strong> <?= e($seller['pickup_address']?:$seller['farm_location']) ?></div><?php endif; ?><?php if((int)$seller['offers_delivery']): ?><div class="small text-secondary mb-2"><strong>Delivery area:</strong> <?= e($seller['delivery_area']?:'Ask the farmer to confirm') ?></div><label class="form-label" for="address-<?= (int)$farmerId ?>">Delivery address (if choosing delivery)</label><input class="form-control mb-2" id="address-<?= (int)$farmerId ?>" name="fulfillment[<?= (int)$farmerId ?>][address]" maxlength="255" autocomplete="street-address" value="<?= e($buyerDefaultAddress) ?>"><?php endif; ?></article><?php endforeach; ?>
<button class="btn btn-success btn-lg" type="submit">Place all orders</button> <a class="btn btn-outline-secondary btn-lg" href="/agrilink_new/buyer/cart.php">Back to cart</a></form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
