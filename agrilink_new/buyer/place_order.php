<?php
require_once __DIR__ . '/../includes/functions.php';require_role('buyer');require_once __DIR__ . '/../config/db.php';
$listingId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST,'listing_id',FILTER_VALIDATE_INT);if(!$listingId){set_message('danger','Choose a listing first.');redirect('/agrilink_new/buyer/catalog.php');}
$stmt=$pdo->prepare('SELECT l.*,c.category_name,f.farm_name,f.farm_location,f.full_name AS farmer_name FROM produce_listings l JOIN categories c ON c.category_id=l.category_id JOIN farmers f ON f.farmer_id=l.farmer_id WHERE l.listing_id=?');$stmt->execute([$listingId]);$listing=$stmt->fetch();if(!$listing){http_response_code(404);exit('Listing not found.');}
$error='';$quantity=(string)($_POST['quantity']??'1.00');$method=(string)($_POST['fulfillment_method']??'Farm Pickup');
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$qty=valid_decimal($_POST['quantity']??null);$method=(string)($_POST['fulfillment_method']??'');
 if($qty===null)$error='Enter an order quantity greater than zero.';elseif(!in_array($method,['Farm Pickup','Direct Delivery'],true))$error='Choose Farm Pickup or Direct Delivery.';
 if(!$error){
  try{$pdo->beginTransaction();$lock=$pdo->prepare('SELECT listing_id,farmer_id,unit_price,available_qty,listing_status FROM produce_listings WHERE listing_id=? FOR UPDATE');$lock->execute([$listingId]);$current=$lock->fetch();
   if(!$current||$current['listing_status']!=='Available'||(float)$current['available_qty']<=0)throw new RuntimeException('This listing is no longer available.');
   if($qty>(float)$current['available_qty'])throw new RuntimeException('There is not enough stock. Available quantity: '.number_format((float)$current['available_qty'],2).' kg.');
   $total=round($qty*(float)$current['unit_price'],2);$insert=$pdo->prepare("INSERT INTO orders (buyer_id,farmer_id,fulfillment_method,total_amount,payment_method,order_status) VALUES (?,?,?,?,'COD','Pending')");$insert->execute([$_SESSION['actor_id'],$current['farmer_id'],$method,$total]);$orderId=(int)$pdo->lastInsertId();
   $item=$pdo->prepare('INSERT INTO order_items (order_id,listing_id,quantity,unit_price) VALUES (?,?,?,?)');$item->execute([$orderId,$listingId,$qty,$current['unit_price']]);
   $remaining=round((float)$current['available_qty']-$qty,2);$update=$pdo->prepare('UPDATE produce_listings SET available_qty=?,listing_status=? WHERE listing_id=?');$update->execute([$remaining,$remaining<=0?'Sold Out':'Available',$listingId]);
   $pdo->commit();set_message('success','Your order was placed. Its status is Pending until the farmer responds.');redirect('/agrilink_new/buyer/my_orders.php');
  }catch(Throwable $exception){if($pdo->inTransaction())$pdo->rollBack();$error=$exception instanceof RuntimeException?$exception->getMessage():'The order could not be placed. No partial change was saved.';}
 }
}
$pageTitle='Product details';require __DIR__.'/../includes/header.php';
?>
<a class="text-decoration-none fw-semibold small" href="/agrilink_new/buyer/catalog.php"><i class="bi bi-arrow-left"></i> Back to marketplace</a>
<div class="form-card mt-3"><div class="row g-4">
  <div class="col-md-5"><?= product_thumb($listing['produce_name'],$listing['category_name'],'thumb-lg',$listing['image_path'] ?? null) ?></div>
  <div class="col-md-7">
    <span class="badge text-bg-success-subtle text-success-emphasis"><?= e($listing['category_name']) ?></span>
    <h1 class="h2 mt-2 mb-1"><?= e($listing['produce_name']) ?></h1>
    <div class="product-meta mb-2">Harvested: <?= !empty($listing['harvest_date']) ? e(date('M j, Y', strtotime($listing['harvest_date']))) : 'Date not provided' ?></div>
    <div class="detail-price">₱<?= number_format((float)$listing['unit_price'],2) ?><span> / kg</span></div>
    <div class="text-secondary"><?= number_format((float)$listing['available_qty'],2) ?> kg available</div>
    <div class="seller"><span class="avatar"><?= e(initials($listing['farmer_name'])) ?></span><div><div class="small text-secondary">Seller</div><strong><?= e($listing['farm_name']) ?></strong><div class="small text-secondary"><?= e($listing['farm_location']) ?></div></div></div>
    <?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="listing_id" value="<?= (int)$listingId ?>">
      <label class="form-label" for="quantity">Quantity (kg)</label>
      <div class="mb-3"><div class="qty"><button type="button" id="minus" aria-label="Decrease">−</button><input type="number" min="0.01" step="0.01" max="<?= e((string)$listing['available_qty']) ?>" id="quantity" name="quantity" required value="<?= e($quantity) ?>"><button type="button" id="plus" aria-label="Increase">+</button></div></div>
      <div class="form-label">Fulfillment method</div>
      <div class="seg mb-2"><div><input type="radio" id="m1" name="fulfillment_method" value="Farm Pickup" <?= $method!=='Direct Delivery'?'checked':'' ?>><label for="m1"><i class="bi bi-shop"></i> Farm Pickup</label></div><div><input type="radio" id="m2" name="fulfillment_method" value="Direct Delivery" <?= $method==='Direct Delivery'?'checked':'' ?>><label for="m2"><i class="bi bi-truck"></i> Direct Delivery</label></div></div>
      <div class="order-total"><span>Estimated total · Cash on Delivery</span><strong id="total">₱0.00</strong></div>
      <p class="small text-secondary">Coordinate pickup or delivery with the farmer after the order is accepted.</p>
      <button class="btn btn-success px-4" type="submit">Confirm order</button>
    </form>
  </div>
</div></div>
<script>
(function(){var q=document.getElementById('quantity'),t=document.getElementById('total'),p=<?= json_encode((float)$listing['unit_price']) ?>,max=<?= json_encode((float)$listing['available_qty']) ?>;
function upd(){var v=parseFloat(q.value);t.textContent='₱'+(isNaN(v)?0:v*p).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})}
function step(d){var v=parseFloat(q.value)||0;v=Math.min(max,Math.max(0.01,Math.round((v+d)*100)/100));q.value=v.toFixed(2);upd()}
document.getElementById('minus').onclick=function(){step(-1)};document.getElementById('plus').onclick=function(){step(1)};q.addEventListener('input',upd);upd();})();
</script>
<?php require __DIR__.'/../includes/footer.php'; ?>
