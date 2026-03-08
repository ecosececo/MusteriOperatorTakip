<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?? 'Müşteri Takip' ?> - <?= $sayfa_basligi ?? '' ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Özel stiller -->
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= APP_URL ?>/index.php">
            <i class="bi bi-phone me-2"></i><?= APP_NAME ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'index.php') !== false) ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/musteriler') !== false) ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/musteriler/liste.php">
                        <i class="bi bi-people me-1"></i>Müşteriler
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/taahhutler') !== false) ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/taahhutler/liste.php">
                        <i class="bi bi-calendar-check me-1"></i>Taahhütler
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/veresiye') !== false) ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/veresiye/liste.php">
                        <i class="bi bi-credit-card me-1"></i>Veresiye
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= (strpos($_SERVER['PHP_SELF'], '/ikinci_el') !== false || strpos($_SERVER['PHP_SELF'], '/urunler') !== false) ? 'active' : '' ?>"
                       href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-shop me-1"></i>Satış
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= APP_URL ?>/ikinci_el/liste.php">
                            <i class="bi bi-phone me-2"></i>İkinci El Telefonlar
                        </a></li>
                        <li><a class="dropdown-item" href="<?= APP_URL ?>/urunler/liste.php">
                            <i class="bi bi-box-seam me-2"></i>Ürünler / Barkod
                        </a></li>
                    </ul>
                </li>
            </ul>
            <!-- Bildirimler -->
            <ul class="navbar-nav ms-auto align-items-center">
                <?php
                $pdo = db_baglan();
                $bildirim_sayisi = $pdo->query("SELECT COUNT(*) FROM bildirimler WHERE okundu=0")->fetchColumn();
                ?>
                <li class="nav-item me-2">
                    <a class="nav-link position-relative" href="<?= APP_URL ?>/bildirimler.php">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if ($bildirim_sayisi > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $bildirim_sayisi ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= htmlspecialchars($_SESSION['ad_soyad'] ?? 'Kullanıcı') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= APP_URL ?>/profil.php">
                            <i class="bi bi-gear me-2"></i>Profil
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/cikis.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Çıkış
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Ana içerik -->
<div class="container-fluid py-3">
