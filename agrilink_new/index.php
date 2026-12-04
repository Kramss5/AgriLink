<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/db.php';
if (current_role()) {
    redirect(dashboard_for(current_role()));
}
$featured = $pdo->query('SELECT l.*,c.category_name,f.farm_name,f.farmer_id FROM produce_listings l JOIN categories c ON c.category_id=l.category_id JOIN farmers f ON f.farmer_id=l.farmer_id WHERE l.listing_status="Available" AND l.available_qty>0 AND f.account_status="Active" ORDER BY l.listing_id DESC LIMIT 4')->fetchAll();
$heroImg = asset_url('hero.jpg');
$pageTitle = 'Fresh from local farms';
require __DIR__ . '/includes/header.php';
?>
<section class="hero" <?= $heroImg ? 'style="background-image:url(' . e($heroImg) . ')"' : '' ?>>
    <div class="hero-body">
        <h1>Farm Fresh.<br>Direct to You.</h1>
        <p>Support local farmers and get fresh produce at fair prices.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-success btn-lg" href="/agrilink_new/auth/register.php?role=farmer"><img class="farmer-cta-icon" src="/agrilink_new/assets/img/farmer-icon.svg" alt=""> I am a Farmer</a>
            <a class="btn btn-light btn-lg" href="/agrilink_new/auth/register.php?role=buyer"><i class="bi bi-basket2"></i> I am a Buyer</a>
        </div>
        <p class="mt-3 mb-0 small">Already have an account? <a class="text-white fw-semibold" href="/agrilink_new/auth/login.php">Log in</a></p>
    </div>
</section>
<section class="feature-strip">
    <div><i class="bi bi-people"></i>Support<br>Local Farmers</div>
    <div><i class="bi bi-heart"></i>Fresh &amp;<br>Quality Produce</div>
    <div><i class="bi bi-bag-check"></i>Secure &amp;<br>Easy Ordering</div>
</section>
<div class="section-head"><h2>Featured products</h2><a href="/agrilink_new/auth/login.php" class="small fw-semibold text-decoration-none">Log in to view all</a></div>
<div class="row g-3">
    <?php if (!$featured): ?><div class="col-12"><div class="empty-card">No produce is listed yet. Check back soon.</div></div><?php endif; ?>
    <?php foreach ($featured as $item): ?>
    <div class="col-6 col-lg-3">
        <article class="product-card">
            <?= product_thumb($item['produce_name'], $item['category_name'], '', $item['image_path'] ?? null) ?>
            <h3><?= e($item['produce_name']) ?></h3>
            <div class="product-meta mb-1"><a href="/agrilink_new/buyer/farm.php?id=<?= (int)$item['farmer_id'] ?>"><?= e($item['farm_name']) ?></a></div>
            <div class="product-meta mb-1">Harvested: <?= !empty($item['harvest_date']) ? e(date('M j, Y', strtotime($item['harvest_date']))) : 'Date not provided' ?></div>
            <div class="price mb-2">₱<?= number_format((float)$item['unit_price'], 2) ?><span>/kg</span></div>
            <a class="btn btn-sm btn-success" href="/agrilink_new/auth/login.php">Order now</a>
        </article>
    </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>




