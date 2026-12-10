<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../structures/LinkedList.php';
require_once __DIR__ . '/../structures/Stack.php';
require_once __DIR__ . '/../structures/Queue.php';
require_once __DIR__ . '/../structures/Tree.php';
require_once __DIR__ . '/../structures/Graph.php';

requireLogin();

// Simulasi dataset
function generatePaketDummy(int $count): array
{
    $data = [];
    $kategori = ['Nasi Kotak', 'Lauk', 'Roti', 'Sembako', 'Buah', 'Sayur', 'Susu', 'Mie', 'Telur', 'Ikan'];
    for ($i = 1; $i <= $count; $i++) {
        $data[] = [
            'id' => $i,
            'nama' => 'Paket ' . $kategori[array_rand($kategori)] . ' #' . $i,
            'jumlah_portion' => rand(5, 100),
            'status' => 'aktif',
            'kategori_id' => rand(1, 10),
        ];
    }
    return $data;
}

function generateKategoriDummy(int $count): array
{
    $data = [];
    for ($i = 1; $i <= $count; $i++) {
        $parent = $i > 1 ? rand(1, $i - 1) : null;
        $data[] = [
            'id' => $i,
            'nama' => 'Kategori ' . $i,
            'parent_id' => $parent,
            'porsi' => rand(0, 50),
        ];
    }
    return $data;
}

function generateGraphDummy(int $nodeCount): Graph
{
    $graph = new Graph();
    for ($i = 1; $i <= $nodeCount; $i++) {
        $id = 'node-' . $i;
        $graph->tambahVertex($id, 'Lokasi ' . $i, 'posko');
    }
    for ($i = 1; $i < $nodeCount; $i++) {
        $graph->tambahEdge('node-' . $i, 'node-' . ($i + 1), rand(1, 20));
        if (rand(0, 1)) { $graph->tambahEdge('node-' . ($i + 1), 'node-' . $i, rand(1, 20)); }
    }
    return $graph;
}

$scales = [10, 100, 500];
$results = [];

foreach ($scales as $scale) {
    // LinkedList
    $pakets = generatePaketDummy($scale);
    $start = microtime(true);
    $memBefore = memory_get_usage();
    $ll = new LinkedList();
    foreach ($pakets as $p) { $ll->insertAkhir($p); }
    $ll->cariPaket('Paket ' . ($scale - 1));
    $ll->hapusById($scale);
    $ll->getPointerTrace();
    $results['linkedlist'][$scale] = [
        'time' => round((microtime(true) - $start) * 1000, 4),
        'mem' => round((memory_get_usage() - $memBefore) / 1024, 2),
        'bigO' => 'O(n)',
    ];

    // Stack
    $start = microtime(true);
    $memBefore = memory_get_usage();
    $st = new Stack();
    foreach ($pakets as $p) { $st->push($p); }
    for ($i = 0; $i < $scale; $i++) { $st->pop(); }
    $results['stack'][$scale] = [
        'time' => round((microtime(true) - $start) * 1000, 4),
        'mem' => round((memory_get_usage() - $memBefore) / 1024, 2),
        'bigO' => 'O(1)',
    ];

    // Queue
    $start = microtime(true);
    $memBefore = memory_get_usage();
    $qu = new Queue();
    foreach ($pakets as $p) { $qu->enqueue($p); }
    for ($i = 0; $i < $scale; $i++) { $qu->dequeue(); }
    $results['queue'][$scale] = [
        'time' => round((microtime(true) - $start) * 1000, 4),
        'mem' => round((memory_get_usage() - $memBefore) / 1024, 2),
        'bigO' => 'O(1)',
    ];

    // Tree
    $rowsTree = generateKategoriDummy($scale);
    $start = microtime(true);
    $memBefore = memory_get_usage();
    $tree = new Tree();
    $tree->buildFromArray($rowsTree);
    $tree->hitungTotalSemua();
    $results['tree'][$scale] = [
        'time' => round((microtime(true) - $start) * 1000, 4),
        'mem' => round((memory_get_usage() - $memBefore) / 1024, 2),
        'bigO' => 'O(n)',
    ];

    // Graph
    $graph = generateGraphDummy($scale);
    $start = microtime(true);
    $memBefore = memory_get_usage();
    $graph->dijkstraShortestPath('node-1', 'node-' . $scale);
    $graph->bfsTraversal('node-1');
    $results['graph'][$scale] = [
        'time' => round((microtime(true) - $start) * 1000, 4),
        'mem' => round((memory_get_usage() - $memBefore) / 1024, 2),
        'bigO' => 'O((V+E) log V)',
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>
            <span class="page-heading-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/>
                </svg>
            </span>
            Benchmark &amp; Analisis Performa
        </h1>
        <p>Pengujian simulasi 5 struktur data dengan dataset N = 10, 100, dan 500.</p>
    </div>
    <span class="role-pill">5 Struktur Data</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Struktur diuji</div>
            <div class="metric-value">5</div>
            <div class="metric-note">Linked List · Stack · Queue · Tree · Graph</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Skala data</div>
            <div class="metric-value">3</div>
            <div class="metric-note mono">N = 10, 100, 500</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total pengujian</div>
            <div class="metric-value">15</div>
            <div class="metric-note">Waktu (ms) dan memori (KB)</div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5>Hasil Benchmark (Waktu ms &amp; Memori KB)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Struktur Data</th>
                        <th>Skala Data</th>
                        <th>Waktu (ms)</th>
                        <th>Memori (KB)</th>
                        <th>Kompleksitas Big-O</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (['linkedlist' => 'Linked List', 'stack' => 'Stack', 'queue' => 'Queue', 'tree' => 'Tree', 'graph' => 'Graph'] as $key => $label): ?>
                        <?php foreach ($scales as $scale): ?>
                            <tr>
                                <td class="fw-medium"><?= htmlspecialchars($label) ?></td>
                                <td class="mono"><?= $scale ?> data</td>
                                <td class="mono"><?= number_format($results[$key][$scale]['time'], 4) ?> ms</td>
                                <td class="mono"><?= number_format($results[$key][$scale]['mem'], 2) ?> KB</td>
                                <td><span class="badge bg-light mono"><?= htmlspecialchars($results[$key][$scale]['bigO']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Analisis Big-O</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><strong>Linked List:</strong> Insert/search hapus <span class="mono">O(n)</span>; traversal <span class="mono">O(n)</span>.</li>
                    <li><strong>Stack:</strong> Push/pop <span class="mono">O(1)</span>.</li>
                    <li><strong>Queue:</strong> Enqueue/dequeue <span class="mono">O(1)</span>.</li>
                    <li><strong>Tree:</strong> Build + hitung total <span class="mono">O(n)</span>.</li>
                    <li><strong>Graph:</strong> Dijkstra <span class="mono">O((V+E) log V)</span>, BFS <span class="mono">O(V+E)</span>.</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Catatan Pengujian</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li>Semua struktur data ditulis manual dalam PHP.</li>
                    <li>Pengukuran memakai <code class="mono">microtime(true)</code> (ms) dan <code class="mono">memory_get_usage()</code> (KB).</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
