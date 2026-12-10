<?php
declare(strict_types=1);

/**
 * Halaman diagnosa: buka /debug.php
 * Berguna untuk memastikan PHP, pdo_pgsql, dan koneksi Neon PostgreSQL sudah siap.
 */

require_once __DIR__ . '/includes/functions.php';

$checks = [];

$checks[] = [
    'label' => 'Versi PHP (minimal 8.0)',
    'ok' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'detail' => PHP_VERSION,
];

$checks[] = [
    'label' => 'Ekstensi PDO PostgreSQL (pdo_pgsql)',
    'ok' => extension_loaded('pdo_pgsql'),
    'detail' => extension_loaded('pdo_pgsql') ? 'aktif' : 'tidak aktif — aktifkan extension=pdo_pgsql di php.ini',
];

$checks[] = [
    'label' => 'Ekstensi mbstring',
    'ok' => extension_loaded('mbstring'),
    'detail' => extension_loaded('mbstring') ? 'aktif' : 'tidak aktif (opsional)',
];

$requiredFiles = [
    'index.php',
    'config/database.php',
    'includes/functions.php',
    'includes/header.php',
    'includes/footer.php',
    'structures/LinkedList.php',
    'structures/Stack.php',
    'structures/Queue.php',
    'structures/Tree.php',
    'structures/Graph.php',
    'auth/login.php',
    'auth/register.php',
    'pages/dashboard_donatur.php',
    'pages/dashboard_panti.php',
    'pages/dashboard_relawan.php',
    'pages/uji_performa.php',
    'database.sql',
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (!is_file(__DIR__ . '/' . $file)) {
        $missingFiles[] = $file;
    }
}

$checks[] = [
    'label' => 'Kelengkapan file proyek',
    'ok' => $missingFiles === [],
    'detail' => $missingFiles === [] ? 'semua file ada' : 'hilang: ' . implode(', ', $missingFiles),
];

$dbStatus = 'belum dicek';
$dbOk = false;
$tableCounts = [];
$users = [];

try {
    $db = getDb();
    $db->select('users', 'id', [], [], 1);
    $dbOk = true;
    $dbStatus = 'terhubung ke ' . $db->url();

    foreach (['users', 'kategori', 'paket', 'klaim', 'lokasi', 'sessions'] as $table) {
        try {
            $tableCounts[$table] = count($db->select($table, 'id'));
        } catch (Throwable $e) {
            $tableCounts[$table] = 'tabel tidak ada / belum di-seed';
        }
    }

    $showUsers = !isVercelEnv() || (getenv('APP_DEBUG') ?: ($_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? '')) === '1';
    if ($showUsers) {
        $users = $db->select('users', 'id,username,role,nama', [], ['id.asc']);
    }
} catch (Throwable $e) {
    $dbOk = false;
    $dbStatus = $e->getMessage()
        . ' — pastikan DATABASE_URL benar dan database.sql sudah dijalankan di Neon SQL Editor.';
}

$checks[] = [
    'label' => 'Koneksi PostgreSQL (Neon)',
    'ok' => $dbOk,
    'detail' => $dbStatus,
];

$allOk = true;
foreach ($checks as $c) {
    if (!$c['ok']) {
        $allOk = false;
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-type="software" data-radius="soft" data-buttons="pill">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f3f7fb">
    <title>Diagnosa JalurPangan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23176348'%3E%3Crect x='2' y='2.5' width='20' height='5.5' rx='2.75'/%3E%3Crect x='2' y='9.25' width='14' height='5.5' rx='2.75'/%3E%3Crect x='2' y='16' width='8' height='5.5' rx='2.75'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..600;1,9..144,400..500&family=Urbanist:wght@400..600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>?v=<?= (int) @filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<main class="page-shell">
<div class="jp-wrap">
    <div class="page-heading">
        <div>
            <h1>
                <span class="page-heading-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                    </svg>
                </span>
                Diagnosa JalurPangan
            </h1>
            <p>Halaman ini memeriksa PHP, file proyek, dan koneksi PostgreSQL (Neon).</p>
        </div>
        <span class="role-pill"><?= $allOk && $dbOk ? 'Sistem Siap' : 'Perlu Periksa' ?></span>
    </div>

    <div class="alert <?= $allOk && $dbOk ? 'alert-success' : 'alert-danger' ?> mb-4" role="alert">
        <?= $allOk && $dbOk ? 'Semua pemeriksaan utama lolos. Aplikasi siap dipakai.' : 'Ada pemeriksaan yang gagal — lihat tabel di bawah.' ?>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h5>Pemeriksaan Sistem</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th style="width:38%">Pemeriksaan</th><th>Hasil</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($checks as $c): ?>
                            <tr>
                                <td class="fw-medium"><?= htmlspecialchars($c['label']) ?></td>
                                <td>
                                    <span class="badge <?= $c['ok'] ? 'bg-success' : 'bg-danger' ?> me-2">
                                        <?= $c['ok'] ? 'OK' : 'GAGAL' ?>
                                    </span>
                                    <span class="mono" style="font-size:13.5px;"><?= htmlspecialchars((string) $c['detail']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($dbOk): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5>Isi Database</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ($tableCounts as $table => $count): ?>
                        <span class="badge bg-light mono"><?= htmlspecialchars($table) ?>: <?= htmlspecialchars((string) $count) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php if ($users !== []): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Nama</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="mono text-muted-soft">#<?= (int) $u['id'] ?></td>
                                    <td class="mono"><?= htmlspecialchars((string) $u['username']) ?></td>
                                    <td><span class="badge bg-light"><?= htmlspecialchars((string) $u['role']) ?></span></td>
                                    <td><?= htmlspecialchars((string) $u['nama']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                <p class="t-label mb-0 mt-3">
                    Password tidak ditampilkan. Akun demo memakai password <code class="mono">123456</code>.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h5>Info Aplikasi</h5>
        </div>
        <div class="card-body">
            <p class="mb-2"><strong>base_url():</strong> <code class="mono"><?= htmlspecialchars(base_url()) ?></code></p>
            <p class="mb-2"><strong>Folder proyek:</strong> <code class="mono"><?= htmlspecialchars(__DIR__) ?></code></p>
            <p class="mb-0"><strong>DocumentRoot:</strong> <code class="mono"><?= htmlspecialchars((string) ($_SERVER['DOCUMENT_ROOT'] ?? '-')) ?></code></p>
        </div>
    </div>

    <div class="mt-4 d-flex flex-wrap gap-2">
        <a href="<?= base_url('index.php') ?>" class="btn btn-success">Buka Beranda</a>
        <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline-secondary">Buka Login</a>
    </div>
</div>
</main>
<script src="<?= base_url('assets/js/winter.js') ?>?v=<?= (int) @filemtime(__DIR__ . '/assets/js/winter.js') ?>" defer></script>
</body>
</html>
