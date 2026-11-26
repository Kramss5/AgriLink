<?php
require_once __DIR__ . '/../includes/functions.php'; require_role('buyer'); require_once __DIR__ . '/../config/db.php';
$buyerId=(int)$_SESSION['actor_id'];
$stat=$pdo->prepare("SELECT COUNT(*) AS orders, COALESCE(SUM(order_status='Pending'),0) AS pending, COALESCE(SUM(CASE WHEN order_status='Completed' THEN total_amount ELSE 0 END),0) AS spent FROM orders WHERE buyer_id=?");$stat->execute([$buyerId]);$s=$stat->fetch();
$recent=$pdo->prepare('SELECT o.order_id,o.total_amount,o.order_status,f.farm_name FROM orders o JOIN farmers f ON f.farmer_id=o.farmer_id WHERE o.buyer_id=? ORDER BY o.date_placed DESC,o.order_id DESC LIMIT 5');$recent->execute([$buyerId]);$orders=$recent->fetchAll();
$bannerImg=asset_url('basket-banner.jpg');
$layout='sidebar';$pageTitle='Buyer Dashboard';require __DIR__.'/../includes/header.php';
?>
<div class="greeting"><span class="avatar"><?= e(initials((string)$_SESSION['actor_name'])) ?></span><div><h1>Hello, <?= e((string)$_SESSION['actor_name']) ?>!</h1><div class="text-secondary">Shop fresh. Live healthy.</div></div></div>
<div class="row g-3 mb-4">
    <div class="col-4"><div class="stat-card"><i class="bi bi-receipt"></i><div class="num"><?= (int)$s['orders'] ?></div><div class="lbl">Orders</div></div></div>
    <div class="col-4"><div class="stat-card"><i class="bi bi-hourglass-split"></i><div class="num"><?= (int)$s['pending'] ?></div><div class="lbl">Pending</div></div></div>
    <div class="col-4"><div class="stat-card"><i class="bi bi-wallet2"></i><div class="num">₱<?= number_format((float)$s['spent'],2) ?></div><div class="lbl">Total paid</div></div></div>
</div>
<div class="panel mb-4">
    <div class="panel-head"><h2>Recent orders</h2><a class="small fw-semibold text-decoration-none" href="/agrilink_new/buyer/my_orders.php">View all</a></div>
    <?php if(!$orders): ?><div class="empty-card">No orders yet. <a href="/agrilink_new/buyer/catalog.php">Browse the marketplace</a> to place your first order.</div><?php else: ?>
    <div class="table-responsive"><table class="table data-table"><thead><tr><th>Order ID</th><th>Farm</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach($orders as $o): ?><tr><td>#<?= (int)$o['order_id'] ?></td><td><?= e($o['farm_name']) ?></td><td>₱<?= number_format((float)$o['total_amount'],2) ?></td><td><?= status_pill($o['order_status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<section class="banner" <?= $bannerImg ? 'style="background-image:url('.e($bannerImg).')"' : '' ?>><h2>Fresh choices.<br>Healthy life.</h2><a class="btn btn-success" href="/agrilink_new/buyer/catalog.php">Shop now</a></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
