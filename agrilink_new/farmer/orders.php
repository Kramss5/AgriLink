<?php
require_once __DIR__ . '/../includes/functions.php'; require_role('farmer'); require_once __DIR__ . '/../config/db.php';
$farmerId=(int)$_SESSION['actor_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$orderId=filter_input(INPUT_POST,'order_id',FILTER_VALIDATE_INT);$action=(string)($_POST['action']??'');
 if(!$orderId||!in_array($action,['accept','decline','complete'],true)){set_message('danger','Choose a valid order action.');redirect('/agrilink_new/farmer/orders.php');}
 try{
  $pdo->beginTransaction();$lock=$pdo->prepare('SELECT order_id,buyer_id,order_status FROM orders WHERE order_id=? AND farmer_id=? FOR UPDATE');$lock->execute([$orderId,$farmerId]);$order=$lock->fetch();
  if(!$order)throw new RuntimeException('Order not found.');
  if($action==='accept'){
   if($order['order_status']!=='Pending')throw new RuntimeException('Only pending orders can be accepted.');
   $update=$pdo->prepare("UPDATE orders SET order_status='Accepted' WHERE order_id=? AND farmer_id=?");$update->execute([$orderId,$farmerId]);$notice='Order accepted. Please prepare the produce.';$buyerNotice='The farmer accepted your order. Check the order page for your schedule.';
  }elseif($action==='complete'){
   if($order['order_status']!=='Accepted')throw new RuntimeException('Only accepted orders can be completed.');
   $update=$pdo->prepare("UPDATE orders SET order_status='Completed' WHERE order_id=? AND farmer_id=?");$update->execute([$orderId,$farmerId]);$notice='Done! The order is completed.';$buyerNotice='The farmer marked your order as completed.';
  }else{
   if($order['order_status']!=='Pending')throw new RuntimeException('Only pending orders can be declined.');
   $items=$pdo->prepare('SELECT listing_id,quantity FROM order_items WHERE order_id=?');$items->execute([$orderId]);$rows=$items->fetchAll();if(!$rows)throw new RuntimeException('Order items are missing.');
   $restore=$pdo->prepare("UPDATE produce_listings SET available_qty=available_qty+?,listing_status=CASE WHEN listing_status='Removed' THEN 'Removed' ELSE 'Available' END WHERE listing_id=? AND farmer_id=?");
   foreach($rows as $item){$restore->execute([$item['quantity'],$item['listing_id'],$farmerId]);if($restore->rowCount()!==1)throw new RuntimeException('Could not restore listing stock.');}
   $update=$pdo->prepare("UPDATE orders SET order_status='Declined' WHERE order_id=? AND farmer_id=?");$update->execute([$orderId,$farmerId]);$notice='Order declined and stock returned.';$buyerNotice='The farmer declined your order. No payment was collected.';
  }
  create_notification($pdo,'buyer',(int)$order['buyer_id'],$buyerNotice);
  $pdo->commit();set_message('success',$notice);
 }catch(Throwable $exception){if($pdo->inTransaction())$pdo->rollBack();set_message('danger',$exception instanceof RuntimeException?$exception->getMessage():'The order could not be updated. No partial change was saved.');}
 redirect('/agrilink_new/farmer/orders.php');
}
$statuses=['Pending','Accepted','Completed','Declined'];$filter=(string)($_GET['status']??'');if(!in_array($filter,$statuses,true))$filter='';
$sql='SELECT o.*,b.full_name AS buyer_name,b.phone AS buyer_phone,(SELECT GROUP_CONCAT(CONCAT(l.produce_name," (",FORMAT(oi.quantity,2)," kg)") ORDER BY l.produce_name SEPARATOR ", ") FROM order_items oi JOIN produce_listings l ON l.listing_id=oi.listing_id WHERE oi.order_id=o.order_id) AS items FROM orders o JOIN buyers b ON b.buyer_id=o.buyer_id WHERE o.farmer_id=?';$params=[$farmerId];
if($filter!==''){$sql.=' AND o.order_status=?';$params[]=$filter;}
$sql.=' ORDER BY o.date_placed DESC,o.order_id DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$orders=$stmt->fetchAll();
$hints=[
 'Pending'=>'Check the order. Press Accept if you can supply it, or Decline if you cannot.',
 'Accepted'=>'Prepare the produce. When the buyer has received it and paid you in cash, press Mark as done.',
 'Completed'=>'This order is done. You received the payment.',
 'Declined'=>'You declined this order. The kilograms were returned to your stock.',
];
$layout='sidebar';$pageTitle='Orders';require __DIR__.'/../includes/header.php';
?>
<div class="page-title"><div><h1>Orders</h1><p>Orders from buyers. Buyers pay you in cash when they receive the produce.</p></div></div>
<nav class="tabs-lite" aria-label="Order filter"><a class="<?= $filter===''?'active':'' ?>" href="orders.php">All</a><a class="<?= $filter==='Pending'?'active':'' ?>" href="orders.php?status=Pending">Pending</a><a class="<?= $filter==='Accepted'?'active':'' ?>" href="orders.php?status=Accepted">Accepted</a><a class="<?= $filter==='Completed'?'active':'' ?>" href="orders.php?status=Completed">Completed</a><a class="<?= $filter==='Declined'?'active':'' ?>" href="orders.php?status=Declined">Declined</a></nav>
<?php if(!$orders): ?><div class="empty-card"><i class="bi bi-receipt big" aria-hidden="true"></i><?= $filter===''?'No orders yet. When a buyer orders your produce, it will show here.':'No '.e(strtolower($filter)).' orders.' ?></div><?php endif; ?>
<div class="d-grid gap-3">
<?php foreach($orders as $order): $st=(string)$order['order_status']; ?>
<article class="order-card is-<?= e(strtolower($st)) ?>">
    <div class="order-head"><h2>Order #<?= (int)$order['order_id'] ?> · <?= e($order['buyer_name']) ?></h2><?= status_pill($st) ?></div>
    <div class="small text-secondary"><?= e(date('M j, Y g:i A',strtotime((string)$order['date_placed']))) ?></div>
    <div class="order-rows">
        <div class="order-row"><i class="bi bi-basket3-fill"></i><div><strong>Produce:</strong> <?= e($order['items']) ?></div></div>
        <div class="order-row"><i class="bi bi-cash-coin"></i><div><strong>Total: ₱<?= number_format((float)$order['total_amount'],2) ?></strong> · Buyer pays cash</div></div>
        <div class="order-row"><i class="bi bi-calendar-event"></i><div><strong>Preferred:</strong> <?= $order['preferred_date']?e(date('M j, Y',strtotime($order['preferred_date']))):'Not specified' ?><?= $order['preferred_time']?' at '.e(date('g:i A',strtotime($order['preferred_time']))):'' ?></div></div>
        <div class="order-row"><i class="bi <?= $order['fulfillment_method']==='Direct Delivery'?'bi-truck':'bi-shop' ?>"></i><div><strong><?= $order['fulfillment_method']==='Direct Delivery'?'Deliver to:':'Pickup at:' ?></strong> <?= e($order['delivery_address']?:$order['fulfillment_method']) ?></div></div>
        <div class="order-row"><i class="bi bi-telephone-fill"></i><div><strong>Buyer phone:</strong> <a href="tel:<?= e($order['buyer_phone']) ?>"><?= e($order['buyer_phone']) ?></a></div></div>
    </div>
    <div class="order-hint"><?= e($hints[$st] ?? '') ?></div>
    <?php if($st==='Pending'): ?>
    <div class="order-actions">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>"><input type="hidden" name="action" value="accept"><button class="btn btn-success btn-lg" type="submit"><i class="bi bi-check-lg"></i> Accept order</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>"><input type="hidden" name="action" value="decline"><button class="btn btn-outline-danger btn-lg" type="submit" onclick="return confirm('Decline this order? The kilograms will go back to your stock.')"><i class="bi bi-x-lg"></i> Decline</button></form>
    </div>
    <?php elseif($st==='Accepted'): ?>
    <div class="order-actions">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>"><input type="hidden" name="action" value="complete"><button class="btn btn-success btn-lg" type="submit" onclick="return confirm('Did the buyer receive the produce and pay you in cash?')"><i class="bi bi-check2-all"></i> Mark as done</button></form>
    </div>
    <?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php require __DIR__.'/../includes/footer.php'; ?>

