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
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diagnosa JalurPangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-4">
    <h3 class="mb-1">🩺 Diagnosa JalurPangan</h3>
    <p class="text-muted">Halaman ini memeriksa PHP, file proyek, dan koneksi PostgreSQL (Neon).</p>

    <div class="alert <?= $allOk && $dbOk ? 'alert-success' : 'alert-danger' ?>">
        <?= $allOk && $dbOk ? 'Semua pemeriksaan utama lolos. Aplikasi siap dipakai.' : 'Ada pemeriksaan yang gagal — lihat tabel di bawah.' ?>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-success text-white">Pemeriksaan Sistem</div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0 align-middle">
                <thead>
                    <tr><th style="width:40%">Pemeriksaan</th><th>Hasil</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($checks as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['label']) ?></td>
                            <td>
                                <span class="badge <?= $c['ok'] ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $c['ok'] ? 'OK' : 'GAGAL' ?>
                                </span>
                                <?= htmlspecialchars((string) $c['detail']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($dbOk): ?>
        <div class="card mb-4">
            <div class="card-header bg-info text-white">Isi Database</div>
            <div class="card-body">
                <p class="mb-2">
                    <?php foreach ($tableCounts as $table => $count): ?>
                        <span class="badge bg-secondary me-1"><?= htmlspecialchars($table) ?>: <?= htmlspecialchars((string) $count) ?></span>
                    <?php endforeach; ?>
                </p>
                <?php if ($users !== []): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Nama</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= (int) $u['id'] ?></td>
                                    <td><?= htmlspecialchars((string) $u['username']) ?></td>
                                    <td><?= htmlspecialchars((string) $u['role']) ?></td>
                                    <td><?= htmlspecialchars((string) $u['nama']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                <p class="text-muted small mb-0 mt-2">
                    Password tidak ditampilkan. Akun demo memakai password <code>123456</code>.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-dark text-white">Info Aplikasi</div>
        <div class="card-body">
            <p class="mb-1"><strong>base_url():</strong> <code><?= htmlspecialchars(base_url()) ?></code></p>
            <p class="mb-1"><strong>Folder proyek:</strong> <code><?= htmlspecialchars(dirname(__DIR__)) ?></code></p>
            <p class="mb-0"><strong>DocumentRoot:</strong> <code><?= htmlspecialchars((string) ($_SERVER['DOCUMENT_ROOT'] ?? '-')) ?></code></p>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <a href="<?= base_url('index.php') ?>" class="btn btn-success">Buka Beranda</a>
        <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline-success">Buka Login</a>
    </div>
</main>
</body>
</html>
