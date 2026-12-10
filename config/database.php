<?php
declare(strict_types=1);

// Tampilkan error hanya di lokal (atau bila APP_DEBUG=1); di Vercel kirim ke log.
$isVercel = getenv('VERCEL') !== false || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']);
$appDebug = (getenv('APP_DEBUG') ?: ($_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? '')) === '1';
ini_set('display_errors', (!$isVercel || $appDebug) ? '1' : '0');
ini_set('display_startup_errors', (!$isVercel || $appDebug) ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

/**
 * Koneksi database PostgreSQL (Neon) melalui PDO (pdo_pgsql).
 *
 * Kredensial dibaca dari environment variable (Vercel Environment Variables)
 * atau file .env lokal (lihat .env.example):
 *   DATABASE_URL (atau POSTGRES_URL bila dipasang lewat Vercel Marketplace Neon).
 */

class DatabaseException extends RuntimeException
{
}

final class PostgresClient
{
    /** @var PDO */
    private $pdo;

    /** @var string */
    private $displayTarget;

    public function __construct(PDO $pdo, string $displayTarget)
    {
        $this->pdo = $pdo;
        $this->displayTarget = $displayTarget;
    }

    public function url(): string
    {
        return $this->displayTarget;
    }

    /**
     * Ambil baris dari tabel.
     *
     * @param array<string,mixed> $filters col => nilai (eq) | ['in', [...]] | ['neq'|'gt'|'gte'|'lt'|'lte', v] | ['is', 'null']
     * @param string[]            $order   mis. ['created_at.desc', 'id.desc']
     * @return array<int,array<string,mixed>>
     */
    public function select(string $table, string $columns = '*', array $filters = [], array $order = [], ?int $limit = null): array
    {
        $sql = 'SELECT ' . $this->quoteColumns($columns) . ' FROM ' . $this->quoteIdentifier($table);
        $params = [];

        $where = $this->buildWhere($filters, $params);
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }

        if ($order !== []) {
            $sql .= ' ORDER BY ' . $this->buildOrder($order);
        }

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(0, $limit);
        }

        return $this->run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string,mixed> $filters
     * @param string[]            $order
     * @return array<string,mixed>|null
     */
    public function selectOne(string $table, string $columns = '*', array $filters = [], array $order = []): ?array
    {
        $rows = $this->select($table, $columns, $filters, $order, 1);

        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;
    }

    /**
     * INSERT satu baris, mengembalikan baris hasil insert (termasuk id).
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function insert(string $table, array $data): array
    {
        if ($data === []) {
            throw new DatabaseException('Data insert untuk tabel ' . $table . ' tidak boleh kosong.');
        }

        $cols = [];
        $placeholders = [];
        $params = [];

        foreach ($data as $col => $val) {
            $cols[] = $this->quoteIdentifier((string) $col);
            $placeholders[] = '?';
            $params[] = $val;
        }

        $sql = 'INSERT INTO ' . $this->quoteIdentifier($table)
            . ' (' . implode(', ', $cols) . ')'
            . ' VALUES (' . implode(', ', $placeholders) . ')'
            . ' RETURNING *';

        $row = $this->run($sql, $params)->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            throw new DatabaseException('Insert ke tabel ' . $table . ' tidak mengembalikan baris.');
        }

        return $row;
    }

    /**
     * UPSERT satu baris berdasarkan kolom unik/primary key (untuk session store).
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function upsert(string $table, array $data, string $onConflict = 'id'): array
    {
        if ($data === []) {
            throw new DatabaseException('Data upsert untuk tabel ' . $table . ' tidak boleh kosong.');
        }

        $cols = [];
        $placeholders = [];
        $updates = [];
        $params = [];

        foreach ($data as $col => $val) {
            $colName = (string) $col;
            $quoted = $this->quoteIdentifier($colName);
            $cols[] = $quoted;
            $placeholders[] = '?';
            $params[] = $val;

            if ($colName !== $onConflict) {
                $updates[] = $quoted . ' = EXCLUDED.' . $quoted;
            }
        }

        $conflictClause = $updates !== []
            ? 'DO UPDATE SET ' . implode(', ', $updates)
            : 'DO NOTHING';

        $sql = 'INSERT INTO ' . $this->quoteIdentifier($table)
            . ' (' . implode(', ', $cols) . ')'
            . ' VALUES (' . implode(', ', $placeholders) . ')'
            . ' ON CONFLICT (' . $this->quoteIdentifier($onConflict) . ') ' . $conflictClause
            . ' RETURNING *';

        $row = $this->run($sql, $params)->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : [];
    }

    /**
     * UPDATE baris yang cocok dengan filter. Mengembalikan baris terpengaruh.
     *
     * @param array<string,mixed> $filters
     * @param array<string,mixed> $data
     * @return array<int,array<string,mixed>>
     */
    public function update(string $table, array $filters, array $data): array
    {
        if ($data === []) {
            throw new DatabaseException('Data update untuk tabel ' . $table . ' tidak boleh kosong.');
        }
        if ($filters === []) {
            throw new DatabaseException('Filter update untuk tabel ' . $table . ' wajib diisi.');
        }

        $sets = [];
        $params = [];

        foreach ($data as $col => $val) {
            $sets[] = $this->quoteIdentifier((string) $col) . ' = ?';
            $params[] = $val;
        }

        $where = $this->buildWhere($filters, $params);
        $sql = 'UPDATE ' . $this->quoteIdentifier($table)
            . ' SET ' . implode(', ', $sets)
            . ' WHERE ' . $where
            . ' RETURNING *';

        return $this->run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * DELETE baris yang cocok dengan filter.
     *
     * @param array<string,mixed> $filters
     * @return array<int,array<string,mixed>>
     */
    public function delete(string $table, array $filters): array
    {
        if ($filters === []) {
            throw new DatabaseException('Filter delete untuk tabel ' . $table . ' wajib diisi.');
        }

        $params = [];
        $where = $this->buildWhere($filters, $params);
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($table)
            . ' WHERE ' . $where
            . ' RETURNING *';

        return $this->run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int,mixed> $params
     */
    private function run(string $sql, array $params): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt;
        } catch (PDOException $e) {
            throw new DatabaseException('PostgreSQL error: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function quoteIdentifier(string $name): string
    {
        $name = trim($name);
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new DatabaseException('Identifier SQL tidak valid: ' . $name);
        }

        return '"' . $name . '"';
    }

    private function quoteColumns(string $columns): string
    {
        $trimmed = trim($columns);
        if ($trimmed === '' || $trimmed === '*') {
            return '*';
        }

        $parts = [];
        foreach (explode(',', $trimmed) as $col) {
            $parts[] = $this->quoteIdentifier($col);
        }

        return implode(', ', $parts);
    }

    /**
     * @param array<string,mixed> $filters
     * @param array<int,mixed>    $params
     */
    private function buildWhere(array $filters, array &$params): string
    {
        if ($filters === []) {
            return '';
        }

        $opMap = [
            'eq' => '=',
            'neq' => '<>',
            'gt' => '>',
            'gte' => '>=',
            'lt' => '<',
            'lte' => '<=',
        ];

        $clauses = [];

        foreach ($filters as $column => $value) {
            $quoted = $this->quoteIdentifier((string) $column);

            if (is_array($value) && isset($value[0]) && is_string($value[0])) {
                $op = strtolower($value[0]);
                $operand = $value[1] ?? null;

                if ($op === 'in') {
                    $items = array_values((array) $operand);
                    if ($items === []) {
                        $clauses[] = '1 = 0';
                    } else {
                        $placeholders = implode(', ', array_fill(0, count($items), '?'));
                        $clauses[] = $quoted . ' IN (' . $placeholders . ')';
                        foreach ($items as $item) {
                            $params[] = $item;
                        }
                    }
                } elseif ($op === 'is') {
                    if ($operand === null || strtolower((string) $operand) === 'null') {
                        $clauses[] = $quoted . ' IS NULL';
                    } else {
                        throw new DatabaseException('Operand IS tidak didukung.');
                    }
                } elseif (isset($opMap[$op])) {
                    $clauses[] = $quoted . ' ' . $opMap[$op] . ' ?';
                    $params[] = $operand;
                } else {
                    throw new DatabaseException('Operator filter tidak dikenal: ' . $op);
                }
            } elseif ($value === null) {
                $clauses[] = $quoted . ' IS NULL';
            } else {
                $clauses[] = $quoted . ' = ?';
                $params[] = $value;
            }
        }

        return implode(' AND ', $clauses);
    }

    /**
     * @param string[] $order
     */
    private function buildOrder(array $order): string
    {
        $parts = [];
        foreach ($order as $spec) {
            $segments = explode('.', trim($spec), 2);
            $col = $this->quoteIdentifier($segments[0]);
            $dir = isset($segments[1]) ? strtoupper(trim($segments[1])) : 'ASC';
            if ($dir !== 'ASC' && $dir !== 'DESC') {
                throw new DatabaseException('Arah ORDER BY tidak valid: ' . $dir);
            }
            $parts[] = $col . ' ' . $dir;
        }

        return implode(', ', $parts);
    }
}

/**
 * Baca konfigurasi PostgreSQL (Neon) dari environment variable (Vercel) atau file .env lokal.
 *
 * @return array{url:string}
 */
function databaseConfig(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $envFile = dirname(__DIR__) . '/.env';
    $fileEnv = [];
    if (is_file($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$name, $val] = explode('=', $line, 2);
            $fileEnv[trim($name)] = trim(trim($val), "\"'");
        }
    }

    $read = static function (string $name) use ($fileEnv): string {
        $val = getenv($name);
        if ($val === false || $val === '') {
            $val = $_ENV[$name] ?? $_SERVER[$name] ?? $fileEnv[$name] ?? '';
        }

        return trim((string) $val);
    };

    $url = $read('DATABASE_URL');
    if ($url === '') {
        $url = $read('POSTGRES_URL');
    }

    $config = ['url' => $url];

    return $config;
}

function getDb(): PostgresClient
{
    static $client = null;

    if ($client !== null) {
        return $client;
    }

    if (!extension_loaded('pdo_pgsql')) {
        throw new DatabaseException(
            'Ekstensi PHP pdo_pgsql belum aktif. Di lokal aktifkan extension=pdo_pgsql pada php.ini.'
        );
    }

    $config = databaseConfig();
    $databaseUrl = $config['url'];

    if ($databaseUrl === '') {
        throw new DatabaseException(
            'Konfigurasi database belum lengkap. Isi DATABASE_URL (connection string Neon PostgreSQL) '
            . 'di Environment Variables Vercel atau file .env lokal (lihat .env.example).'
        );
    }

    $parts = parse_url($databaseUrl);
    if (!is_array($parts)) {
        throw new DatabaseException('Format DATABASE_URL tidak valid.');
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'postgres' && $scheme !== 'postgresql') {
        throw new DatabaseException('DATABASE_URL harus menggunakan skema postgresql:// atau postgres://.');
    }

    $host = (string) ($parts['host'] ?? '');
    $port = (int) ($parts['port'] ?? 5432);
    $dbname = ltrim((string) ($parts['path'] ?? ''), '/');
    $user = rawurldecode((string) ($parts['user'] ?? ''));
    $pass = rawurldecode((string) ($parts['pass'] ?? ''));

    if ($host === '' || $dbname === '') {
        throw new DatabaseException('DATABASE_URL tidak lengkap: host atau nama database kosong.');
    }

    $queryParams = [];
    if (isset($parts['query'])) {
        parse_str((string) $parts['query'], $queryParams);
    }

    $sslmode = isset($queryParams['sslmode']) && is_string($queryParams['sslmode']) && $queryParams['sslmode'] !== ''
        ? $queryParams['sslmode']
        : (strpos($host, 'neon.tech') !== false ? 'require' : 'prefer');

    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $host, $port, $dbname, $sslmode);

    if (isset($queryParams['channel_binding']) && is_string($queryParams['channel_binding']) && $queryParams['channel_binding'] !== '') {
        $cb = strtolower(trim($queryParams['channel_binding']));
        // PgBouncer pooler Neon tidak selalu mengirim SCRAM-SHA-256-PLUS ke libpq;
        // pakai 'prefer' agar tetap terenkripsi (sslmode=require) tanpa gagal handshake.
        if ($cb === 'require' && strpos($host, '-pooler.') !== false) {
            $cb = 'prefer';
        }
        $dsn .= ';channel_binding=' . $cb;
    }
    $options = isset($queryParams['options']) && is_string($queryParams['options'])
        ? trim($queryParams['options'])
        : '';

    // libpq < 14 (seperti pada container AlmaLinux 9 vercel-php) belum mengirim TLS SNI,
    // sehingga Neon memerlukan parameter options=endpoint=<segmen-pertama-host>.
    if (strpos($host, 'neon.tech') !== false && strpos($options, 'endpoint=') === false) {
        $endpointId = explode('.', $host, 2)[0];
        if (strpos($endpointId, 'ep-') === 0) {
            $options = trim($options . ' endpoint=' . $endpointId);
        }
    }

    if ($options !== '') {
        $dsn .= ';options=' . $options;
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Emulate prepares mencegah konflik prepared statement pada Neon PgBouncer transaction pooler.
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::ATTR_TIMEOUT => 15,
        ]);
    } catch (PDOException $e) {
        throw new DatabaseException('Gagal terhubung ke PostgreSQL (Neon): ' . $e->getMessage(), (int) $e->getCode(), $e);
    }

    $client = new PostgresClient($pdo, $host . ':' . $port . '/' . $dbname);

    return $client;
}
