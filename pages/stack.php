<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../structures/Stack.php';

requireRole('donatur');

$success = consumeFlash('success') ?? '';
$error = consumeFlash('error') ?? '';

/* ============================================================
 * MUAT RIWAYAT AKTIVITAS DARI SESSION
 * ============================================================ */
$stack = loadUndoStack();
$stackItems = $stack->getAllFromTop();
$lastItem = $stack->peek();

$totalPorsi = 0;
foreach ($stackItems as $item) {
    $totalPorsi += (int) ($item['jumlah_portion'] ?? 0);
}

$labelAksi = static function (string $aksi): string {
    return $aksi === 'tambah' ? 'Tambah' : ($aksi === 'hapus' ? 'Hapus' : ucfirst($aksi));
};

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h3>🕘 Riwayat Aktivitas</h3>
        <p>Aktivitas penambahan dan penghapusan paket terakhir. Anda dapat membatalkan aksi paling akhir kapan saja.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('pages/dashboard_donatur.php') ?>" class="btn btn-outline-success btn-sm">← Dashboard</a>
        <span class="role-pill">🏪 Donatur</span>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Jumlah Aktivitas</div>
            <div class="metric-value"><?= count($stackItems) ?></div>
            <div class="metric-note">Aksi tersimpan dalam riwayat</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Aktivitas Terakhir</div>
            <div class="metric-value" style="font-size:1.2rem;">
                <?= $lastItem !== null ? htmlspecialchars($labelAksi((string) ($lastItem['aksi'] ?? ''))) : '—' ?>
            </div>
            <div class="metric-note">
                <?= $lastItem !== null ? 'Paket #' . (int) ($lastItem['id'] ?? 0) : 'Belum ada aktivitas' ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total Porsi Riwayat</div>
            <div class="metric-value"><?= $totalPorsi ?></div>
            <div class="metric-note">Akumulasi porsi pada riwayat</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <span>Riwayat Aktivitas</span>
                <span class="badge bg-light text-success"><?= count($stackItems) ?> aktivitas</span>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Aktivitas terbaru berada di urutan paling atas.
                </p>

                <?php if (count($stackItems) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Aktivitas</th>
                                    <th>ID</th>
                                    <th>Nama Paket</th>
                                    <th>Porsi</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stackItems as $pos => $item): ?>
                                    <tr class="<?= $pos === 0 ? 'table-warning' : '' ?>">
                                        <td>
                                            <?= $pos + 1 ?>
                                            <?php if ($pos === 0): ?>
                                                <span class="badge bg-danger ms-1">Terakhir</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= (($item['aksi'] ?? '') === 'tambah') ? 'bg-success' : 'bg-secondary' ?>">
                                                <?= htmlspecialchars($labelAksi((string) ($item['aksi'] ?? ''))) ?>
                                            </span>
                                        </td>
                                        <td>#<?= (int) ($item['id'] ?? 0) ?></td>
                                        <td><?= htmlspecialchars((string) ($item['nama'] ?? '')) ?></td>
                                        <td><?= (int) ($item['jumlah_portion'] ?? 0) ?></td>
                                        <td class="text-muted-soft" style="font-size:.78rem;">
                                            <?= htmlspecialchars((string) ($item['waktu'] ?? '-')) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <div style="font-size:2rem;">📭</div>
                        <p class="text-muted-soft mb-0">Belum ada aktivitas. Tambah atau hapus paket terlebih dahulu.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">Batalkan Aktivitas</div>
            <div class="card-body">
                <p class="text-muted small">
                    Aksi paling akhir akan dibatalkan lebih dulu. Jika riwayat kosong, tombol tidak aktif.
                </p>
                <form method="POST" action="<?= base_url('pages/dashboard_donatur.php') ?>">
                    <input type="hidden" name="kembali" value="stack">
                    <button type="submit" name="undo" value="1" class="btn btn-danger w-100" <?= count($stackItems) === 0 ? 'disabled' : '' ?>>
                        Batalkan Aksi Terakhir
                    </button>
                </form>
                <a href="<?= base_url('pages/linked_list.php') ?>" class="btn btn-outline-success w-100 mt-2">Buka Daftar Paket</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
