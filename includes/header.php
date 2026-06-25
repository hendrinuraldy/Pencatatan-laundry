<?php
// includes/header.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$user  = currentUser();
$flash = getFlash();
$pageTitle = $pageTitle ?? APP_NAME;

$currentPage = basename($_SERVER['PHP_SELF']);
function isActive(string $page): string
{
    global $currentPage;
    return str_contains($currentPage, $page) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — F&amp;R Laundry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>

<body>

    <!-- ════════ NAVBAR ════════ -->
    <nav class="navbar navbar-expand-lg navbar-fnr">
        <div class="container-fluid px-4">

            <!-- Brand -->
            <a class="navbar-brand d-flex align-items-center gap-2"
                href="<?= APP_URL ?>/pages/<?= isAdmin() ? 'dashboard' : 'pesanan' ?>.php">
                <div class="brand-icon"><i class="bi bi-water"></i></div>
                <span>F&amp;R <span class="text-accent">Laundry</span></span>
            </a>

            <!-- Toggler -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain"
                aria-controls="navMain" aria-expanded="false">
                <i class="bi bi-list fs-4 text-white"></i>
            </button>

            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto ms-3 gap-1">

                    <!-- Dashboard — admin only -->
                    <?php if (isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= isActive('dashboard') ?>"
                                href="<?= APP_URL ?>/pages/dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Pesanan — semua role -->
                    <li class="nav-item">
                        <a class="nav-link <?= isActive('pesanan') ?>"
                            href="<?= APP_URL ?>/pages/pesanan.php">
                            <i class="bi bi-basket"></i> Pesanan
                        </a>
                    </li>

                    <!-- Transaksi — semua role -->
                    <li class="nav-item">
                        <a class="nav-link <?= isActive('transaksi') ?>"
                            href="<?= APP_URL ?>/pages/transaksi.php">
                            <i class="bi bi-receipt"></i> Transaksi
                        </a>
                    </li>

                    <!-- Pelanggan — semua role -->
                    <li class="nav-item">
                        <a class="nav-link <?= isActive('pelanggan') ?>"
                            href="<?= APP_URL ?>/pages/pelanggan.php">
                            <i class="bi bi-people"></i> Pelanggan
                        </a>
                    </li>

                    <!-- Laporan — admin only -->
                    <?php if (isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= isActive('laporan') ?>"
                                href="<?= APP_URL ?>/pages/laporan.php">
                                <i class="bi bi-bar-chart-line"></i> Laporan
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Layanan — admin only -->
                    <?php if (isAdmin()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle <?= isActive('layanan') ?>"
                                href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-grid"></i> Layanan
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="<?= APP_URL ?>/pages/layanan.php">
                                        <i class="bi bi-list-check me-2 text-blue-500"></i>Daftar Layanan
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= APP_URL ?>/pages/layanan_tambah.php">
                                        <i class="bi bi-plus-circle me-2 text-blue-500"></i>Tambah Layanan
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>

                </ul>

                <!-- Right side -->
                <ul class="navbar-nav align-items-center gap-2">
                    <!-- Role badge -->
                    <li class="nav-item d-none d-lg-flex">
                        <span class="badge-role <?= isAdmin() ? 'role-admin' : 'role-karyawan' ?>">
                            <?= ucfirst($user['role'] ?? 'karyawan') ?>
                        </span>
                    </li>

                    <!-- User dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 py-1" href="#"
                            data-bs-toggle="dropdown">
                            <div class="avatar-sm"><?= strtoupper(substr($user['nama'] ?? 'U', 0, 1)) ?></div>
                            <span class="d-none d-lg-inline text-white fw-500 small">
                                <?= htmlspecialchars($user['nama'] ?? '') ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li>
                                <div class="px-3 py-2">
                                    <div class="fw-600 small text-slate-800"><?= htmlspecialchars($user['nama'] ?? '') ?></div>
                                    <div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                                </div>
                            </li>
                            <li>
                                <hr class="dropdown-divider my-1">
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= APP_URL ?>/pages/profil.php">
                                    <i class="bi bi-person-circle me-2"></i>Profil Saya
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= APP_URL ?>/pages/pengaturan.php">
                                    <i class="bi bi-gear me-2"></i>Pengaturan
                                </a>
                            </li>
                            <?php if (isAdmin()): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= APP_URL ?>/pages/admin/kelola_akun.php">
                                        <i class="bi bi-people-fill me-2"></i>Kelola Akun
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li>
                                <hr class="dropdown-divider my-1">
                            </li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- ════════ MAIN WRAPPER ════════ -->
    <div class="main-wrapper">
        <div class="container-fluid px-4 py-4">

            <!-- Flash messages -->
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible alert-animated d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : ($flash['type'] === 'error' ? 'x-circle-fill' : 'info-circle-fill') ?>"></i>
                    <span><?= $flash['message'] ?></span>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>