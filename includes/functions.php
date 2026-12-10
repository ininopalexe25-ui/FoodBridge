<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../structures/LinkedList.php';
require_once __DIR__ . '/../structures/Stack.php';
require_once __DIR__ . '/../structures/Queue.php';
require_once __DIR__ . '/../structures/Tree.php';
require_once __DIR__ . '/../structures/Graph.php';

function isVercelEnv(): bool
{
    return getenv('VERCEL') !== false
        || isset($_ENV['VERCEL'])
        || isset($_SERVER['VERCEL']);
}

/**
 * Penyimpan session PHP di tabel PostgreSQL `public.sessions` agar login,
 * flash message, dan Stack Undo tetap bertahan antar invocation serverless Vercel.
 */
final class PostgresSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    /** @var array<string, ?string> */
    private $cache = [];

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function validateId(string $id): bool
    {
        return $this->fetch($id) !== null;
    }

    public function read(string $id): string
    {
        return $this->fetch($id) ?? '';
    }

    public function write(string $id, string $data): bool
    {
        try {
            if ($data === '') {
                if (($this->cache[$id] ?? null) !== null) {
                    getDb()->delete('sessions', ['id' => $id]);
                }
                $this->cache[$id] = null;
                return true;
            }

            getDb()->upsert('sessions', [
                'id' => $id,
                'data' => $data,
                'updated_at' => gmdate('c'),
            ], 'id');
            $this->cache[$id] = $data;
        } catch (Throwable $e) {
            error_log('PostgresSessionHandler::write gagal: ' . $e->getMessage());
        }

        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if ($data === '') {
            return true;
        }

        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        try {
            getDb()->delete('sessions', ['id' => $id]);
            $this->cache[$id] = null;
        } catch (Throwable $e) {
            error_log('PostgresSessionHandler::destroy gagal: ' . $e->getMessage());
        }

        return true;
    }

    public function gc(int $max_lifetime): int
    {
        try {
            $cutoff = gmdate('c', time() - $max_lifetime);
            $deleted = getDb()->delete('sessions', ['updated_at' => ['lt', $cutoff]]);
            return count($deleted);
        } catch (Throwable $e) {
            error_log('PostgresSessionHandler::gc gagal: ' . $e->getMessage());
            return 0;
        }
    }

    private function fetch(string $id): ?string
    {
        if (array_key_exists($id, $this->cache)) {
            return $this->cache[$id];
        }

        $cookieName = session_name();
        if (!isset($_COOKIE[$cookieName]) || (string) $_COOKIE[$cookieName] !== $id) {
            $this->cache[$id] = null;
            return null;
        }

        try {
            $row = getDb()->selectOne('sessions', 'data', ['id' => $id]);
            $this->cache[$id] = ($row !== null && isset($row['data'])) ? (string) $row['data'] : null;
        } catch (Throwable $e) {
            error_log('PostgresSessionHandler::read gagal: ' . $e->getMessage());
            $this->cache[$id] = null;
        }

        return $this->cache[$id];
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    if (!headers_sent()) {
        $secureCookie = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $secureCookie,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            session_set_cookie_params(0, '/', '', $secureCookie, true);
        }

        ini_set('session.use_strict_mode', '1');

        $sessionDriver = strtolower(trim((string) (
            getenv('SESSION_DRIVER') ?: ($_ENV['SESSION_DRIVER'] ?? $_SERVER['SESSION_DRIVER'] ?? '')
        )));
        if (isVercelEnv() || in_array($sessionDriver, ['database', 'postgres', 'neon'], true)) {
            session_set_save_handler(new PostgresSessionHandler(), true);
        }
    }

    session_start();
}

/**
 * URL dasar aplikasi dalam bentuk root-relative, misal "/FoodBridge".
 * Dihitung dari posisi folder proyek relatif terhadap DocumentRoot Apache,
 * sehingga tidak bergantung pada nama folder maupun drive (XAMPP/Laragon).
 */
function base_url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        if (isVercelEnv()) {
            $base = '';
        } else {
            $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
            $appRoot = realpath(dirname(__DIR__));
            $base = '';

            if ($docRoot !== false && $appRoot !== false) {
                $docRoot = str_replace('\\', '/', rtrim($docRoot, '/\\'));
                $appRoot = str_replace('\\', '/', rtrim($appRoot, '/\\'));

                if (strcasecmp($docRoot, $appRoot) !== 0 && stripos($appRoot, $docRoot . '/') === 0) {
                    $base = substr($appRoot, strlen($docRoot));
                }
            }

            $base = rtrim($base, '/');
        }
    }

    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path = 'index.php'): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . base_url($path));
    exit;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isDonatur(): bool
{
    return (string) ($_SESSION['role'] ?? '') === 'donatur';
}

function isPenerima(): bool
{
    return (string) ($_SESSION['role'] ?? '') === 'penerima';
}

function isRelawan(): bool
{
    return (string) ($_SESSION['role'] ?? '') === 'relawan';
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Anda harus login terlebih dahulu.');
        redirect('auth/login.php');
    }
}

function requireRole(string $role): void
{
    if (!isLoggedIn() || (string) ($_SESSION['role'] ?? '') !== $role) {
        setFlash('error', 'Akses ditolak! Halaman ini hanya untuk role: ' . ucfirst($role));
        redirect('index.php');
    }
}

/**
 * Halaman dashboard tujuan setelah login, sesuai role pengguna.
 */
function dashboardPathForRole(string $role): string
{
    switch ($role) {
        case 'donatur':
            return 'pages/dashboard_donatur.php';
        case 'penerima':
            return 'pages/dashboard_panti.php';
        case 'relawan':
            return 'pages/dashboard_relawan.php';
        default:
            return 'index.php';
    }
}

function getUserByUsername(string $username): ?array
{
    return getDb()->selectOne(
        'users',
        'id,username,password,role,nama',
        ['username' => $username]
    );
}

function getUserById(int $id): ?array
{
    return getDb()->selectOne(
        'users',
        'id,username,password,role,nama',
        ['id' => $id]
    );
}

function logout(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $params = session_get_cookie_params();
        if (!headers_sent()) {
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
    redirect('auth/login.php');
}

function setFlash(string $key, string $msg): void
{
    $_SESSION[$key] = $msg;
}

function consumeFlash(string $key): ?string
{
    $val = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);

    return is_string($val) ? $val : null;
}

/* ============================================================
 *  LOADER: PostgreSQL (Neon) -> Object Struktur Data
 *  Setiap request memuat data ke objek, operasi di memori,
 *  lalu disinkronkan kembali ke PostgreSQL via PDO.
 * ============================================================ */

/** @return array<int,string> peta kategori_id => nama kategori */
function loadKategoriNamaMap(): array
{
    $map = [];
    foreach (getDb()->select('kategori', 'id,nama') as $row) {
        $map[(int) $row['id']] = (string) $row['nama'];
    }

    return $map;
}

/** @return array<int,array<string,mixed>> peta paket_id => baris paket */
function loadPaketMap(array $paketIds): array
{
    if ($paketIds === []) {
        return [];
    }

    $map = [];
    $rows = getDb()->select('paket', '*', ['id' => ['in', $paketIds]]);
    foreach ($rows as $row) {
        $map[(int) $row['id']] = $row;
    }

    return $map;
}

function loadLinkedListFromDb(): LinkedList
{
    $list = new LinkedList();
    $kategoriNama = loadKategoriNamaMap();

    $rows = getDb()->select(
        'paket',
        'id,nama,jumlah_portion,status,kategori_id',
        ['status' => 'aktif'],
        ['created_at.desc', 'id.desc']
    );

    foreach ($rows as $row) {
        $kategoriId = (int) $row['kategori_id'];
        $list->insertAkhir([
            'id' => (int) $row['id'],
            'nama' => (string) $row['nama'],
            'jumlah_portion' => (int) $row['jumlah_portion'],
            'status' => (string) $row['status'],
            'kategori_id' => $kategoriId,
            'kategori_nama' => $kategoriNama[$kategoriId] ?? '-',
        ]);
    }

    return $list;
}

/**
 * Stack riwayat Undo disimpan sebagai cermin di session agar tetap ada
 * setelah redirect (state PHP tidak persist antar request).
 */
function loadUndoStack(string $key = 'undo_stack_donatur'): Stack
{
    $stack = new Stack();
    $items = $_SESSION[$key] ?? [];

    if (is_array($items)) {
        foreach ($items as $item) {
            if (is_array($item)) {
                $stack->push($item);
            }
        }
    }

    return $stack;
}

function saveUndoStack(Stack $stack, string $key = 'undo_stack_donatur'): void
{
    // getAllFromTop() = TOP -> BOTTOM, dibalik agar saat dimuat ulang urutannya tetap.
    $_SESSION[$key] = array_reverse($stack->getAllFromTop());
}

/**
 * Queue klaim milik satu penerima (untuk Live Monitor di dashboard panti).
 */
function loadQueueForPenerima(int $penerimaId): Queue
{
    $queue = new Queue();

    $klaims = getDb()->select(
        'klaim',
        'id,paket_id,status,created_at',
        ['penerima_id' => $penerimaId, 'status' => 'menunggu'],
        ['created_at.asc', 'id.asc']
    );
    $paketIds = array_map(static function (array $k): int {
        return (int) $k['paket_id'];
    }, $klaims);
    $pakets = loadPaketMap($paketIds);

    foreach ($klaims as $row) {
        $paket = $pakets[(int) $row['paket_id']] ?? null;
        if ($paket === null) {
            continue;
        }
        $queue->enqueue([
            'id' => (int) $row['id'],
            'klaim_id' => (int) $row['id'],
            'paket_id' => (int) $row['paket_id'],
            'nama' => (string) $paket['nama'],
            'jumlah_portion' => (int) $paket['jumlah_portion'],
            'status' => (string) $row['status'],
            'created_at' => (string) $row['created_at'],
        ]);
    }

    return $queue;
}

/**
 * Queue pengiriman untuk relawan: SEMUA klaim berstatus menunggu,
 * diurutkan FIFO berdasarkan waktu klaim.
 */
function loadQueueForVolunteer(): Queue
{
    $queue = new Queue();

    $klaims = getDb()->select(
        'klaim',
        'id,paket_id,penerima_id,status,created_at',
        ['status' => 'menunggu'],
        ['created_at.asc', 'id.asc']
    );
    $paketIds = array_map(static function (array $k): int {
        return (int) $k['paket_id'];
    }, $klaims);
    $penerimaIds = array_map(static function (array $k): int {
        return (int) $k['penerima_id'];
    }, $klaims);
    $pakets = loadPaketMap($paketIds);

    $penerimaNama = [];
    if ($penerimaIds !== []) {
        foreach (getDb()->select('users', 'id,nama', ['id' => ['in', $penerimaIds]]) as $u) {
            $penerimaNama[(int) $u['id']] = (string) $u['nama'];
        }
    }

    foreach ($klaims as $row) {
        $paket = $pakets[(int) $row['paket_id']] ?? null;
        if ($paket === null) {
            continue;
        }
        $queue->enqueue([
            'id' => (int) $row['id'],
            'klaim_id' => (int) $row['id'],
            'paket_id' => (int) $row['paket_id'],
            'nama' => (string) $paket['nama'],
            'jumlah_portion' => (int) $paket['jumlah_portion'],
            'status' => (string) $row['status'],
            'penerima_nama' => $penerimaNama[(int) $row['penerima_id']] ?? '-',
            'created_at' => (string) $row['created_at'],
        ]);
    }

    return $queue;
}

function loadTreeFromDb(): Tree
{
    $db = getDb();

    $kategoris = $db->select('kategori', 'id,nama,parent_id', [], ['parent_id.asc', 'id.asc']);

    // Total porsi per kategori (paket aktif) dihitung di PHP,
    // menggantikan LEFT JOIN + GROUP BY versi SQL lama.
    $porsiPerKategori = [];
    foreach ($db->select('paket', 'kategori_id,jumlah_portion', ['status' => 'aktif']) as $paket) {
        $kategoriId = (int) $paket['kategori_id'];
        $porsiPerKategori[$kategoriId] = ($porsiPerKategori[$kategoriId] ?? 0) + (int) $paket['jumlah_portion'];
    }

    $rows = [];
    foreach ($kategoris as $kategori) {
        $rows[] = [
            'id' => (int) $kategori['id'],
            'nama' => (string) $kategori['nama'],
            'parent_id' => $kategori['parent_id'] !== null ? (int) $kategori['parent_id'] : null,
            'porsi' => $porsiPerKategori[(int) $kategori['id']] ?? 0,
        ];
    }

    $tree = new Tree();
    $tree->buildFromArray($rows);

    return $tree;
}

function loadGraphForVolunteer(): Graph
{
    $graph = new Graph();
    $graph->tambahVertex('donatur', 'Toko Roti Makmur', 'donatur');
    $graph->tambahVertex('posko', 'Posko Pengiriman 1', 'posko');
    $graph->tambahVertex('panti', 'Panti Harapan Sejahtera', 'panti');

    // Jarak jalan (km) — edge dua arah karena jalan bisa dilalui bolak-balik.
    $graph->tambahEdge('donatur', 'posko', 2.5);
    $graph->tambahEdge('posko', 'panti', 6.3);
    $graph->tambahEdge('donatur', 'panti', 8.8);

    return $graph;
}
