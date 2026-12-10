<?php
require_once __DIR__ . '/../includes/functions.php';

$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$isCurrent = static function (array $pages) use ($currentPage): bool {
    return in_array($currentPage, $pages, true);
};
$navAttr = static function (array $pages) use ($isCurrent): string {
    return $isCurrent($pages) ? ' class="nav-link active" aria-current="page"' : ' class="nav-link"';
};
$namaUser = (string) ($_SESSION['nama'] ?? 'User');
$inisialUser = strtoupper(substr($namaUser, 0, 1));
$roleUser = (string) ($_SESSION['role'] ?? '');
$isLanding = ($currentPage === 'index.php' && !isLoggedIn());
?>
<!DOCTYPE html>
<html lang="id" data-type="software" data-radius="soft" data-buttons="pill" data-motion>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="theme-color" content="#f7f5f0">
    <meta name="description" content="JalurPangan menghubungkan donatur surplus makanan, panti penerima, dan relawan pengantar dalam antrean adil dan rute terpendek.">
    <title>JalurPangan: Distribusi Surplus Makanan untuk Panti dan Relawan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23186a3b'%3E%3Crect x='2' y='2.5' width='20' height='5.5' rx='2.75'/%3E%3Crect x='2' y='9.25' width='14' height='5.5' rx='2.75'/%3E%3Crect x='2' y='16' width='8' height='5.5' rx='2.75'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..600;1,9..144,400..500&family=Urbanist:wght@400..600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#konten-utama">Langsung ke konten</a>

<header class="navbar navbar-expand-lg navbar-jalur">
    <div class="jp-wrap d-flex flex-wrap align-items-center justify-content-between">
        <a class="navbar-brand" href="<?= base_url('index.php') ?>">
            <span class="brand-mark-svg" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <rect x="2" y="2.5" width="20" height="5.5" rx="2.75"/>
                    <rect x="2" y="9.25" width="14" height="5.5" rx="2.75"/>
                    <rect x="2" y="16" width="8" height="5.5" rx="2.75"/>
                </svg>
            </span>
            <span>JalurPangan</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                aria-controls="navUtama" aria-expanded="false" aria-label="Buka navigasi">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                <path d="M2.5 5.5h13M2.5 12.5h13"/>
            </svg>
        </button>

        <nav class="collapse navbar-collapse" id="navUtama" aria-label="Navigasi utama">
            <ul class="navbar-nav me-auto gap-lg-1">
                <li class="nav-item">
                    <a<?= $navAttr(['index.php']) ?> href="<?= base_url('index.php') ?>">Beranda</a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isDonatur()): ?>
                        <li class="nav-item">
                            <a<?= $navAttr(['dashboard_donatur.php']) ?> href="<?= base_url('pages/dashboard_donatur.php') ?>">Dashboard Donatur</a>
                        </li>
                        <li class="nav-item">
                            <a<?= $navAttr(['linked_list.php']) ?> href="<?= base_url('pages/linked_list.php') ?>">Daftar Paket</a>
                        </li>
                        <li class="nav-item">
                            <a<?= $navAttr(['stack.php']) ?> href="<?= base_url('pages/stack.php') ?>">Riwayat Aktivitas</a>
                        </li>
                    <?php elseif (isPenerima()): ?>
                        <li class="nav-item">
                            <a<?= $navAttr(['dashboard_panti.php']) ?> href="<?= base_url('pages/dashboard_panti.php') ?>">Dashboard Panti</a>
                        </li>
                    <?php elseif (isRelawan()): ?>
                        <li class="nav-item">
                            <a<?= $navAttr(['dashboard_relawan.php']) ?> href="<?= base_url('pages/dashboard_relawan.php') ?>">Dashboard Relawan</a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('index.php') ?>#peran">Peran</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('index.php') ?>#alur">Cara Kerja</a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <span class="user-chip">
                            <span class="avatar" aria-hidden="true"><?= htmlspecialchars($inisialUser) ?></span>
                            <span>
                                <?= htmlspecialchars($namaUser) ?>
                                <span class="user-role"><?= htmlspecialchars(ucfirst($roleUser)) ?></span>
                            </span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('auth/logout.php') ?>">Keluar</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a<?= $navAttr(['login.php']) ?> href="<?= base_url('auth/login.php') ?>">Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-success btn-sm" href="<?= base_url('auth/register.php') ?>">Buat Akun</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="konten-utama" class="page-shell<?= $isLanding ? ' page-shell--landing' : '' ?>">
<?php if (!$isLanding): ?>
<div class="jp-wrap">
<?php endif; ?>
