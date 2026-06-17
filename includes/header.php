<?php require_once __DIR__ . '/../config/config.php'; require_once __DIR__ . '/functions.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <nav class="nav container">
        <a class="brand" href="<?= BASE_URL ?>/index.php"><span class="brand-mark">IMS</span><span>Inventory Management</span></a>
        <button class="nav-toggle" type="button" aria-label="Toggle navigation">☰</button>
        <div class="nav-links">
            <a href="<?= BASE_URL ?>/index.php">Catalog</a>
            <a href="<?= BASE_URL ?>/public/about.php">About</a>
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/products.php">Products</a>
                <a class="btn btn-small" href="<?= BASE_URL ?>/admin/logout.php">Logout</a>
            <?php else: ?>
                <a class="btn btn-small" href="<?= BASE_URL ?>/admin/login.php">Admin Login</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main>
<?php if ($flash = getFlash()): ?>
    <div class="container"><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div></div>
<?php endif; ?>
