<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function set_message(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_message(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('The form expired. Go back, refresh the page, and try again.');
    }
}

function current_role(): ?string
{
    return $_SESSION['actor_role'] ?? null;
}

function require_role(string $role): void
{
    if (current_role() !== $role) {
        set_message('warning', 'Please sign in with the correct account to continue.');
        redirect('/agrilink_new/auth/login.php');
    }
}

function dashboard_for(?string $role): string
{
    return $role === 'farmer' ? '/agrilink_new/farmer/dashboard.php' : '/agrilink_new/buyer/dashboard.php';
}

function valid_decimal(mixed $value, float $minimum = 0.01): ?float
{
    if (!is_string($value) && !is_numeric($value)) {
        return null;
    }
    $number = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($number === false || !is_finite((float)$number) || (float)$number < $minimum) {
        return null;
    }
    return round((float)$number, 2);
}

/* ---------- UI helpers (images, icons, labels) ---------- */

/** Returns the URL of /assets/img/<relative> only if the file exists, otherwise null. */
function asset_url(string $relative): ?string
{
    $file = dirname(__DIR__) . '/assets/img/' . $relative;
    return is_file($file) ? '/agrilink_new/assets/img/' . $relative : null;
}

/** "Fresh Tomatoes" -> "fresh-tomatoes" (the file name used for product photos). */
function slugify(string $text): string
{
    return trim(strtolower((string)preg_replace('/[^A-Za-z0-9]+/', '-', $text)), '-');
}

function product_image(string $name, ?string $imagePath = null): ?string
{
    if ($imagePath && str_starts_with($imagePath, 'products/')) {
        $storedName = basename($imagePath);
        if ($storedName !== '' && $storedName === substr($imagePath, strlen('products/'))) {
            $storedUrl = asset_url('products/' . $storedName);
            if ($storedUrl) {
                return $storedUrl;
            }
        }
    }

    $slug = slugify($name);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $url = asset_url("products/{$slug}.{$ext}");
        if ($url) {
            return $url;
        }
    }
    return null;
}

/** Save a validated listing photo and return its project-relative path. */
function save_product_upload(array $file): ?string
{
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The photo could not be uploaded. Please choose it again.');
    }
    if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Choose a photo smaller than 5 MB.');
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    $imageInfo = $tmp !== '' ? @getimagesize($tmp) : false;
    $mime = $imageInfo['mime'] ?? '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$imageInfo || !isset($extensions[$mime])) {
        throw new RuntimeException('Use a JPG, PNG, or WebP image.');
    }

    $directory = dirname(__DIR__) . '/assets/img/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The product photo folder could not be created.');
    }
    $filename = 'listing-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $directory . '/' . $filename)) {
        throw new RuntimeException('The photo could not be saved. Check the website folder permissions.');
    }
    return 'products/' . $filename;
}

function category_icon(string $category): string
{
    return ['Vegetables' => '🥬', 'Fruits' => '🍎', 'Root Crops' => '🥔', 'Herbs' => '🌿', 'Grains' => '🌾'][$category] ?? '🌱';
}

/** Product photo box. Shows the photo if it exists, otherwise a category emoji. */
function product_thumb(string $name, string $category, string $extra = '', ?string $imagePath = null): string
{
    $img = product_image($name, $imagePath);
    $inner = $img
        ? '<img src="' . e($img) . '" alt="' . e($name) . '" loading="lazy">'
        : '<span class="thumb-fallback" aria-hidden="true">' . category_icon($category) . '</span>';
    return '<div class="thumb ' . e($extra) . '">' . $inner . '</div>';
}

function brand_html(bool $light = false): string
{
    $logo = asset_url('logo.png');
    if ($logo) {
        return '<a class="brand-logo-link" href="/agrilink_new/" aria-label="AgriLink home"><img class="brand-logo" src="' . e($logo) . '" alt="AgriLink"></a>';
    }
    $mark = '<svg class="brand-mark" viewBox="0 0 48 48" aria-hidden="true"><path d="M6 42C4 20 18 6 44 4c1 26-12 40-32 38" fill="currentColor"/><path d="M10 40C20 28 28 21 38 12" stroke="#fff" stroke-width="2.5" fill="none" stroke-linecap="round"/></svg>';
    return '<a class="brand' . ($light ? ' brand-light' : '') . '" href="/agrilink_new/">' . $mark . '<span>AgriLink</span></a>';
}

function status_pill(string $status): string
{
    return '<span class="status-pill status-' . e(str_replace(' ', '-', strtolower($status))) . '">' . e($status) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '?', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

function first_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return $parts[0] ?? $name;
}

function plural(int $n, string $one, string $many): string
{
    return $n === 1 ? $one : $many;
}

/** Menu items: [link, label, icon, key]. */
function nav_items(?string $role): array
{
    if ($role === 'farmer') {
        return [
            ['/agrilink_new/farmer/dashboard.php', 'Home', 'bi-house-door-fill', 'home'],
            ['/agrilink_new/farmer/listings.php', 'My Produce', 'bi-basket3-fill', 'produce'],
            ['/agrilink_new/farmer/add_listing.php', 'Add Produce', 'bi-plus-circle-fill', 'add'],
            ['/agrilink_new/farmer/orders.php', 'Orders', 'bi-receipt', 'orders'],
        ];
    }
    if ($role === 'buyer') {
        return [
            ['/agrilink_new/buyer/dashboard.php', 'Home', 'bi-house-door-fill', 'home'],
            ['/agrilink_new/buyer/catalog.php', 'Marketplace', 'bi-shop', 'market'],
            ['/agrilink_new/buyer/my_orders.php', 'My Orders', 'bi-receipt', 'orders'],
        ];
    }
    return [];
}
