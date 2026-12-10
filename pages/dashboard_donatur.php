<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('donatur');

$db = getDb();
$userId = (int) $_SESSION['user_id'];

$success = consumeFlash('success') ?? '';
$error = consumeFlash('error') ?? '';

/* ============================================================
 * 1. LOAD DATA DARI POSTGRESQL KE OBJEK LINKED LIST
 * ============================================================ */
$linkedList = new LinkedList();
$kategoriNama = loadKategoriNamaMap();

$paketRows = $db->select(
    'paket',
    'id,donatur_id,kategori_id,nama,jumlah_portion,status,created_at',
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
    ]);
}

/* ============================================================
 * 2. LOAD STACK RIWAYAT UNDO (cermin session)
 * ============================================================ */
$stack = loadUndoStack();

/* ============================================================
 * 3. AKSI: SIMPAN PAKET BARU
 *    DB -> Linked List (insertAkhir) -> Stack (push)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
    $jumlahPortion = (int) ($_POST['jumlah_portion'] ?? 0);

    if ($nama === '' || $kategoriId <= 0 || $jumlahPortion <= 0) {
        setFlash('error', 'Nama paket, kategori, dan jumlah porsi wajib diisi dengan benar.');
        redirect('pages/dashboard_donatur.php');
    }

    try {
        $inserted = $db->insert('paket', [
            'donatur_id' => $userId,
            'kategori_id' => $kategoriId,
            'nama' => $nama,
            'jumlah_portion' => $jumlahPortion,
            'status' => 'aktif',
        ]);
        $paketId = (int) $inserted['id'];
    } catch (DatabaseException $e) {
        setFlash('error', 'Gagal menyimpan paket: ' . $e->getMessage());
        redirect('pages/dashboard_donatur.php');
    }

    // Operasi struktur data di memori
    $item = [
        'id' => $paketId,
        'nama' => $nama,
        'jumlah_portion' => $jumlahPortion,
        'status' => 'aktif',
        'kategori_id' => $kategoriId,
    ];
    $linkedList->insertAkhir($item);

    // Push riwayat ke Stack untuk fitur Undo
    $stack->push([
        'aksi' => 'tambah',
        'id' => $paketId,
        'nama' => $nama,
        'jumlah_portion' => $jumlahPortion,
        'kategori_id' => $kategoriId,
        'waktu' => date('Y-m-d H:i:s'),
    ]);
    saveUndoStack($stack);

    setFlash('success', 'Paket surplus #' . $paketId . ' berhasil dicatat dan masuk ke riwayat Undo.');
    redirect('pages/dashboard_donatur.php');
}

/* ============================================================
 * 4. AKSI: HAPUS NODE PAKET (LinkedList->hapusById)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    $paketId = (int) ($_POST['paket_id'] ?? 0);
    $kembaliHapus = ((string) ($_POST['kembali'] ?? '') === 'linked_list')
        ? 'pages/linked_list.php'
        : 'pages/dashboard_donatur.php';
    $deleted = $linkedList->hapusById($paketId);

    if ($deleted === null) {
        setFlash('error', 'Paket #' . $paketId . ' tidak ditemukan.');
        redirect($kembaliHapus);
    }

    // Simpan snapshot lengkap sebelum DELETE, agar bisa di-Undo.
    $paketRow = $db->selectOne(
        'paket',
        'id,donatur_id,kategori_id,nama,jumlah_portion,status,created_at',
        ['id' => $paketId, 'donatur_id' => $userId]
    );

    $klaimRows = $db->select(
        'klaim',
        'paket_id,penerima_id,status,created_at',
        ['paket_id' => $paketId]
    );

    $db->delete('paket', ['id' => $paketId, 'donatur_id' => $userId]);

    $stack->push([
        'aksi' => 'hapus',
        'id' => $paketId,
        'nama' => (string) ($deleted['nama'] ?? ''),
        'jumlah_portion' => (int) ($deleted['jumlah_portion'] ?? 0),
        'kategori_id' => (int) ($deleted['kategori_id'] ?? 0),
        'paket' => $paketRow,
        'klaim' => $klaimRows,
        'waktu' => date('Y-m-d H:i:s'),
    ]);
    saveUndoStack($stack);

    setFlash('success', 'Paket #' . $paketId . ' dihapus dari stok. Aksi ini bisa di-Undo.');
    redirect($kembaliHapus);
}

/* ============================================================
 * 5. AKSI: UNDO (Stack->pop) — LIFO
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['undo'])) {
    $kembaliUndo = ((string) ($_POST['kembali'] ?? '') === 'stack')
        ? 'pages/stack.php'
        : 'pages/dashboard_donatur.php';

    if ($stack->isEmpty()) {
        setFlash('error', 'Riwayat Undo kosong: tidak ada aksi yang bisa dibatalkan.');
        redirect($kembaliUndo);
    }

    $snapshot = $stack->pop();

    if (!is_array($snapshot)) {
        setFlash('error', 'Data riwayat Undo tidak valid.');
        redirect($kembaliUndo);
    }

    $aksi = (string) ($snapshot['aksi'] ?? '');
    $paketId = (int) ($snapshot['id'] ?? 0);

    if ($aksi === 'tambah') {
        // Batalkan penambahan -> hapus paket yang tadi ditambahkan.
        $db->delete('paket', ['id' => $paketId, 'donatur_id' => $userId]);
        setFlash('success', 'Undo berhasil: penambahan paket #' . $paketId . ' dibatalkan.');
    } elseif ($aksi === 'hapus') {
        // Batalkan penghapusan -> pulihkan paket + klaim terkait.
        $paket = $snapshot['paket'] ?? null;

        if (!is_array($paket)) {
            setFlash('error', 'Undo gagal: snapshot paket tidak tersedia.');
            redirect($kembaliUndo);
        }

        $restoredId = $paketId;
        $paketData = [
            'donatur_id' => (int) $paket['donatur_id'],
            'kategori_id' => (int) $paket['kategori_id'],
            'nama' => (string) $paket['nama'],
            'jumlah_portion' => (int) $paket['jumlah_portion'],
            'status' => (string) $paket['status'],
            'created_at' => (string) $paket['created_at'],
        ];

        try {
            $db->insert('paket', ['id' => $restoredId] + $paketData);
        } catch (DatabaseException $e) {
            // ID lama sudah terpakai: pulihkan sebagai baris baru.
            $restored = $db->insert('paket', $paketData);
            $restoredId = (int) $restored['id'];
        }

        foreach (($snapshot['klaim'] ?? []) as $klaim) {
            if (!is_array($klaim)) {
                continue;
            }
            $db->insert('klaim', [
                'paket_id' => $restoredId,
                'penerima_id' => (int) $klaim['penerima_id'],
                'status' => (string) $klaim['status'],
                'created_at' => (string) $klaim['created_at'],
            ]);
        }

        setFlash('success', 'Undo berhasil: paket #' . $restoredId . ' dipulihkan beserta riwayat klaimnya.');
    } else {
        setFlash('error', 'Undo gagal: jenis aksi tidak dikenali.');
    }

    saveUndoStack($stack);
    redirect($kembaliUndo);
}

/* ============================================================
 * 6. DATA UNTUK TAMPILAN
 * ============================================================ */
$kategoris = $db->select('kategori', 'id,nama,parent_id', [], ['id.asc']);
$listItems = $linkedList->tampilkanSemua();
$stackItems = $stack->getAllFromTop();

$kw = trim((string) ($_GET['cari'] ?? ''));
$searchResult = $kw !== '' ? $linkedList->cariPaket($kw) : null;

$jumlahPaket = count($listItems);
$totalPorsi = 0;
foreach ($listItems as $itemPorsi) {
    $totalPorsi += (int) ($itemPorsi['jumlah_portion'] ?? 0);
}
$jumlahUndo = count($stackItems);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>
            <span class="page-heading-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l1.5-5h15L21 9"/>
                    <path d="M4 9v10a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V9"/>
                    <path d="M9 20v-6h6v6"/>
                </svg>
            </span>
            Dashboard Donatur
        </h1>
        <p>Catat surplus makanan, pantau stok aktif, dan batalkan aksi terakhir lewat riwayat Undo.</p>
    </div>
    <span class="role-pill">Role: Donatur</span>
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
            <div class="metric-label">Paket tercatat</div>
            <div class="metric-value"><?= $jumlahPaket ?></div>
            <div class="metric-note">Stok surplus yang tersimpan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total porsi</div>
            <div class="metric-value"><?= $totalPorsi ?></div>
            <div class="metric-note">Porsi surplus yang siap disalurkan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Riwayat Undo</div>
            <div class="metric-value"><?= $jumlahUndo ?></div>
            <div class="metric-note">Aksi terakhir yang dapat dibatalkan</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Input Paket Surplus Makanan</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= base_url('pages/dashboard_donatur.php') ?>">
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Paket</label>
                        <input type="text" class="form-control" id="nama" name="nama" placeholder="Contoh: Nasi Kotak Rendang" required>
                    </div>
                    <div class="mb-3">
                        <label for="kategori_id" class="form-label">Kategori</label>
                        <select class="form-select" id="kategori_id" name="kategori_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategoris as $k): ?>
                                <option value="<?= (int) $k['id'] ?>"><?= htmlspecialchars((string) $k['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="jumlah_portion" class="form-label">Jumlah Porsi</label>
                        <input type="number" class="form-control" id="jumlah_portion" name="jumlah_portion" min="1" placeholder="Contoh: 25" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" name="simpan" value="1" class="btn btn-success">Simpan Paket</button>
                        <button type="submit" name="undo" value="1" class="btn btn-outline-danger" formnovalidate>Undo Aksi Terakhir</button>
                        <a href="<?= base_url('pages/stack.php') ?>" class="btn btn-outline-secondary">Buka Riwayat Aktivitas</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5>Daftar Stok Aktif</h5>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light mono"><?= count($listItems) ?> paket</span>
                    <a href="<?= base_url('pages/linked_list.php') ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="<?= base_url('pages/dashboard_donatur.php') ?>" class="mb-3">
                    <div class="input-group">
                        <input type="text" class="form-control" name="cari" placeholder="Cari nama atau ID paket..." value="<?= htmlspecialchars($kw) ?>">
                        <button class="btn btn-outline-secondary" type="submit">Cari</button>
                    </div>
                </form>

                <?php if ($kw !== ''): ?>
                    <div class="alert alert-info">
                        Hasil pencarian "<?= htmlspecialchars($kw) ?>":
                        <?php if ($searchResult !== null): ?>
                            <strong class="mono">#<?= (int) ($searchResult['id'] ?? 0) ?></strong> — <strong><?= htmlspecialchars((string) ($searchResult['nama'] ?? '')) ?></strong>
                        <?php else: ?>
                            <em>tidak ditemukan</em>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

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
                            <?php if (count($listItems) > 0): ?>
                                <?php foreach ($listItems as $p): ?>
                                    <tr>
                                        <td class="mono text-muted-soft">#<?= (int) $p['id'] ?></td>
                                        <td class="fw-medium"><?= htmlspecialchars((string) $p['nama']) ?></td>
                                        <td><?= htmlspecialchars((string) ($p['kategori_nama'] ?? '-')) ?></td>
                                        <td class="mono"><?= (int) $p['jumlah_portion'] ?></td>
                                        <td>
                                            <span class="badge <?= ((string) $p['status'] === 'aktif') ? 'bg-success' : 'bg-secondary' ?>">
                                                <?= htmlspecialchars((string) $p['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="<?= base_url('pages/dashboard_donatur.php') ?>" style="display:inline;">
                                                <input type="hidden" name="paket_id" value="<?= (int) $p['id'] ?>">
                                                <button type="submit" name="hapus" value="1" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada paket surplus. Tambahkan lewat form di samping.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
