<?php
require_once __DIR__ . '/../includes/functions.php';require_role('farmer');require_once __DIR__ . '/../config/db.php';
$farmerId=(int)$_SESSION['actor_id'];$stmt=$pdo->prepare('SELECT farm_location,offers_pickup,offers_delivery,pickup_address,delivery_area FROM farmers WHERE farmer_id=?');$stmt->execute([$farmerId]);$settings=$stmt->fetch();if(!$settings){http_response_code(404);exit('Farmer not found.');}
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$pickup=isset($_POST['offers_pickup'])?1:0;$delivery=isset($_POST['offers_delivery'])?1:0;$pickupAddress=trim((string)($_POST['pickup_address']??''));$deliveryArea=trim((string)($_POST['delivery_area']??''));
 if(!$pickup&&!$delivery)$errors[]='Turn on pickup, delivery, or both so buyers can receive your produce.';
 if($pickup&&$pickupAddress==='')$errors[]='Enter the address where buyers can pick up orders.';
 if($delivery&&$deliveryArea==='')$errors[]='Enter the towns, cities, or areas where you deliver.';
 if(mb_strlen($pickupAddress)>200||mb_strlen($deliveryArea)>255)$errors[]='One of the settings is too long.';
 if(!$errors){$update=$pdo->prepare('UPDATE farmers SET offers_pickup=?,offers_delivery=?,pickup_address=?,delivery_area=? WHERE farmer_id=?');$update->execute([$pickup,$delivery,$pickup?$pickupAddress:null,$delivery?$deliveryArea:null,$farmerId]);set_message('success','Your pickup and delivery options were saved.');redirect('/agrilink_new/farmer/settings.php');}
 $settings=array_merge($settings,['offers_pickup'=>$pickup,'offers_delivery'=>$delivery,'pickup_address'=>$pickupAddress,'delivery_area'=>$deliveryArea]);
}
$layout='sidebar';$pageTitle='Pickup & Delivery';require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Pickup & delivery</h1><p>Choose how buyers can receive your produce.</p></div></div>
<div class="row"><div class="col-xl-8"><div class="form-card"><?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="offers_pickup" name="offers_pickup" value="1" <?= (int)$settings['offers_pickup']?'checked':'' ?>><label class="form-check-label fw-semibold" for="offers_pickup">I offer farm pickup</label></div><div class="mb-4"><label class="form-label" for="pickup_address">Pickup address</label><input class="form-control form-control-lg" id="pickup_address" name="pickup_address" maxlength="200" value="<?= e($settings['pickup_address']?:$settings['farm_location']) ?>"><div class="form-hint">Buyers will see this address at checkout.</div></div>
<div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="offers_delivery" name="offers_delivery" value="1" <?= (int)$settings['offers_delivery']?'checked':'' ?>><label class="form-check-label fw-semibold" for="offers_delivery">I offer direct delivery</label></div><div class="mb-4"><label class="form-label" for="delivery_area">Delivery area</label><input class="form-control form-control-lg" id="delivery_area" name="delivery_area" maxlength="255" placeholder="Example: Cebu City and Talisay" value="<?= e((string)$settings['delivery_area']) ?>"><div class="form-hint">List the towns or cities where you can deliver.</div></div><button class="btn btn-success btn-lg" type="submit">Save settings</button></form></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
