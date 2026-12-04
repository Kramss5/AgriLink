<?php
require_once __DIR__ . '/../includes/functions.php';require_role('buyer');require_once __DIR__ . '/../config/db.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST required.');}
verify_csrf();$buyerId=(int)$_SESSION['actor_id'];$action=(string)($_POST['action']??'');$listingId=filter_input(INPUT_POST,'listing_id',FILTER_VALIDATE_INT);
try{
 if(!$listingId)throw new RuntimeException('Choose a valid produce listing.');
 if($action==='add'){
  $quantity=valid_decimal($_POST['quantity']??null);
  if($quantity===null)throw new RuntimeException('Enter a quantity greater than zero.');
  $find=$pdo->prepare("SELECT l.listing_id,l.available_qty,l.listing_status FROM produce_listings l JOIN farmers f ON f.farmer_id=l.farmer_id WHERE l.listing_id=? AND f.account_status='Active'");$find->execute([$listingId]);$listing=$find->fetch();
  if(!$listing||$listing['listing_status']!=='Available'||(float)$listing['available_qty']<=0)throw new RuntimeException('That produce is not available.');
  $check=$pdo->prepare('SELECT quantity FROM cart_items WHERE buyer_id=? AND listing_id=?');$check->execute([$buyerId,$listingId]);$old=(float)($check->fetchColumn()?:0);
  if($old+$quantity>(float)$listing['available_qty'])throw new RuntimeException('Your cart quantity would be above current stock. Choose less.');
  $cart=$pdo->prepare('INSERT INTO cart_items (buyer_id,listing_id,quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)');$cart->execute([$buyerId,$listingId,$quantity]);
  set_message('success','Added to your cart.');
 }elseif($action==='update'){
  $quantity=valid_decimal($_POST['quantity']??null);if($quantity===null)throw new RuntimeException('Enter a quantity greater than zero.');
  $check=$pdo->prepare("SELECT l.available_qty,l.listing_status FROM produce_listings l JOIN farmers f ON f.farmer_id=l.farmer_id WHERE l.listing_id=? AND f.account_status='Active'");$check->execute([$listingId]);$listing=$check->fetch();
  if(!$listing||$listing['listing_status']!=='Available'||$quantity>(float)$listing['available_qty'])throw new RuntimeException('That quantity is not available. Check the current stock.');
  $stmt=$pdo->prepare('UPDATE cart_items SET quantity=? WHERE buyer_id=? AND listing_id=?');$stmt->execute([$quantity,$buyerId,$listingId]);set_message('success','Cart quantity updated.');
 }elseif($action==='remove'){
  $stmt=$pdo->prepare('DELETE FROM cart_items WHERE buyer_id=? AND listing_id=?');$stmt->execute([$buyerId,$listingId]);set_message('success','Produce removed from your cart.');
 }else{throw new RuntimeException('Choose a valid cart action.');}
}catch(RuntimeException $ex){set_message('danger',$ex->getMessage());}
redirect($action==='add'?'/agrilink_new/buyer/catalog.php':'/agrilink_new/buyer/cart.php');
