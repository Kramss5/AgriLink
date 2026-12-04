<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('farmer');
require_once __DIR__ . '/../config/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'listing_id', FILTER_VALIDATE_INT);
if (!$id) {
    set_message('danger', 'That produce was not found.');
    redirect('/agrilink_new/farmer/listings.php');
}
$stmt = $pdo->prepare('SELECT * FROM produce_listings WHERE listing_id=? AND farmer_id=?');
$stmt->execute([$id, $_SESSION['actor_id']]);
$listing = $stmt->fetch();
if (!$listing) {
    http_response_code(404);
    exit('Listing not found.');
}
if ($listing['listing_status'] === 'Removed') {
    set_message('warning', 'This listing was removed and cannot be edited. Add a new listing if you want to sell it again.');
    redirect('/agrilink_new/farmer/listings.php');
}

$categories = $pdo->query('SELECT category_id,category_name FROM categories ORDER BY category_name')->fetchAll();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['produce_name'] ?? ''));
    $category = (string)($_POST['category_id'] ?? '');
    $priceNum = valid_decimal($_POST['unit_price'] ?? null, 0);
    $qtyNum = valid_decimal($_POST['available_qty'] ?? null, 0);
    $harvestDate = trim((string)($_POST['harvest_date'] ?? ''));
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $harvestDate);
    $dateErrors = DateTimeImmutable::getLastErrors();

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Type the name of your produce (up to 100 letters).';
    if (!ctype_digit($category) || !in_array((int)$category, array_column($categories, 'category_id'), true)) $errors[] = 'Choose the type of produce.';
    if ($priceNum === null) $errors[] = 'Type the price for 1 kilogram (0 or more).';
    if ($qtyNum === null) $errors[] = 'Type how many kilograms you have (0 or more).';
    if (!$date || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $date->format('Y-m-d') !== $harvestDate || $harvestDate > date('Y-m-d')) {
        $errors[] = 'Enter a valid harvest date no later than today.';
    }
    if (!$listing['image_path'] && (int)($_FILES['product_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Choose a photo for this produce.';
    }

    if (!$errors) {
        try {
            $newImagePath = save_product_upload($_FILES['product_photo'] ?? []);
            $imagePath = $newImagePath ?? $listing['image_path'];
            $status = $qtyNum > 0 ? 'Available' : 'Sold Out';
            $update = $pdo->prepare('UPDATE produce_listings SET category_id=?,produce_name=?,unit_price=?,available_qty=?,listing_status=?,image_path=?,harvest_date=? WHERE listing_id=? AND farmer_id=?');
            $update->execute([(int)$category, $name, $priceNum, $qtyNum, $status, $imagePath, $harvestDate, $id, $_SESSION['actor_id']]);
            set_message('success', 'Saved! Your photo and harvest details are updated.');
            redirect('/agrilink_new/farmer/listings.php');
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
    $listing = array_merge($listing, [
        'produce_name' => $name,
        'category_id' => $category,
        'unit_price' => $_POST['unit_price'] ?? '',
        'available_qty' => $_POST['available_qty'] ?? '',
        'harvest_date' => $harvestDate,
    ]);
}

$layout = 'sidebar';
$pageTitle = 'Change Produce';
$currentImage = product_image($listing['produce_name'], $listing['image_path'] ?? null);
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Update produce details</h1><p>Change its price, stock, photo, or harvest date.</p></div></div>
<div class="row"><div class="col-xl-8"><div class="form-card">
<?php if ($errors): ?><div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="listing_id" value="<?= (int)$id ?>">
<div class="mb-4"><label class="form-label" for="produce_name">Name of produce</label><input class="form-control form-control-lg" id="produce_name" name="produce_name" maxlength="100" required value="<?= e($listing['produce_name']) ?>"></div>
<div class="mb-4"><label class="form-label" for="category_id">Type</label><select class="form-select form-select-lg" id="category_id" name="category_id" required><?php foreach ($categories as $cat): ?><option value="<?= (int)$cat['category_id'] ?>" <?= (int)$cat['category_id'] === (int)$listing['category_id'] ? 'selected' : '' ?>><?= e($cat['category_name']) ?></option><?php endforeach; ?></select></div>
<div class="mb-4"><label class="form-label" for="unit_price">Price for 1 kilogram (₱)</label><input class="form-control form-control-lg" type="number" step="0.01" min="0" inputmode="decimal" id="unit_price" name="unit_price" required value="<?= e((string)$listing['unit_price']) ?>"></div>
<div class="mb-4"><label class="form-label" for="available_qty">Kilograms you have now</label><input class="form-control form-control-lg" type="number" step="0.01" min="0" inputmode="decimal" id="available_qty" name="available_qty" required value="<?= e((string)$listing['available_qty']) ?>"><div class="form-hint">Type 0 if you ran out. It will show as Sold Out.</div></div>
<div class="mb-4"><label class="form-label" for="harvest_date">When was it harvested?</label><input class="form-control form-control-lg" type="date" id="harvest_date" name="harvest_date" max="<?= e(date('Y-m-d')) ?>" required value="<?= e((string)($listing['harvest_date'] ?? '')) ?>"></div>
<?php if ($currentImage): ?><div class="mb-3"><span class="form-label d-block">Current photo</span><img src="<?= e($currentImage) ?>" alt="<?= e($listing['produce_name']) ?>" style="width:180px;height:130px;object-fit:cover;border-radius:.75rem"></div><?php endif; ?>
<div class="mb-4"><label class="form-label" for="product_photo"><?= $currentImage ? 'Replace product photo (optional)' : 'Add a product photo' ?></label><input class="form-control form-control-lg" type="file" id="product_photo" name="product_photo" accept="image/jpeg,image/png,image/webp" <?= $currentImage ? '' : 'required' ?>><div class="form-hint">JPG, PNG, or WebP; maximum 2 MB. Leave empty to keep the current photo.</div></div>
<div class="d-grid gap-2 d-sm-flex"><button class="btn btn-success btn-lg px-5" type="submit"><i class="bi bi-check-lg"></i> Save changes</button><a class="btn btn-outline-secondary btn-lg" href="/agrilink_new/farmer/listings.php">Cancel</a></div>
</form></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
