<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('relawan');

$db = getDb();

$success = consumeFlash('success') ?? '';
$error = consumeFlash('error') ?? '';

/* ============================================================
 * 1. GRAPH LOKASI (Adjacency List berbobot)
 * ============================================================ */
$graph = loadGraphForVolunteer();
$nodes = $graph->getNodes();

$start = (string) ($_GET['start'] ?? 'donatur');
$end = (string) ($_GET['end'] ?? 'panti');

if (!isset($nodes[$start])) {
    $start = 'donatur';
}
if (!isset($nodes[$end])) {
    $end = 'panti';
}

$hasilDijkstra = $graph->dijkstraShortestPath($start, $end);

/* ============================================================
 * 2. QUEUE PENGIRIMAN (FIFO) DARI POSTGRESQL
 * ============================================================ */
$queue = loadQueueForVolunteer();

/* ============================================================
 * 3. AKSI: PROSES ANTREAN TERDEPAN (Queue->dequeue)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dequeue'])) {
    // Muat ulang dari DB agar selalu memproses data terbaru.
    $queue = loadQueueForVolunteer();

    if ($queue->isEmpty()) {
        setFlash('error', 'Antrean kosong: tidak ada paket yang dapat diproses.');
        redirect('pages/dashboard_relawan.php');
    }

    // FIFO: hanya elemen paling depan yang boleh keluar.
    $item = $queue->dequeue();

    if (!is_array($item)) {
        setFlash('error', 'Data antrean tidak valid.');
        redirect('pages/dashboard_relawan.php');
    }

    $klaimId = (int) ($item['klaim_id'] ?? $item['id'] ?? 0);
    $paketId = (int) ($item['paket_id'] ?? 0);

    if ($klaimId > 0) {
        $db->update('klaim', ['id' => $klaimId, 'status' => 'menunggu'], ['status' => 'selesai']);
    }

    if ($paketId > 0) {
        $db->update('paket', ['id' => $paketId], ['status' => 'habis']);
    }

    setFlash(
        'success',
        'Antrean terdepan diproses: klaim #' . $klaimId . ' — paket #' . $paketId .
        ' ("' . (string) ($item['nama'] ?? '') . '") dikirim ke ' . (string) ($item['penerima_nama'] ?? 'panti') . '.'
    );
    redirect('pages/dashboard_relawan.php');
}

$queueItems = $queue->getAll();
$front = $queue->peek();

$estimasiMenit = 0.0;
$jarakRute = null;
if (($hasilDijkstra['status'] ?? '') === 'berhasil') {
    $jarakRute = (float) $hasilDijkstra['jarak'];
    $estimasiMenit = ($jarakRute / 30.0) * 60.0; // asumsi 30 km/jam
}

$jumlahAntrean = count($queueItems);
$totalPorsiAntrean = 0;
foreach ($queueItems as $itemAntrean) {
    $totalPorsiAntrean += (int) ($itemAntrean['jumlah_portion'] ?? 0);
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h3>🚚 Dashboard Relawan</h3>
        <p>Proses pengiriman paket dan tentukan rute tercepat menuju lokasi penerima.</p>
    </div>
    <span class="role-pill">🚚 Role: Relawan</span>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Antrean Menunggu</div>
            <div class="metric-value"><?= $jumlahAntrean ?></div>
            <div class="metric-note">Diproses berurutan dari antrean terdepan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total Porsi</div>
            <div class="metric-value"><?= $totalPorsiAntrean ?></div>
            <div class="metric-note">Porsi pada antrean pengiriman</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Jarak Rute</div>
            <div class="metric-value">
                <?= $jarakRute !== null ? number_format($jarakRute, 2, ',', '.') : '—' ?>
                <?php if ($jarakRute !== null): ?><span style="font-size:.9rem;">km</span><?php endif; ?>
            </div>
            <div class="metric-note"><?= $jarakRute !== null ? '± ' . number_format($estimasiMenit, 0, ',', '.') . ' menit' : 'Rute tidak tersedia' ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">🚶 Antrean Pengiriman</h5>
                <span class="badge bg-light text-success"><?= count($queueItems) ?> antrean</span>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Paket diproses berurutan dari klaim yang paling awal.
                </p>

                <form method="POST" action="<?= base_url('pages/dashboard_relawan.php') ?>" class="mb-3">
                    <button type="submit" name="dequeue" value="1" class="btn btn-danger" <?= count($queueItems) === 0 ? 'disabled' : '' ?>>
                        Proses Antrean Terdepan
                    </button>
                </form>

                <?php if ($front !== null): ?>
                    <div class="alert alert-warning py-2 mb-3">
                        <strong>Terdepan:</strong> <?= htmlspecialchars((string) ($front['nama'] ?? '')) ?>
                        (klaim #<?= (int) ($front['klaim_id'] ?? 0) ?>, <?= (int) ($front['jumlah_portion'] ?? 0) ?> porsi)
                        untuk <?= htmlspecialchars((string) ($front['penerima_nama'] ?? '-')) ?>
                    </div>
                <?php endif; ?>

                <?php if (count($queueItems) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Urutan</th>
                                    <th>Klaim</th>
                                    <th>Paket</th>
                                    <th>Porsi</th>
                                    <th>Penerima</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($queueItems as $idx => $item): ?>
                                    <tr class="<?= $idx === 0 ? 'table-primary' : '' ?>">
                                        <td>
                                            <?= $idx + 1 ?>
                                            <?= $idx === 0 ? '<span class="badge bg-warning text-dark ms-1">Terdepan</span>' : '' ?>
                                        </td>
                                        <td>#<?= (int) ($item['klaim_id'] ?? $item['id'] ?? 0) ?></td>
                                        <td>
                                            #<?= (int) ($item['paket_id'] ?? 0) ?> —
                                            <?= htmlspecialchars((string) ($item['nama'] ?? '')) ?>
                                        </td>
                                        <td><?= (int) ($item['jumlah_portion'] ?? 0) ?></td>
                                        <td><?= htmlspecialchars((string) ($item['penerima_nama'] ?? '-')) ?></td>
                                        <td><?= htmlspecialchars((string) ($item['status'] ?? 'menunggu')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">Antrean kosong. Menunggu klaim dari panti penerima.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">🗺️ Pencarian Rute Pengantaran</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="<?= base_url('pages/dashboard_relawan.php') ?>" class="row g-2 align-items-end mb-3">
                    <div class="col-5">
                        <label class="form-label" for="start">Dari</label>
                        <select class="form-select" id="start" name="start">
                            <?php foreach ($nodes as $id => $n): ?>
                                <option value="<?= htmlspecialchars((string) $id) ?>" <?= $start === $id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $n['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label" for="end">Ke</label>
                        <select class="form-select" id="end" name="end">
                            <?php foreach ($nodes as $id => $n): ?>
                                <option value="<?= htmlspecialchars((string) $id) ?>" <?= $end === $id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $n['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-2">
                        <button type="submit" class="btn btn-success w-100">Cari</button>
                    </div>
                </form>

                <?php if (($hasilDijkstra['status'] ?? '') === 'berhasil'): ?>
                    <div class="alert alert-success py-2">
                        <strong>Rute terpendek:</strong>
                        <?= htmlspecialchars(implode(' → ', $hasilDijkstra['rute'])) ?><br>
                        <strong>Total jarak:</strong> <?= number_format((float) $hasilDijkstra['jarak'], 2, ',', '.') ?> km ·
                        <strong>Estimasi waktu:</strong> ± <?= number_format($estimasiMenit, 0, ',', '.') ?> menit
                        (asumsi 30 km/jam)
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars((string) ($hasilDijkstra['pesan'] ?? 'Rute tidak ditemukan.')) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
