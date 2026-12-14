<?php
declare(strict_types=1);

function getEnvConfigValue(array $keys): string
{
    foreach ($keys as $key) {
        $raw = getenv($key);
        if ($raw === false || $raw === '') {
            $raw = $_ENV[$key] ?? $_SERVER[$key] ?? '';
        }
        $val = trim((string)$raw);
        if ($val !== '') {
            return trim($val, "'");
        }
    }
    return '';
}

function buildPgsqlDsnAndAuth(): ?array
{
    $url = getEnvConfigValue(['DATABASE_URL', 'NEON_DATABASE_URL', 'POSTGRES_URL']);

    if ($url !== '') {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            throw new RuntimeException('Invalid PostgreSQL connection URL in environment.');
        }

        $host = (string)$parts['host'];
        $port = isset($parts['port']) ? (int)$parts['port'] : 5432;
        $dbName = isset($parts['path']) ? ltrim((string)$parts['path'], '/') : '';
        $user = isset($parts['user']) ? urldecode((string)$parts['user']) : '';
        $pass = isset($parts['pass']) ? urldecode((string)$parts['pass']) : '';

        $sslMode = 'require';
        if (!empty($parts['query'])) {
            parse_str((string)$parts['query'], $queryParams);
            if (!empty($queryParams['sslmode'])) {
                $sslMode = (string)$queryParams['sslmode'];
            }
        }

        if ($dbName === '') {
            throw new RuntimeException('PostgreSQL database name is missing in DATABASE_URL.');
        }

        return [
            'dsn'  => "pgsql:host={$host};port={$port};dbname={$dbName};sslmode={$sslMode}",
            'user' => $user,
            'pass' => $pass,
        ];
    }

    $host = getEnvConfigValue(['PGHOST', 'DB_HOST']);
    if ($host === '') {
        return null;
    }

    $port = (int)(getEnvConfigValue(['PGPORT', 'DB_PORT']) ?: '5432');
    $dbName = getEnvConfigValue(['PGDATABASE', 'DB_NAME']);
    $user = getEnvConfigValue(['PGUSER', 'DB_USER']);
    $pass = getEnvConfigValue(['PGPASSWORD', 'DB_PASS']);
    $sslMode = getEnvConfigValue(['PGSSLMODE', 'DB_SSLMODE']) ?: 'require';

    if ($dbName === '') {
        throw new RuntimeException('PostgreSQL database name is missing.');
    }

    return [
        'dsn'  => "pgsql:host={$host};port={$port};dbname={$dbName};sslmode={$sslMode}",
        'user' => $user,
        'pass' => $pass,
    ];
}

function resolveBingoDbPath(): string
{
    $candidates = [];

    $envPath = getEnvConfigValue(['BINGO_DB_PATH']);
    if ($envPath !== '') {
        $candidates[] = $envPath;
    }

    if (is_dir('/var/data')) {
        $candidates[] = '/var/data/smart_bingo.sqlite';
    }

    if (is_dir('/tmp')) {
        $candidates[] = '/tmp/smart_bingo.sqlite';
    }

    $candidates[] = __DIR__ . '/smart_bingo.sqlite';

    $chosenPath = '';
    foreach ($candidates as $candidate) {
        $dir = dirname($candidate);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            $chosenPath = $candidate;
            break;
        }
    }

    if ($chosenPath === '') {
        $chosenPath = __DIR__ . '/smart_bingo.sqlite';
    }

    $tmpDb = '/tmp/smart_bingo.sqlite';
    if ($chosenPath !== $tmpDb && is_file($tmpDb) && !is_file($chosenPath)) {
        @copy($tmpDb, $chosenPath);
    }

    return $chosenPath;
}

function ensureBingoSchema(PDO $pdo, bool $isPgsql): void
{
    if ($isPgsql) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS players (
                telegram_id TEXT PRIMARY KEY,
                chat_id     TEXT DEFAULT '',
                first_name  TEXT NOT NULL DEFAULT 'Player',
                username    TEXT DEFAULT '',
                phone       TEXT DEFAULT '',
                balance     DOUBLE PRECISION NOT NULL DEFAULT 0.0,
                created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rooms (
                id                  SERIAL PRIMARY KEY,
                game_code           TEXT,
                stake               DOUBLE PRECISION NOT NULL DEFAULT 10,
                status              TEXT NOT NULL DEFAULT 'waiting',
                created_at          BIGINT,
                starts_at           BIGINT,
                started_at          BIGINT,
                draw_pool_json      TEXT,
                called_numbers_json TEXT DEFAULT '[]',
                winners_json        TEXT DEFAULT '[]'
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS room_players (
                id            SERIAL PRIMARY KEY,
                room_id       INTEGER NOT NULL,
                telegram_id   TEXT NOT NULL,
                first_name    TEXT DEFAULT 'Player',
                player_number INTEGER NOT NULL,
                stake_paid    DOUBLE PRECISION DEFAULT 0,
                created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS balance_ledger (
                id             SERIAL PRIMARY KEY,
                telegram_id    TEXT NOT NULL,
                room_id        INTEGER,
                type           TEXT NOT NULL,
                amount         DOUBLE PRECISION NOT NULL,
                balance_before DOUBLE PRECISION NOT NULL,
                balance_after  DOUBLE PRECISION NOT NULL,
                note           TEXT DEFAULT '',
                created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS game_winners (
                id          SERIAL PRIMARY KEY,
                room_id     INTEGER NOT NULL,
                telegram_id TEXT NOT NULL,
                winner_name TEXT DEFAULT 'Player',
                prize       DOUBLE PRECISION NOT NULL DEFAULT 0,
                created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS withdrawals (
                id          SERIAL PRIMARY KEY,
                telegram_id TEXT NOT NULL,
                amount      DOUBLE PRECISION NOT NULL,
                method      TEXT NOT NULL,
                account     TEXT NOT NULL,
                status      TEXT NOT NULL DEFAULT 'pending',
                created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS players (
            telegram_id TEXT PRIMARY KEY,
            chat_id     TEXT DEFAULT '',
            first_name  TEXT NOT NULL DEFAULT 'Player',
            username    TEXT DEFAULT '',
            phone       TEXT DEFAULT '',
            balance     REAL NOT NULL DEFAULT 0.0,
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rooms (
            id                  INTEGER PRIMARY KEY AUTOINCREMENT,
            game_code           TEXT,
            stake               REAL NOT NULL DEFAULT 10,
            status              TEXT NOT NULL DEFAULT 'waiting',
            created_at          INTEGER,
            starts_at           INTEGER,
            started_at          INTEGER,
            draw_pool_json      TEXT,
            called_numbers_json TEXT DEFAULT '[]',
            winners_json        TEXT DEFAULT '[]'
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS room_players (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            room_id       INTEGER NOT NULL,
            telegram_id   TEXT NOT NULL,
            first_name    TEXT DEFAULT 'Player',
            player_number INTEGER NOT NULL,
            stake_paid    REAL DEFAULT 0,
            created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS balance_ledger (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            telegram_id    TEXT NOT NULL,
            room_id        INTEGER,
            type           TEXT NOT NULL,
            amount         REAL NOT NULL,
            balance_before REAL NOT NULL,
            balance_after  REAL NOT NULL,
            note           TEXT DEFAULT '',
            created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS game_winners (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            room_id     INTEGER NOT NULL,
            telegram_id TEXT NOT NULL,
            winner_name TEXT DEFAULT 'Player',
            prize       REAL NOT NULL DEFAULT 0,
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS withdrawals (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            telegram_id TEXT NOT NULL,
            amount      REAL NOT NULL,
            method      TEXT NOT NULL,
            account     TEXT NOT NULL,
            status      TEXT NOT NULL DEFAULT 'pending',
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");
}

function getBingoPdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pgConfig = buildPgsqlDsnAndAuth();
    if ($pgConfig !== null) {
        $pdo = new PDO($pgConfig['dsn'], $pgConfig['user'], $pgConfig['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        ensureBingoSchema($pdo, true);
        return $pdo;
    }

    $dbPath = resolveBingoDbPath();

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // --- OPTIMIZED SQLITE SETTINGS TO PREVENT TIMEOUTS ---
    $pdo->exec("PRAGMA journal_mode = WAL;"); // Write-Ahead Logging allows concurrent readers/writers
    $pdo->exec("PRAGMA synchronous = NORMAL;"); // Faster writes without risking corruption
    $pdo->exec("PRAGMA busy_timeout = 10000;"); // Wait up to 10 seconds if DB is locked (was 5)
    $pdo->exec("PRAGMA temp_store = MEMORY;"); // Keep temp tables in memory

    ensureBingoSchema($pdo, false);

    return $pdo;
}

function getDb(): PDO
{
    return getBingoPdo();
}

function registerOrGetUser(int $telegramId, int $chatId, string $firstName, string $username = ''): array
{
    $pdo = getBingoPdo();
    $tid = (string)$telegramId;
    $cid = (string)$chatId;
    $now = gmdate('Y-m-d H:i:s');

    $stmt = $pdo->prepare("SELECT * FROM players WHERE telegram_id = :tid LIMIT 1");
    $stmt->execute([':tid' => $tid]);
    $existing = $stmt->fetch();

    if ($existing) {
        $upd = $pdo->prepare("
            UPDATE players
            SET chat_id = :cid,
                first_name = :fname,
                username = :uname,
                updated_at = :now
            WHERE telegram_id = :tid
        ");
        $upd->execute([
            ':cid'   => $cid,
            ':fname' => $firstName !== '' ? $firstName : $existing['first_name'],
            ':uname' => $username,
            ':now'   => $now,
            ':tid'   => $tid,
        ]);
    } else {
        $ins = $pdo->prepare("
            INSERT INTO players (telegram_id, chat_id, first_name, username, phone, balance, created_at, updated_at)
            VALUES (:tid, :cid, :fname, :uname, '', 0.0, :now, :now)
        ");
        $ins->execute([
            ':tid'   => $tid,
            ':cid'   => $cid,
            ':fname' => $firstName !== '' ? $firstName : 'Player',
            ':uname' => $username,
            ':now'   => $now,
        ]);
    }

    $stmt->execute([':tid' => $tid]);
    return $stmt->fetch() ?: [];
}
