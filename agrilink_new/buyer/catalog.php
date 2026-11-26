<?php
require_once __DIR__ . '/../includes/functions.php';require_role('buyer');require_once __DIR__ . '/../config/db.php';
$categories=$pdo->query('SELECT category_id,category_name FROM categories ORDER BY category_name')->fetchAll();$categoryId=filter_input(INPUT_GET,'category',FILTER_VALIDATE_INT);
$q=trim((string)($_GET['q']??''));
$sql='SELECT l.*,c.category_name,f.farm_name,f.farm_location FROM produce_listings l JOIN categories c ON c.category_id=l.category_id JOIN farmers f ON f.farmer_id=l.farmer_id WHERE l.listing_status="Available" AND l.available_qty>0';$params=[];
if($categoryId){$sql.=' AND l.category_id=?';$params[]=$categoryId;}
if($q!==''){$sql.=' AND (l.produce_name LIKE ? OR f.farm_name LIKE ? OR f.farm_location LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
$sql.=' ORDER BY l.produce_name';$stmt=$pdo->prepare($sql);$stmt->execute($params);$listings=$stmt->fetchAll();
function catalog_url(?int $cat,string $q):string{$p=[];if($cat)$p['category']=$cat;if($q!=='')$p['q']=$q;return '/agrilink_new/buyer/catalog.php'.($p?'?'.http_build_query($p):'');}
$pageTitle='Marketplace';require __DIR__.'/../includes/header.php';
?>
<h1 class="h2 mb-1">Our marketplace</h1><p class="text-secondary">Discover fresh products from local farmers.</p>
<form method="get" class="search-row"><?php if($categoryId): ?><input type="hidden" name="category" value="<?= (int)$categoryId ?>"><?php endif; ?>
    <div class="input-icon flex-grow-1"><i class="bi bi-search"></i><label class="visually-hidden" for="q">Search products</label><input class="form-control" id="q" name="q" placeholder="Search products or farms" value="<?= e($q) ?>"></div>
    <button class="btn btn-success px-4" type="submit">Search</button></form>
<div class="pills"><a class="pill <?= !$categoryId?'active':'' ?>" href="<?= e(catalog_url(null,$q)) ?>">All</a><?php foreach($categories as $cat): ?><a class="pill <?= $categoryId===(int)$cat['category_id']?'active':'' ?>" href="<?= e(catalog_url((int)$cat['category_id'],$q)) ?>"><?= e($cat['category_name']) ?></a><?php endforeach; ?></div>
<?php if(!$listings): ?><div class="empty-card">No available produce matches. Try another category or search word.</div><?php endif; ?>
<div class="row g-3"><?php foreach($listings as $item): ?><div class="col-6 col-md-4 col-xl-3"><article class="product-card">
    <?= product_thumb($item['produce_name'],$item['category_name'], '', $item['image_path'] ?? null) ?>
    <h2><?= e($item['produce_name']) ?></h2>
    <div class="product-meta"><?= e($item['farm_name']) ?> · <?= e($item['farm_location']) ?></div>
    <div class="product-meta">Harvested: <?= $item['harvest_date'] ? e(date('M j, Y', strtotime($item['harvest_date']))) : 'Date not provided' ?></div>
    <div class="product-foot"><div class="price">₱<?= number_format((float)$item['unit_price'],2) ?><span>/kg</span></div><div class="product-meta mb-2"><?= number_format((float)$item['available_qty'],2) ?> kg available</div></div>
    <a class="btn btn-sm btn-success" href="/agrilink_new/buyer/place_order.php?id=<?= (int)$item['listing_id'] ?>">Order now</a>
</article></div><?php endforeach; ?></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
