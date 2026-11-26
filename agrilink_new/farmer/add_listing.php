<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('farmer');
require_once __DIR__ . '/../config/db.php';

$categories = $pdo->query('SELECT category_id,category_name FROM categories ORDER BY category_name')->fetchAll();
$errors = [];
$name = '';
$category = '';
$price = '';
$qty = '';
$harvestDate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['produce_name'] ?? ''));
    $category = (string)($_POST['category_id'] ?? '');
    $price = (string)($_POST['unit_price'] ?? '');
    $qty = (string)($_POST['available_qty'] ?? '');
    $harvestDate = trim((string)($_POST['harvest_date'] ?? ''));
    $priceNum = valid_decimal($price, 0);
    $qtyNum = valid_decimal($qty, 0);

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Type the name of your produce (up to 100 letters).';
    if (!ctype_digit($category) || !in_array((int)$category, array_column($categories, 'category_id'), true)) $errors[] = 'Choose the type of produce.';
    if ($priceNum === null) $errors[] = 'Type the price for 1 kilogram (0 or more).';
    if ($qtyNum === null) $errors[] = 'Type how many kilograms you have (0 or more).';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $harvestDate);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (!$date || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $date->format('Y-m-d') !== $harvestDate || $harvestDate > date('Y-m-d')) {
        $errors[] = 'Enter a valid harvest date no later than today.';
    }
    if ((int)($_FILES['product_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) $errors[] = 'Choose a photo for this produce.';

    if (!$errors) {
        try {
            $imagePath = save_product_upload($_FILES['product_photo']);
            $status = $qtyNum > 0 ? 'Available' : 'Sold Out';
            $stmt = $pdo->prepare('INSERT INTO produce_listings (farmer_id,category_id,produce_name,unit_price,available_qty,listing_status,image_path,harvest_date) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->execute([$_SESSION['actor_id'], (int)$category, $name, $priceNum, $qtyNum, $status, $imagePath, $harvestDate]);
            set_message('success', 'Done! Your produce and harvest details were added.');
            redirect('/agrilink_new/farmer/listings.php');
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

$layout = 'sidebar';
$pageTitle = 'Add Produce';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1>Add produce</h1><p>Add a photo and the date it was harvested so buyers know what they are ordering.</p></div></div>
<div class="row"><div class="col-xl-8"><div class="form-card">
<?php if ($errors): ?><div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="mb-4"><label class="form-label" for="produce_name">1. What are you selling?</label><input class="form-control form-control-lg" id="produce_name" name="produce_name" maxlength="100" required placeholder="Example: Fresh Tomatoes" value="<?= e($name) ?>"></div>
<div class="mb-4"><label class="form-label" for="category_id">2. What type is it?</label><select class="form-select form-select-lg" id="category_id" name="category_id" required><option value="">Choose a type</option><?php foreach ($categories as $cat): ?><option value="<?= (int)$cat['category_id'] ?>" <?= (string)$cat['category_id'] === $category ? 'selected' : '' ?>><?= e($cat['category_name']) ?></option><?php endforeach; ?></select></div>
<div class="mb-4"><label class="form-label" for="unit_price">3. Price for 1 kilogram (₱)</label><input class="form-control form-control-lg" type="number" step="0.01" min="0" inputmode="decimal" id="unit_price" name="unit_price" required placeholder="Example: 65" value="<?= e($price) ?>"></div>
<div class="mb-4"><label class="form-label" for="available_qty">4. How many kilograms do you have?</label><input class="form-control form-control-lg" type="number" step="0.01" min="0" inputmode="decimal" id="available_qty" name="available_qty" required placeholder="Example: 35" value="<?= e($qty) ?>"></div>
<div class="mb-4"><label class="form-label" for="harvest_date">5. When was it harvested?</label><input class="form-control form-control-lg" type="date" id="harvest_date" name="harvest_date" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($harvestDate) ?>"><div class="form-hint">Choose the date the produce was picked or harvested.</div></div>
<div class="mb-4"><label class="form-label" for="product_photo">6. Add a product photo</label><input class="form-control form-control-lg" type="file" id="product_photo" name="product_photo" accept="image/jpeg,image/png,image/webp" required><div class="form-hint">JPG, PNG, or WebP; maximum 5 MB.</div></div>
<div class="d-grid gap-2 d-sm-flex"><button class="btn btn-success btn-lg px-5" type="submit"><i class="bi bi-check-lg"></i> Save produce</button><a class="btn btn-outline-secondary btn-lg" href="/agrilink_new/farmer/listings.php">Cancel</a></div>
</form></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
