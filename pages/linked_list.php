<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../structures/LinkedList.php';

requireRole('donatur');

$db = getDb();
$userId = (int) $_SESSION['user_id'];

$success = consumeFlash('success') ?? '';
$error = consumeFlash('error') ?? '';

/* ============================================================
 * MUAT DATA PAKET DONATUR KE OBJEK LINKED LIST
 * ============================================================ */
$linkedList = new LinkedList();

$kategoriNama = loadKategoriNamaMap();
$paketRows = $db->select(
    'paket',
    'id,kategori_id,nama,jumlah_portion,status,created_at',
    ['donatur_id' => $userId],
    ['created_at.desc', 'id.desc']
);

foreach ($paketRows as $p) {
    $kategoriId = (int) $p['kategori_id'];
    $linkedList->insertAkhir([
        'id' => (int) $p['id'],
        'nama' => (string) $p['nama'],
        'jumlah_portion' => (int) $p['jumlah_portion'],
        'status' => (string) $p['status'],
        'kategori_id' => $kategoriId,
        'kategori_nama' => $kategoriNama[$kategoriId] ?? '-',
        'created_at' => (string) $p['created_at'],
    ]);
}

$listItems = $linkedList->tampilkanSemua();
$totalPorsi = 0;
$kategoriUnik = [];
foreach ($listItems as $item) {
    $totalPorsi += (int) ($item['jumlah_portion'] ?? 0);
    $kategoriUnik[(int) ($item['kategori_id'] ?? 0)] = true;
}

$kw = trim((string) ($_GET['cari'] ?? ''));
$searchResult = $kw !== '' ? $linkedList->cariPaket($kw) : null;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h3>📦 Daftar Paket Surplus</h3>
        <p>Kelola paket surplus yang Anda catat: cari berdasarkan nama atau ID, lalu hapus bila perlu.</p>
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
            <div class="metric-label">Jumlah Paket</div>
            <div class="metric-value"><?= count($listItems) ?></div>
            <div class="metric-note">Paket aktif yang tercatat</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total Porsi</div>
            <div class="metric-value"><?= $totalPorsi ?></div>
            <div class="metric-note">Akumulasi seluruh paket</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Kategori Terpakai</div>
            <div class="metric-value"><?= count($kategoriUnik) ?></div>
            <div class="metric-note">Kategori berbeda pada daftar</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <span>Daftar Paket</span>
        <span class="badge bg-light text-success"><?= count($listItems) ?> paket</span>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= base_url('pages/linked_list.php') ?>" class="mb-3">
            <div class="input-group">
                <input type="text" class="form-control" name="cari" placeholder="Cari berdasarkan ID atau nama paket..." value="<?= htmlspecialchars($kw) ?>">
                <button class="btn btn-success" type="submit">Cari</button>
                <?php if ($kw !== ''): ?>
                    <a href="<?= base_url('pages/linked_list.php') ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($kw !== ''): ?>
            <div class="alert alert-info">
                Hasil pencarian "<?= htmlspecialchars($kw) ?>":
                <?php if ($searchResult !== null): ?>
                    <strong>#<?= (int) ($searchResult['id'] ?? 0) ?> — <?= htmlspecialchars((string) ($searchResult['nama'] ?? '')) ?></strong>
                <?php else: ?>
                    <em>tidak ditemukan</em>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID</th>
                        <th>Nama Paket</th>
                        <th>Kategori</th>
                        <th>Porsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($listItems) > 0): ?>
                        <?php foreach ($listItems as $index => $p): ?>
                            <tr>
                                <td><span class="badge bg-secondary"><?= $index + 1 ?></span></td>
                                <td><?= (int) $p['id'] ?></td>
                                <td><?= htmlspecialchars((string) $p['nama']) ?></td>
                                <td><?= htmlspecialchars((string) ($p['kategori_nama'] ?? '-')) ?></td>
                                <td><?= (int) $p['jumlah_portion'] ?></td>
                                <td>
                                    <span class="badge <?= ((string) $p['status'] === 'aktif') ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= htmlspecialchars((string) $p['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="<?= base_url('pages/dashboard_donatur.php') ?>" style="display:inline;">
                                        <input type="hidden" name="paket_id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="kembali" value="linked_list">
                                        <button type="submit" name="hapus" value="1" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada paket. Tambahkan paket dari dashboard donatur.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
