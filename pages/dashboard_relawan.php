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
        <h1>
            <span class="page-heading-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h11v11H3z"/>
                    <path d="M14 9h4l3 3v5h-7V9z"/>
                    <circle cx="7.5" cy="17.5" r="2"/>
                    <circle cx="17.5" cy="17.5" r="2"/>
                </svg>
            </span>
            Dashboard Relawan
        </h1>
        <p>Proses antrean pengiriman berurutan dan tentukan rute tercepat menuju lokasi penerima.</p>
    </div>
    <span class="role-pill">Role: Relawan</span>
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
            <div class="metric-label">Antrean menunggu</div>
            <div class="metric-value"><?= $jumlahAntrean ?></div>
            <div class="metric-note">Diproses berurutan dari antrean terdepan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total porsi antrean</div>
            <div class="metric-value"><?= $totalPorsiAntrean ?></div>
            <div class="metric-note">Porsi pada daftar pengiriman aktif</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Jarak rute terpilih</div>
            <div class="metric-value mono">
                <?= $jarakRute !== null ? number_format($jarakRute, 2, ',', '.') : '—' ?>
                <?php if ($jarakRute !== null): ?><span style="font-size:16px;color:var(--p-muted);">km</span><?php endif; ?>
            </div>
            <div class="metric-note"><?= $jarakRute !== null ? '± ' . number_format($estimasiMenit, 0, ',', '.') . ' menit (30 km/jam)' : 'Rute tidak tersedia' ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5>Antrean Pengiriman</h5>
                <span class="badge bg-light mono"><?= count($queueItems) ?> antrean</span>
            </div>
            <div class="card-body">
                <p class="t-label mb-3">
                    Paket diproses berurutan dari klaim yang masuk paling awal.
                </p>

                <form method="POST" action="<?= base_url('pages/dashboard_relawan.php') ?>" class="mb-3">
                    <button type="submit" name="dequeue" value="1" class="btn btn-success" <?= count($queueItems) === 0 ? 'disabled' : '' ?>>
                        Proses Antrean Terdepan
                    </button>
                </form>

                <?php if ($front !== null): ?>
                    <div class="alert alert-warning mb-3">
                        <strong>Antrean terdepan:</strong> <?= htmlspecialchars((string) ($front['nama'] ?? '')) ?>
                        (<span class="mono">klaim #<?= (int) ($front['klaim_id'] ?? 0) ?></span>, <span class="mono"><?= (int) ($front['jumlah_portion'] ?? 0) ?> porsi</span>)
                        untuk <?= htmlspecialchars((string) ($front['penerima_nama'] ?? '-')) ?>
                    </div>
                <?php endif; ?>

                <?php if (count($queueItems) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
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
                                        <td class="mono">
                                            <?= $idx + 1 ?>
                                            <?= $idx === 0 ? '<span class="badge bg-warning ms-1">Terdepan</span>' : '' ?>
                                        </td>
                                        <td class="mono text-muted-soft">#<?= (int) ($item['klaim_id'] ?? $item['id'] ?? 0) ?></td>
                                        <td class="fw-medium">
                                            <span class="mono text-muted-soft">#<?= (int) ($item['paket_id'] ?? 0) ?></span>
                                            <?= htmlspecialchars((string) ($item['nama'] ?? '')) ?>
                                        </td>
                                        <td class="mono"><?= (int) ($item['jumlah_portion'] ?? 0) ?></td>
                                        <td><?= htmlspecialchars((string) ($item['penerima_nama'] ?? '-')) ?></td>
                                        <td><span class="badge bg-warning"><?= htmlspecialchars((string) ($item['status'] ?? 'menunggu')) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p class="mb-0">Antrean kosong. Menunggu klaim dari panti penerima.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Pencarian Rute Pengantaran</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="<?= base_url('pages/dashboard_relawan.php') ?>" class="row g-2 align-items-end mb-4">
                    <div class="col-sm-5">
                        <label class="form-label" for="start">Titik Asal</label>
                        <select class="form-select" id="start" name="start">
                            <?php foreach ($nodes as $id => $n): ?>
                                <option value="<?= htmlspecialchars((string) $id) ?>" <?= $start === $id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $n['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label" for="end">Titik Tujuan</label>
                        <select class="form-select" id="end" name="end">
                            <?php foreach ($nodes as $id => $n): ?>
                                <option value="<?= htmlspecialchars((string) $id) ?>" <?= $end === $id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $n['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <button type="submit" class="btn btn-success w-100">Cari</button>
                    </div>
                </form>

                <?php if (($hasilDijkstra['status'] ?? '') === 'berhasil'): ?>
                    <div class="route-summary">
                        <div class="t-label mb-2">Urutan rute terpendek</div>
                        <div class="route-path">
                            <?php foreach ($hasilDijkstra['rute'] as $stepIdx => $stopName): ?>
                                <?php if ($stepIdx > 0): ?><span class="route-arrow" aria-hidden="true">→</span><?php endif; ?>
                                <span class="route-stop"><?= htmlspecialchars((string) $stopName) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="route-metrics">
                            <span>Total jarak: <strong><?= number_format((float) $hasilDijkstra['jarak'], 2, ',', '.') ?> km</strong></span>
                            <span>Estimasi waktu: <strong>± <?= number_format($estimasiMenit, 0, ',', '.') ?> menit</strong> (asumsi 30 km/jam)</span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger mb-0"><?= htmlspecialchars((string) ($hasilDijkstra['pesan'] ?? 'Rute tidak ditemukan.')) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
