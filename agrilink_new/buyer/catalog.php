<?php
require_once __DIR__ . '/../includes/functions.php';require_role('buyer');require_once __DIR__ . '/../config/db.php';
$categories=$pdo->query('SELECT category_id,category_name FROM categories ORDER BY category_name')->fetchAll();$categoryId=filter_input(INPUT_GET,'category',FILTER_VALIDATE_INT);$q=trim((string)($_GET['q']??''));$minPrice=trim((string)($_GET['min_price']??''));$maxPrice=trim((string)($_GET['max_price']??''));$location=trim((string)($_GET['location']??''));$filtersError='';$minValue=$minPrice===''?null:valid_decimal($minPrice,0);$maxValue=$maxPrice===''?null:valid_decimal($maxPrice,0);if(($minPrice!==''&&$minValue===null)||($maxPrice!==''&&$maxValue===null)||($minValue!==null&&$maxValue!==null&&$minValue>$maxValue))$filtersError='Enter valid minimum and maximum prices.';
$sql='SELECT l.*,c.category_name,f.farm_name,f.farm_location,f.farmer_id FROM produce_listings l JOIN categories c ON c.category_id=l.category_id JOIN farmers f ON f.farmer_id=l.farmer_id WHERE l.listing_status="Available" AND l.available_qty>0 AND f.account_status="Active"';$params=[];
if($categoryId){$sql.=' AND l.category_id=?';$params[]=$categoryId;}
if($q!==''){$sql.=' AND (l.produce_name LIKE ? OR f.farm_name LIKE ? OR f.farm_location LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
if($minValue!==null&&$filtersError===''){$sql.=' AND l.unit_price>=?';$params[]=$minValue;}if($maxValue!==null&&$filtersError===''){$sql.=' AND l.unit_price<=?';$params[]=$maxValue;}if($location!==''){$sql.=' AND f.farm_location LIKE ?';$params[]='%'.$location.'%';}
$sql.=' ORDER BY l.produce_name';$stmt=$pdo->prepare($sql);$stmt->execute($params);$listings=$stmt->fetchAll();
function catalog_url(?int $cat,string $q,string $min,string $max,string $location):string{$p=[];if($cat)$p['category']=$cat;if($q!=='')$p['q']=$q;if($min!=='')$p['min_price']=$min;if($max!=='')$p['max_price']=$max;if($location!=='')$p['location']=$location;return '/agrilink_new/buyer/catalog.php'.($p?'?'.http_build_query($p):'');}
$layout='sidebar';$pageTitle='Marketplace';require __DIR__.'/../includes/header.php';
?>
<h1 class="h2 mb-1">Our marketplace</h1><p class="text-secondary">Discover fresh products from local farmers.</p>
<form method="get" class="row g-2 align-items-end mb-3"><?php if($categoryId): ?><input type="hidden" name="category" value="<?= (int)$categoryId ?>"><?php endif; ?><div class="col-12 col-md-4"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" placeholder="Produce or farm" value="<?= e($q) ?>"></div><div class="col-6 col-md-2"><label class="form-label" for="min_price">Min ₱/kg</label><input class="form-control" type="number" min="0" step="0.01" id="min_price" name="min_price" value="<?= e($minPrice) ?>"></div><div class="col-6 col-md-2"><label class="form-label" for="max_price">Max ₱/kg</label><input class="form-control" type="number" min="0" step="0.01" id="max_price" name="max_price" value="<?= e($maxPrice) ?>"></div><div class="col-8 col-md-2"><label class="form-label" for="location">Farm location</label><input class="form-control" id="location" name="location" value="<?= e($location) ?>"></div><div class="col-4 col-md-2"><button class="btn btn-success w-100" type="submit">Apply</button></div></form><?php if($filtersError): ?><div class="alert alert-warning"><?= e($filtersError) ?></div><?php endif; ?>
<div class="pills"><a class="pill <?= !$categoryId?'active':'' ?>" href="<?= e(catalog_url(null,$q,$minPrice,$maxPrice,$location)) ?>">All</a><?php foreach($categories as $cat): ?><a class="pill <?= $categoryId===(int)$cat['category_id']?'active':'' ?>" href="<?= e(catalog_url((int)$cat['category_id'],$q,$minPrice,$maxPrice,$location)) ?>"><?= e($cat['category_name']) ?></a><?php endforeach; ?></div>
<?php if(!$listings): ?><div class="empty-card">No available produce matches. Try another category or search word.</div><?php endif; ?>
<div class="row g-3"><?php foreach($listings as $item): ?><div class="col-6 col-md-4 col-xl-3"><article class="product-card">
    <?= product_thumb($item['produce_name'],$item['category_name'],'',$item['image_path']??null) ?>
    <h2><?= e($item['produce_name']) ?></h2>
    <div class="product-meta"><a href="/agrilink_new/buyer/farm.php?id=<?= (int)$item['farmer_id'] ?>"><?= e($item['farm_name']) ?></a> · <?= e($item['farm_location']) ?></div>
    <div class="product-meta">Harvested: <?= !empty($item['harvest_date'])?e(date('M j, Y',strtotime($item['harvest_date']))):'Date not provided' ?></div>
    <div class="product-foot"><div class="price">₱<?= number_format((float)$item['unit_price'],2) ?><span>/kg</span></div><div class="product-meta mb-2"><?= number_format((float)$item['available_qty'],2) ?> kg available</div></div>
    <a class="btn btn-sm btn-success" href="/agrilink_new/buyer/place_order.php?id=<?= (int)$item['listing_id'] ?>">Order now</a>
    <form method="post" action="/agrilink_new/buyer/cart_action.php" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="listing_id" value="<?= (int)$item['listing_id'] ?>"><input type="hidden" name="quantity" value="1"><button class="btn btn-sm btn-outline-success w-100" type="submit"><i class="bi bi-cart-plus"></i> Add to cart</button></form>
</article></div><?php endforeach; ?></div>
<?php require __DIR__.'/../includes/footer.php'; ?>


