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
        <h1>
            <span class="page-heading-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M12 7v5l3 2"/>
                </svg>
            </span>
            Riwayat Aktivitas
        </h1>
        <p>Aktivitas penambahan dan penghapusan paket terakhir. Anda dapat membatalkan aksi paling akhir kapan saja.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= base_url('pages/dashboard_donatur.php') ?>" class="btn btn-outline-secondary btn-sm">← Dashboard</a>
        <span class="role-pill">Donatur</span>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Jumlah aktivitas</div>
            <div class="metric-value"><?= count($stackItems) ?></div>
            <div class="metric-note">Aksi tersimpan dalam riwayat</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Aktivitas terakhir</div>
            <div class="metric-value" style="font-size:24px;">
                <?= $lastItem !== null ? htmlspecialchars($labelAksi((string) ($lastItem['aksi'] ?? ''))) : '—' ?>
            </div>
            <div class="metric-note mono">
                <?= $lastItem !== null ? 'Paket #' . (int) ($lastItem['id'] ?? 0) : 'Belum ada aktivitas' ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total porsi riwayat</div>
            <div class="metric-value"><?= $totalPorsi ?></div>
            <div class="metric-note">Akumulasi porsi pada riwayat</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5>Riwayat Aktivitas</h5>
                <span class="badge bg-light mono"><?= count($stackItems) ?> aktivitas</span>
            </div>
            <div class="card-body">
                <p class="t-label mb-3">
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
                                        <td class="mono">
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
                                        <td class="mono text-muted-soft">#<?= (int) ($item['id'] ?? 0) ?></td>
                                        <td class="fw-medium"><?= htmlspecialchars((string) ($item['nama'] ?? '')) ?></td>
                                        <td class="mono"><?= (int) ($item['jumlah_portion'] ?? 0) ?></td>
                                        <td class="mono text-muted-soft" style="font-size:12.5px;">
                                            <?= htmlspecialchars((string) ($item['waktu'] ?? '-')) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                                <path d="M3 3v5h5"/>
                            </svg>
                        </div>
                        <p class="mb-0">Belum ada aktivitas. Tambah atau hapus paket terlebih dahulu.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Batalkan Aktivitas</h5>
            </div>
            <div class="card-body">
                <p class="t-label mb-3">
                    Aksi paling akhir akan dibatalkan lebih dulu. Jika riwayat kosong, tombol tidak aktif.
                </p>
                <form method="POST" action="<?= base_url('pages/dashboard_donatur.php') ?>">
                    <input type="hidden" name="kembali" value="stack">
                    <button type="submit" name="undo" value="1" class="btn btn-danger w-100" <?= count($stackItems) === 0 ? 'disabled' : '' ?>>
                        Batalkan Aksi Terakhir
                    </button>
                </form>
                <a href="<?= base_url('pages/linked_list.php') ?>" class="btn btn-outline-secondary w-100 mt-2">Buka Daftar Paket</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
