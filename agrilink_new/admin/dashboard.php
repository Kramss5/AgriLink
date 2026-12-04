<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
require_once __DIR__ . '/../config/db.php';
$counts = [
    'farmers' => (int)$pdo->query('SELECT COUNT(*) FROM farmers')->fetchColumn(),
    'buyers' => (int)$pdo->query('SELECT COUNT(*) FROM buyers')->fetchColumn(),
    'suspended' => (int)$pdo->query("SELECT (SELECT COUNT(*) FROM farmers WHERE account_status='Suspended') + (SELECT COUNT(*) FROM buyers WHERE account_status='Suspended')")->fetchColumn(),
    'listings' => (int)$pdo->query("SELECT COUNT(*) FROM produce_listings WHERE listing_status<>'Removed'")->fetchColumn(),
    'removed' => (int)$pdo->query("SELECT COUNT(*) FROM produce_listings WHERE listing_status='Removed'")->fetchColumn(),
    'orders' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'flagged' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE is_flagged=1')->fetchColumn(),
];
$layout='sidebar'; $pageTitle='Admin Dashboard'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Administrator dashboard</h1><p>Review AgriLink users, produce, and orders.</p></div></div>
<div class="row g-3">
<?php foreach ([['Farmers',$counts['farmers'],'farmer'],['Buyers',$counts['buyers'],'bi-basket2'],['Suspended users',$counts['suspended'],'bi-person-slash'],['Active listings',$counts['listings'],'bi-card-list'],['Removed listings',$counts['removed'],'bi-eye-slash'],['Orders',$counts['orders'],'bi-receipt'],['Flagged orders',$counts['flagged'],'bi-flag']] as [$label,$number,$icon]): ?>
<div class="col-6 col-lg-4"><div class="stat-card"><?php if ($icon === 'farmer'): ?><img class="farmer-stat-icon" src="/agrilink_new/assets/img/farmer-icon.svg" alt=""><?php else: ?><i class="bi <?= e($icon) ?>"></i><?php endif; ?><div class="num"><?= (int)$number ?></div><div class="lbl"><?= e($label) ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="d-flex flex-wrap gap-2 mt-4"><a class="btn btn-success btn-lg" href="/agrilink_new/admin/users.php">Review users</a><a class="btn btn-outline-success btn-lg" href="/agrilink_new/admin/listings.php">Review listings</a><a class="btn btn-outline-success btn-lg" href="/agrilink_new/admin/orders.php">Review orders</a></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>




