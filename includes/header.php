<?php
$page_title = $page_title ?? 'Devina Store — E-Commerce Modern';
$active_page = $active_page ?? '';
$cart_count = hitung_total_item_keranjang();
$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top no-print">
    <div class="container py-1">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.php">
            <span class="navbar-brand-mark"><i class="bi bi-bag-check-fill"></i></span>
            <span>Devina<span class="text-primary">Store</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $active_page === 'index' ? 'active fw-semibold text-primary' : '' ?>" href="index.php">
                        <i class="bi bi-grid me-1"></i>Katalog
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $active_page === 'admin' ? 'active fw-semibold text-primary' : '' ?>" href="admin.php">
                        <i class="bi bi-speedometer2 me-1"></i>Admin Panel
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="keranjang.php" class="btn <?= $active_page === 'keranjang' ? 'btn-brand' : 'btn-outline-primary' ?> position-relative d-inline-flex align-items-center gap-2">
                    <i class="bi bi-cart3"></i>
                    <span>Keranjang</span>
                    <span class="badge rounded-pill <?= $active_page === 'keranjang' ? 'bg-white text-primary' : 'bg-danger' ?>">
                        <?= (int) $cart_count ?>
                    </span>
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="py-4">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm no-print" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
