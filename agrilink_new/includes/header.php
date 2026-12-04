<?php
require_once __DIR__ . '/functions.php';
$flash = take_message();
$role = current_role();
$layout = $layout ?? 'top';          // 'top' | 'sidebar' | 'auth'
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$aliases = [
    '/agrilink_new/farmer/edit_listing.php' => '/agrilink_new/farmer/listings.php',
    '/agrilink_new/farmer/delete_listing.php' => '/agrilink_new/farmer/listings.php',
    '/agrilink_new/buyer/place_order.php' => '/agrilink_new/buyer/catalog.php',
    '/agrilink_new/buyer/farm.php' => '/agrilink_new/buyer/catalog.php',
];
$activePath = $aliases[$script] ?? $script;
$navItems = nav_items($role);
$userName = (string)($_SESSION['actor_name'] ?? '');
$pendingCount = 0;
$unreadCount = 0;
if ($role === 'farmer') {
    require_once __DIR__ . '/../config/db.php';
    $pc = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE farmer_id=? AND order_status='Pending'");
    $pc->execute([(int)$_SESSION['actor_id']]);
    $pendingCount = (int)$pc->fetchColumn();
}
if (in_array($role, ['farmer', 'buyer', 'admin'], true)) {
    require_once __DIR__ . '/../config/db.php';
    $nc = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE recipient_role=? AND recipient_id=? AND is_read=0');
    $nc->execute([$role, (int)$_SESSION['actor_id']]);
    $unreadCount = (int)$nc->fetchColumn();
}
$flashHtml = '';
if ($flash) {
    $flashHtml = '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show" role="alert">' . e($flash['message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
$favicon = asset_url('favicon.png') ?? asset_url('logo.png');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'AgriLink') ?> | AgriLink</title>
    <?php if ($favicon): ?><link rel="icon" type="image/png" href="<?= e($favicon) ?>"><?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/agrilink_new/assets/css/style.css" rel="stylesheet">
</head>
<body class="layout-<?= e($layout) ?>">
<?php if ($layout === 'sidebar'): ?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand"><?= brand_html(true) ?></div>
        <nav class="side-nav" aria-label="Main menu">
            <?php foreach ($navItems as [$href, $label, $icon, $key]): ?>
                <a class="side-link <?= $activePath === $href ? 'active' : '' ?>" href="<?= e($href) ?>">
                    <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
                    <?php if ($role === 'farmer' && $key === 'orders' && $pendingCount > 0): ?><b class="nav-badge" title="New orders"><?= $pendingCount ?></b><?php endif; ?>
                    <?php if ($key === 'notifications' && $unreadCount > 0): ?><b class="nav-badge" title="Unread notifications"><?= $unreadCount ?></b><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="/agrilink_new/auth/logout.php" class="side-logout">
            <?= csrf_field() ?>
            <button type="submit" class="side-link"><i class="bi bi-box-arrow-left"></i><span>Log out</span></button>
        </form>
    </aside>
    <div class="app-main">
        <header class="app-top">
            <div class="app-top-brand"><?= brand_html() ?></div>
            <span class="user-chip"><span class="avatar"><?= e(initials($userName)) ?></span><span class="d-none d-sm-inline"><?= e($userName) ?></span></span>
        </header>
        <main class="app-content">
            <?= $flashHtml ?>
<?php elseif ($layout === 'auth'): ?>
<main class="auth-shell">
    <div class="auth-wrap<?= !empty($authWide) ? ' wide' : '' ?>">
        <?= $flashHtml ?>
<?php else: ?>
<nav class="navbar navbar-expand-lg topbar">
    <div class="container">
        <?= brand_html() ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav mx-lg-auto gap-lg-2">
                <?php if (!$role): ?>
                    <a class="nav-link <?= $script === '/agrilink_new/index.php' || $script === '/agrilink_new/' ? 'active' : '' ?>" href="/agrilink_new/">Home</a>
                <?php endif; ?>
                <?php foreach ($navItems as [$href, $label, $icon, $key]): ?>
                    <a class="nav-link <?= $activePath === $href ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?><?php if ($key === 'notifications' && $unreadCount > 0): ?> <span class="badge rounded-pill text-bg-danger"><?= $unreadCount ?></span><?php endif; ?></a>
                <?php endforeach; ?>
            </div>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <?php if ($role): ?>
                    <span class="user-chip"><span class="avatar"><?= e(initials($userName)) ?></span><span><?= e($userName) ?></span></span>
                    <form method="post" action="/agrilink_new/auth/logout.php" class="d-inline"><?= csrf_field() ?><button class="btn btn-outline-success" type="submit">Log out</button></form>
                <?php else: ?>
                    <a class="btn btn-outline-success" href="/agrilink_new/auth/register.php">Register</a>
                    <a class="btn btn-success" href="/agrilink_new/auth/login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4 py-lg-5">
    <?= $flashHtml ?>
<?php endif; ?>

