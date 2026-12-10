<?php
require_once __DIR__ . '/../includes/functions.php';

$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$navActive = static function (array $pages) use ($currentPage): string {
    return in_array($currentPage, $pages, true) ? ' active' : '';
};
$namaUser = (string) ($_SESSION['nama'] ?? 'User');
$inisialUser = strtoupper(substr($namaUser, 0, 1));
$roleUser = (string) ($_SESSION['role'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="JalurPangan adalah sistem distribusi surplus makanan berbasis web dari donatur kepada panti asuhan dan komunitas untuk mendukung SDG 2: Tanpa Kelaparan.">
    <title>JalurPangan — Sistem Distribusi Surplus Makanan untuk SDG 2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-jalur sticky-top shadow-sm">
    <div class="container-xl">
        <a class="navbar-brand" href="<?= base_url('index.php') ?>">
            <span class="brand-mark">🍛</span>
            <span class="brand-copy">
                JalurPangan
                <small>Distribusi Surplus Makanan</small>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link<?= $navActive(['index.php']) ?>" href="<?= base_url('index.php') ?>">Beranda</a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isDonatur()): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $navActive(['dashboard_donatur.php']) ?>" href="<?= base_url('pages/dashboard_donatur.php') ?>">Dashboard Donatur</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $navActive(['linked_list.php']) ?>" href="<?= base_url('pages/linked_list.php') ?>">Daftar Paket</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $navActive(['stack.php']) ?>" href="<?= base_url('pages/stack.php') ?>">Riwayat Aktivitas</a>
                        </li>
                    <?php elseif (isPenerima()): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $navActive(['dashboard_panti.php']) ?>" href="<?= base_url('pages/dashboard_panti.php') ?>">Dashboard Panti</a>
                        </li>
                    <?php elseif (isRelawan()): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $navActive(['dashboard_relawan.php']) ?>" href="<?= base_url('pages/dashboard_relawan.php') ?>">Dashboard Relawan</a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <span class="user-chip">
                            <span class="avatar"><?= htmlspecialchars($inisialUser) ?></span>
                            <span>
                                <?= htmlspecialchars($namaUser) ?>
                                <span class="d-block" style="font-size:.66rem;opacity:.7;"><?= htmlspecialchars(ucfirst($roleUser)) ?></span>
                            </span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('auth/logout.php') ?>">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $navActive(['login.php']) ?>" href="<?= base_url('auth/login.php') ?>">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $navActive(['register.php']) ?>" href="<?= base_url('auth/register.php') ?>">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container-xl py-4">
