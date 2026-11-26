<?php
require_once __DIR__ . '/../includes/functions.php'; require_role('farmer'); require_once __DIR__ . '/../config/db.php';
$farmerId = (int)$_SESSION['actor_id'];
$stat = $pdo->prepare("SELECT (SELECT COUNT(*) FROM produce_listings WHERE farmer_id=:f1) AS products,(SELECT COUNT(*) FROM orders WHERE farmer_id=:f2 AND order_status='Pending') AS pending,(SELECT COUNT(*) FROM orders WHERE farmer_id=:f3 AND order_status='Completed') AS done,(SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE farmer_id=:f4 AND order_status='Completed') AS sales");
$stat->execute(['f1' => $farmerId, 'f2' => $farmerId, 'f3' => $farmerId, 'f4' => $farmerId]);
$s = $stat->fetch();
$farm = $pdo->prepare('SELECT farm_name FROM farmers WHERE farmer_id=?'); $farm->execute([$farmerId]);
$farmName = (string)$farm->fetchColumn();
$pending = (int)$s['pending']; $products = (int)$s['products']; $done = (int)$s['done'];
$bannerImg = asset_url('farm-banner.jpg');
$layout = 'sidebar'; $pageTitle = 'Home'; require __DIR__ . '/../includes/header.php';
?>
<div class="greeting"><span class="avatar"><?= e(initials((string)$_SESSION['actor_name'])) ?></span><div><h1>Hello, <?= e(first_name((string)$_SESSION['actor_name'])) ?>!</h1><div class="text-secondary"><?= e($farmName) ?> · What would you like to do today?</div></div></div>

<?php if ($pending > 0): ?>
<a class="notice notice-warn" href="/agrilink_new/farmer/orders.php?status=Pending"><i class="bi bi-bell-fill lead-icon"></i><div><strong>You have <?= $pending ?> new <?= plural($pending, 'order', 'orders') ?> waiting</strong>Tap here to answer</div><i class="bi bi-chevron-right go"></i></a>
<?php else: ?>
<div class="notice notice-ok"><i class="bi bi-check-circle-fill lead-icon"></i><div><strong>No new orders right now</strong>New orders from buyers will show up here.</div></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4"><a class="tile tile-primary" href="/agrilink_new/farmer/add_listing.php"><span class="tile-icon"><i class="bi bi-plus-circle-fill"></i></span><strong>Add produce</strong><span class="sub">Put something new up for sale</span></a></div>
    <div class="col-12 col-md-4"><a class="tile" href="/agrilink_new/farmer/listings.php"><span class="tile-icon"><i class="bi bi-basket3-fill"></i></span><strong>My produce</strong><span class="sub"><?= $products ?> <?= plural($products, 'item', 'items') ?> listed · change price or stock</span></a></div>
    <div class="col-12 col-md-4"><a class="tile" href="/agrilink_new/farmer/orders.php"><span class="tile-icon"><i class="bi bi-receipt"></i></span><strong>Orders</strong><span class="sub">See and answer buyer orders</span><?php if ($pending > 0): ?><b class="nav-badge"><?= $pending ?> new</b><?php endif; ?></a></div>
</div>

<div class="panel earnings mb-4">
    <i class="bi bi-cash-coin"></i>
    <div><div class="text-secondary">Money earned so far</div><div class="amount">₱<?= number_format((float)$s['sales'], 2) ?></div><div class="small text-secondary">From <?= $done ?> completed <?= plural($done, 'order', 'orders') ?></div></div>
</div>

<section class="banner" <?= $bannerImg ? 'style="background-image:url(' . e($bannerImg) . ')"' : '' ?>><h2>Growing together for<br>a better tomorrow.</h2></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
