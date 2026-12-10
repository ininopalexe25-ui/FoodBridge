<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('penerima');

$db = getDb();
$userId = (int) $_SESSION['user_id'];

$success = consumeFlash('success') ?? '';
$error = consumeFlash('error') ?? '';

$kategoriTerpilih = (int) ($_GET['kategori'] ?? 0);

/* ============================================================
 * 1. LOAD KATEGORI DARI POSTGRESQL -> OBJEK TREE
 * ============================================================ */
$tree = loadTreeFromDb();

$node = $tree->getNodeById($kategoriTerpilih);
if ($node === null) {
    $kategoriTerpilih = 0;
}

/* ============================================================
 * 2. DAFTAR PAKET SESUAI KATEGORI (+ SELURUH TURUNANNYA)
 *    Memakai getDescendantIdsRekursif()
 * ============================================================ */
$kategoriIds = [];
if ($kategoriTerpilih > 0 && $node !== null) {
    $kategoriIds = array_merge([$node->id], $node->getDescendantIdsRekursif($node->id));
}

$filterPaket = ['status' => 'aktif'];
if ($kategoriIds !== []) {
    $filterPaket['kategori_id'] = ['in', $kategoriIds];
}
$paketRows = $db->select(
    'paket',
    'id,kategori_id,nama,jumlah_portion,status',
    $filterPaket,
    ['created_at.desc', 'id.desc']
);
$kategoriNama = loadKategoriNamaMap();
$pakets = [];
foreach ($paketRows as $row) {
    $pakets[] = [
        'id' => (int) $row['id'],
        'kategori_id' => (int) $row['kategori_id'],
        'paket_nama' => (string) $row['nama'],
        'jumlah_portion' => (int) $row['jumlah_portion'],
        'status' => (string) $row['status'],
        'kategori_nama' => $kategoriNama[(int) $row['kategori_id']] ?? '-',
    ];
}

/* ============================================================
 * 3. LOAD KLAIM MENUNGGU MILIK PENERIMA INI
 * ============================================================ */
$queue = loadQueueForPenerima($userId);

/* ============================================================
 * 4. AKSI: KLAIM PAKET
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['klaim'])) {
    $paketId = (int) ($_POST['paket_id'] ?? 0);
    $kembaliKategori = (int) ($_POST['kategori'] ?? 0);
    $redirectPanti = 'pages/dashboard_panti.php'
        . ($kembaliKategori > 0 ? '?kategori=' . $kembaliKategori : '');

    $paketData = $db->selectOne(
        'paket',
        'id,nama,jumlah_portion,status',
        ['id' => $paketId, 'status' => 'aktif']
    );

    if ($paketData === null) {
        setFlash('error', 'Klaim gagal: paket tidak ditemukan atau sudah tidak aktif.');
        redirect($redirectPanti);
    }

    // Cegah klaim ganda untuk paket yang sama.
    $klaimExisting = $db->selectOne(
        'klaim',
        'id',
        ['paket_id' => $paketId, 'penerima_id' => $userId, 'status' => 'menunggu']
    );

    if ($klaimExisting !== null) {
        setFlash('error', 'Paket #' . $paketId . ' sudah Anda klaim dan masih menunggu diproses relawan.');
        redirect($redirectPanti);
    }

    // Catat klaim ke antrean di memori.
    $queue->enqueue([
        'id' => $paketId,
        'paket_id' => $paketId,
        'nama' => (string) $paketData['nama'],
        'jumlah_portion' => (int) $paketData['jumlah_portion'],
        'status' => 'menunggu',
    ]);

    // Sinkronisasi ke PostgreSQL
    $db->insert('klaim', [
        'paket_id' => $paketId,
        'penerima_id' => $userId,
        'status' => 'menunggu',
    ]);

    setFlash('success', 'Klaim paket #' . $paketId . ' berhasil diajukan dan menunggu diproses relawan.');
    redirect($redirectPanti);
}

/* ============================================================
 * 5. DATA TAMPILAN
 * ============================================================ */
$allNodes = $tree->getAllNodes();
$queueItems = $queue->getAll();
$totalSemua = $tree->hitungTotalSemua();
$judulKategori = $node !== null ? $node->nama : 'Semua Kategori';
$totalKategori = $node !== null ? $node->totalPorsi : $totalSemua;

// Kedalaman node untuk indentasi dropdown (root = 0).
$depthOf = static function (TreeNode $n) use ($tree): int {
    $depth = 0;
    $current = $n;
    while ($current->parentId !== null) {
        $parent = $tree->getNodeById($current->parentId);
        if ($parent === null) {
            break;
        }
        $depth++;
        $current = $parent;
    }
    return $depth;
};

$jumlahPaketTampil = count($pakets);
$totalPorsiPaketTampil = 0;
foreach ($pakets as $porsiPaket) {
    $totalPorsiPaketTampil += (int) ($porsiPaket['jumlah_portion'] ?? 0);
}
$jumlahAntrean = count($queueItems);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>
            <span class="page-heading-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 10.5L12 3l9 7.5"/>
                    <path d="M5 9.5V20h14V9.5"/>
                    <path d="M9.5 20v-5.5h5V20"/>
                </svg>
            </span>
            Dashboard Penerima (Panti)
        </h1>
        <p>Telusuri paket makanan menurut kategori dan ajukan klaim untuk panti Anda.</p>
    </div>
    <span class="role-pill">Role: Penerima</span>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total porsi kategori</div>
            <div class="metric-value"><?= $totalKategori ?></div>
            <div class="metric-note"><?= htmlspecialchars($judulKategori) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Paket tersedia</div>
            <div class="metric-value"><?= $jumlahPaketTampil ?></div>
            <div class="metric-note"><?= $totalPorsiPaketTampil ?> porsi siap diklaim</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Klaim menunggu</div>
            <div class="metric-value"><?= $jumlahAntrean ?></div>
            <div class="metric-note">Menunggu diproses relawan</div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5>Paket Tersedia</h5>
        <span class="badge bg-success mono"><?= $totalKategori ?> porsi tersedia</span>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= base_url('pages/dashboard_panti.php') ?>" class="row g-2 align-items-end mb-3">
            <div class="col-md-9">
                <label for="kategori" class="form-label">Filter Kategori Pangan</label>
                <select class="form-select" id="kategori" name="kategori">
                    <option value="0" <?= $kategoriTerpilih === 0 ? 'selected' : '' ?>>Semua Kategori</option>
                    <?php foreach ($allNodes as $n): ?>
                        <option value="<?= (int) $n->id ?>" <?= ((int) $n->id) === $kategoriTerpilih ? 'selected' : '' ?>>
                            <?= htmlspecialchars(str_repeat('— ', $depthOf($n))) ?><?= htmlspecialchars($n->nama) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100">Tampilkan</button>
            </div>
        </form>

        <p class="t-label mb-3">
            Kategori terpilih: <strong style="color:var(--p-ink);"><?= htmlspecialchars($judulKategori) ?></strong>
            <?php if ($kategoriIds !== [] && count($kategoriIds) > 1): ?>
                · termasuk <?= count($kategoriIds) - 1 ?> subkategori
            <?php endif; ?>
        </p>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Paket</th>
                        <th>Kategori</th>
                        <th>Porsi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pakets) > 0): ?>
                        <?php foreach ($pakets as $p): ?>
                            <tr>
                                <td class="mono text-muted-soft">#<?= (int) $p['id'] ?></td>
                                <td class="fw-medium"><?= htmlspecialchars((string) $p['paket_nama']) ?></td>
                                <td><?= htmlspecialchars((string) $p['kategori_nama']) ?></td>
                                <td class="mono"><?= (int) $p['jumlah_portion'] ?></td>
                                <td><span class="badge bg-success"><?= htmlspecialchars((string) $p['status']) ?></span></td>
                                <td class="text-end">
                                    <form method="POST" action="<?= base_url('pages/dashboard_panti.php') ?>" style="display:inline;">
                                        <input type="hidden" name="paket_id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="kategori" value="<?= $kategoriTerpilih ?>">
                                        <button type="submit" name="klaim" value="1" class="btn btn-sm btn-success">Klaim</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada paket aktif pada kategori ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5>Status Klaim Saya</h5>
        <span class="badge bg-light mono"><?= $jumlahAntrean ?> klaim</span>
    </div>
    <div class="card-body">
        <?php if ($jumlahAntrean > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Paket</th>
                            <th>Porsi</th>
                            <th>Status</th>
                            <th>Tanggal Klaim</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($queueItems as $item): ?>
                            <tr>
                                <td class="fw-medium"><?= htmlspecialchars((string) ($item['nama'] ?? '')) ?></td>
                                <td class="mono"><?= (int) ($item['jumlah_portion'] ?? 0) ?></td>
                                <td><span class="badge bg-warning">Menunggu</span></td>
                                <td class="mono text-muted-soft" style="font-size:13px;">
                                    <?= htmlspecialchars((string) ($item['created_at'] ?? '-')) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="mb-0">Belum ada klaim yang menunggu. Pilih paket di atas untuk mengajukan klaim.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
