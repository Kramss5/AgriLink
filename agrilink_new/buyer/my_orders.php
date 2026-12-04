<?php
require_once __DIR__ . '/../includes/functions.php';require_role('buyer');require_once __DIR__ . '/../config/db.php';
$statuses=['Pending','Accepted','Declined','Completed'];$filter=(string)($_GET['status']??'');if(!in_array($filter,$statuses,true))$filter='';
$sql='SELECT o.*,f.farm_name,(SELECT GROUP_CONCAT(CONCAT(l.produce_name," (",FORMAT(oi.quantity,2)," kg)") ORDER BY l.produce_name SEPARATOR ", ") FROM order_items oi JOIN produce_listings l ON l.listing_id=oi.listing_id WHERE oi.order_id=o.order_id) AS items FROM orders o JOIN farmers f ON f.farmer_id=o.farmer_id WHERE o.buyer_id=?';$params=[$_SESSION['actor_id']];
if($filter!==''){$sql.=' AND o.order_status=?';$params[]=$filter;}
$sql.=' ORDER BY o.date_placed DESC,o.order_id DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$orders=$stmt->fetchAll();
$layout='sidebar';$pageTitle='My Orders';require __DIR__.'/../includes/header.php';
?>
<h1 class="h2 mb-1"><i class="bi bi-clipboard-check text-success"></i> Order management</h1><p class="text-secondary">Track and manage your orders.</p>
<nav class="tabs-lite" aria-label="Order status"><a class="<?= $filter===''?'active':'' ?>" href="my_orders.php">All orders</a><?php foreach($statuses as $st): ?><a class="<?= $filter===$st?'active':'' ?>" href="my_orders.php?status=<?= e($st) ?>"><?= e($st) ?></a><?php endforeach; ?></nav>
<?php if(!$orders): ?><div class="empty-card"><?= $filter===''?'You have not placed an order yet. <a href="/agrilink_new/buyer/catalog.php">Browse the marketplace</a>.':'No '.e(strtolower($filter)).' orders.' ?></div><?php else: ?>
<div class="table-card"><div class="table-responsive"><table class="table data-table"><thead><tr><th>Order ID</th><th>Placed</th><th>Farm</th><th>Items</th><th>Preferred date/time</th><th>Receive at</th><th>Total</th><th>Status</th></tr></thead><tbody>
<?php foreach($orders as $o): ?><tr><td class="fw-semibold">#<?= (int)$o['order_id'] ?></td><td class="text-nowrap"><?= e(date('M j, Y',strtotime((string)$o['date_placed']))) ?></td><td><?= e($o['farm_name']) ?></td><td><?= e($o['items']) ?></td><td><?= $o['preferred_date']?e(date('M j, Y',strtotime($o['preferred_date']))):'—' ?><?= $o['preferred_time']?'<div class="small text-secondary">'.e(date('g:i A',strtotime($o['preferred_time']))).'</div>':'' ?></td><td><?= e($o['delivery_address']?:$o['fulfillment_method']) ?></td><td class="text-nowrap">₱<?= number_format((float)$o['total_amount'],2) ?><div class="small text-secondary">COD</div></td><td><?= status_pill($o['order_status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div><?php endif; ?>
<div class="strip"><i class="bi bi-truck"></i>Fast. Reliable. Local.</div>
<?php require __DIR__.'/../includes/footer.php'; ?>


