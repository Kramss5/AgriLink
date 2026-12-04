<?php
require_once __DIR__ . '/../includes/functions.php'; require_role('farmer'); require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->prepare("SELECT l.*, c.category_name FROM produce_listings l JOIN categories c ON c.category_id=l.category_id WHERE l.farmer_id=? AND l.listing_status <> 'Removed' ORDER BY l.listing_id DESC");
$stmt->execute([$_SESSION['actor_id']]); $listings = $stmt->fetchAll();
$layout = 'sidebar'; $pageTitle = 'My Produce'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>My produce</h1><p>These are the items buyers can see and order.</p></div><a class="btn btn-success btn-lg" href="/agrilink_new/farmer/add_listing.php"><i class="bi bi-plus-circle-fill"></i> Add produce</a></div>
<?php if (!$listings): ?>
<div class="empty-card"><i class="bi bi-basket3-fill big" aria-hidden="true"></i><p class="mb-3">You have not added any produce yet.</p><a class="btn btn-success btn-lg" href="/agrilink_new/farmer/add_listing.php">Add your first produce</a></div>
<?php endif; ?>
<div class="row g-3">
<?php foreach ($listings as $item): ?>
    <div class="col-12 col-sm-6 col-xl-4"><article class="listing-card">
        <?= product_thumb($item['produce_name'], $item['category_name'], '', $item['image_path'] ?? null) ?>
        <h2><?= e($item['produce_name']) ?></h2>
        <div><?= status_pill($item['listing_status']) ?> <span class="product-meta ms-1"><?= e($item['category_name']) ?></span></div>
        <div class="product-meta mt-2">Harvested: <?= $item['harvest_date'] ? e(date('M j, Y', strtotime($item['harvest_date']))) : 'Add harvest date' ?></div>
        <div class="facts"><span><strong>₱<?= number_format((float)$item['unit_price'], 2) ?></strong> per kg</span><span><strong><?= number_format((float)$item['available_qty'], 2) ?></strong> kg left</span></div>
        <?php if($item['listing_status']!=='Removed'): ?><div class="actions">
            <a class="btn btn-success" href="/agrilink_new/farmer/edit_listing.php?id=<?= (int)$item['listing_id'] ?>"><i class="bi bi-pencil-fill"></i> Change price or stock</a>
            <a class="btn btn-outline-danger" href="/agrilink_new/farmer/delete_listing.php?id=<?= (int)$item['listing_id'] ?>"><i class="bi bi-trash3"></i> Remove</a>
        </div><?php else: ?><p class="small text-secondary mt-2 mb-0">Removed from buyer view.</p><?php endif; ?>
    </article></div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

