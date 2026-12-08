<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function isPgsql(PDO $pdo): bool {
    return strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'pgsql';
}

function getColumnNames(PDO $pdo, string $table): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return [];
    }
    if (isPgsql($pdo)) {
        $stmt = $pdo->prepare("
            SELECT column_name
            FROM information_schema.columns
            WHERE table_schema = 'public' AND table_name = ?
        ");
        $stmt->execute([$table]);
        return array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }
    $stmt = $pdo->query("PRAGMA table_info({$table})");
    $cols = [];
    foreach (($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : []) as $row) {
        if (!empty($row['name'])) {
            $cols[] = strtolower((string)$row['name']);
        }
    }
    return $cols;
}

function tableExists(PDO $pdo, string $table): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return false;
    }
    if (isPgsql($pdo)) {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM information_schema.tables
            WHERE table_schema = 'public' AND table_name = ?
            LIMIT 1
        ");
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }
    $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ? LIMIT 1");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

function normalizeIdForColumn(PDO $pdo, string $table, string $column, string $rawId) {
    $clean = trim($rawId);
    if ($clean === '') {
        return $clean;
    }
    if (isPgsql($pdo) && preg_match('/^[a-zA-Z0-9_]+$/', $table) && preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        $stmt = $pdo->prepare("
            SELECT data_type
            FROM information_schema.columns
            WHERE table_schema = 'public' AND table_name = ? AND column_name = ?
            LIMIT 1
        ");
        $stmt->execute([$table, $column]);
        $dtype = strtolower((string)$stmt->fetchColumn());
        if (in_array($dtype, ['bigint', 'integer', 'smallint', 'numeric', 'decimal'], true) && preg_match('/^-?\d+$/', $clean)) {
            return (int)$clean;
        }
    }
    return $clean;
}

function resetAbortedTransaction(?PDO $pdo): void {
    if (!$pdo) {
        return;
    }
    try {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } catch (Throwable $_) {
        // Ignore rollback errors on already aborted state
    }
}

function ensureGameSchema(PDO $pdo): void {
    $tsType = 'TEXT';
    $idCol  = isPgsql($pdo) ? 'BIGSERIAL PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bingo_rooms (
            id {$idCol},
            room_code VARCHAR(32) UNIQUE NOT NULL,
            stake INTEGER NOT NULL DEFAULT 10,
            status VARCHAR(24) NOT NULL DEFAULT 'waiting',
            lobby_started_at {$tsType},
            lobby_duration INTEGER NOT NULL DEFAULT 15,
            started_at {$tsType},
            ended_at {$tsType},
            draw_interval INTEGER NOT NULL DEFAULT 3,
            draw_pool_json TEXT NOT NULL,
            called_numbers_json TEXT NOT NULL,
            winners_json TEXT,
            created_at {$tsType} NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bingo_room_players (
            id {$idCol},
            room_id BIGINT NOT NULL,
            telegram_id VARCHAR(64) NOT NULL,
            player_name VARCHAR(128) NOT NULL DEFAULT 'Player',
            cartela_number INTEGER NOT NULL,
            stake INTEGER NOT NULL DEFAULT 10,
            created_at {$tsType} NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS game_winners (
            id {$idCol},
            room_id BIGINT NOT NULL,
            telegram_id VARCHAR(64) NOT NULL,
            player_name VARCHAR(128) NOT NULL DEFAULT 'Player',
            cartela_number INTEGER NOT NULL,
            winning_line_json TEXT NOT NULL,
            prize_amount NUMERIC(12,2) NOT NULL DEFAULT 0.00,
            created_at {$tsType} NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS balance_ledger (
            id {$idCol},
            telegram_id VARCHAR(64) NOT NULL,
            room_id BIGINT,
            type VARCHAR(32) NOT NULL,
            amount NUMERIC(12,2) NOT NULL,
            balance_before NUMERIC(12,2) NOT NULL,
            balance_after NUMERIC(12,2) NOT NULL,
            note VARCHAR(255),
            created_at {$tsType} NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS withdrawals (
            id {$idCol},
            telegram_id VARCHAR(64) NOT NULL,
            amount NUMERIC(12,2) NOT NULL,
            method VARCHAR(32) NOT NULL,
            account_info VARCHAR(128) NOT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'pending',
            created_at {$tsType} NOT NULL
        )
    ");
}

function ensurePlayerRow(PDO $pdo, string $telegramId, string $firstName = 'Player', string $username = '', string $referrerId = ''): array {
    $cleanId = trim($telegramId);
    $cleanName = trim($firstName) !== '' ? trim($firstName) : 'Player';
    $cleanUser = trim($username);
    $now = gmdate('Y-m-d H:i:s');
    $cols = getColumnNames($pdo, 'players');

    $stmt = $pdo->prepare("SELECT * FROM players WHERE CAST(telegram_id AS TEXT) = ? LIMIT 1");
    $stmt->execute([$cleanId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $insertCols = [];
        $placeholders = [];
        $params = [];

        if (in_array('telegram_id', $cols, true)) {
            $insertCols[] = 'telegram_id';
            $placeholders[] = '?';
            $params[] = normalizeIdForColumn($pdo, 'players', 'telegram_id', $cleanId);
        }
        if (in_array('chat_id', $cols, true)) {
            $insertCols[] = 'chat_id';
            $placeholders[] = '?';
            $params[] = normalizeIdForColumn($pdo, 'players', 'chat_id', $cleanId);
        }
        if (in_array('first_name', $cols, true)) {
            $insertCols[] = 'first_name';
            $placeholders[] = '?';
            $params[] = $cleanName;
        }
        if (in_array('username', $cols, true)) {
            $insertCols[] = 'username';
            $placeholders[] = '?';
            $params[] = $cleanUser !== '' ? $cleanUser : null;
        }
        if (in_array('balance', $cols, true)) {
            $insertCols[] = 'balance';
            $placeholders[] = '?';
            $params[] = 0.00;
        }
        if (in_array('referred_by', $cols, true)) {
            $insertCols[] = 'referred_by';
            $placeholders[] = '?';
            $params[] = ($referrerId !== '' && $referrerId !== $cleanId) ? $referrerId : null;
        }
        if (in_array('created_at', $cols, true)) {
            $insertCols[] = 'created_at';
            $placeholders[] = '?';
            $params[] = $now;
        }
        if (in_array('updated_at', $cols, true)) {
            $insertCols[] = 'updated_at';
            $placeholders[] = '?';
            $params[] = $now;
        }

        if (!empty($insertCols)) {
            $sql = "INSERT INTO players (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $pdo->prepare($sql)->execute($params);
        }

        $stmt = $pdo->prepare("SELECT * FROM players WHERE CAST(telegram_id AS TEXT) = ? LIMIT 1");
        $stmt->execute([$cleanId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'telegram_id' => $cleanId,
            'first_name'  => $cleanName,
            'balance'     => 0.00,
        ];
    } else {
        $updates = [];
        $params = [];
        if (in_array('first_name', $cols, true) && $cleanName !== 'Player' && trim((string)($row['first_name'] ?? '')) !== $cleanName) {
            $updates[] = "first_name = ?";
            $params[] = $cleanName;
        }
        if (in_array('username', $cols, true) && $cleanUser !== '' && trim((string)($row['username'] ?? '')) !== $cleanUser) {
            $updates[] = "username = ?";
            $params[] = $cleanUser;
        }
        if (in_array('chat_id', $cols, true) && trim((string)($row['chat_id'] ?? '')) === '') {
            $updates[] = "chat_id = ?";
            $params[] = normalizeIdForColumn($pdo, 'players', 'chat_id', $cleanId);
        }
        if (in_array('updated_at', $cols, true)) {
            $updates[] = "updated_at = ?";
            $params[] = $now;
        }
        if (!empty($updates)) {
            $params[] = $row['telegram_id'];
            $pdo->prepare("UPDATE players SET " . implode(', ', $updates) . " WHERE telegram_id = ?")->execute($params);
        }
    }

    return $row;
}

function generateCartelaBoard(int $cartelaNumber): array {
    $seed = ($cartelaNumber * 2654435761) & 0x7fffffff;
    if ($seed === 0) {
        $seed = 1;
    }
    $randInt = static function (int $maxExclusive) use (&$seed): int {
        $seed = ($seed * 1103515245 + 12345) & 0x7fffffff;
        return $seed % $maxExclusive;
    };

    $ranges = [[1, 15], [16, 30], [31, 45], [46, 60], [61, 75]];
    $cols = [];
    foreach ($ranges as [$min, $max]) {
        $pool = range($min, $max);
        for ($i = count($pool) - 1; $i > 0; $i--) {
            $j = $randInt($i + 1);
            $tmp = $pool[$i];
            $pool[$i] = $pool[$j];
            $pool[$j] = $tmp;
        }
        $cols[] = array_slice($pool, 0, 5);
    }

    $board = [];
    for ($r = 0; $r < 5; $r++) {
        for ($c = 0; $c < 5; $c++) {
            $board[] = ($r === 2 && $c === 2) ? 0 : (int)$cols[$c][$r];
        }
    }
    return $board;
}

function winningLinePatterns(): array {
    return [
        [0,1,2,3,4], [5,6,7,8,9], [10,11,12,13,14], [15,16,17,18,19], [20,21,22,23,24],
        [0,5,10,15,20], [1,6,11,16,21], [2,7,12,17,22], [3,8,13,18,23], [4,9,14,19,24],
        [0,6,12,18,24], [4,8,12,16,20],
        [0,4,20,24],
    ];
}

function findWinningLine(array $board, array $calledSet): ?array {
    if (count($board) !== 25) {
        return null;
    }
    foreach (winningLinePatterns() as $line) {
        $allHit = true;
        foreach ($line as $idx) {
            if ($idx === 12) {
                continue;
            }
            $val = (int)($board[$idx] ?? -1);
            if (!isset($calledSet[$val])) {
                $allHit = false;
                break;
            }
        }
        if ($allHit) {
            return $line;
        }
    }
    return null;
}

function createDrawPool(): array {
    $pool = range(1, 75);
    shuffle($pool);
    return array_values(array_map('intval', $pool));
}

function generateRoomCode(int $stake): string {
    $suffix = strtolower(substr(bin2hex(random_bytes(3)), 0, 5));
    return "s{$stake}_{$suffix}";
}

function parseTimestampUtc(?string $ts): int {
    if (!$ts) {
        return 0;
    }
    $t = strtotime($ts . (str_ends_with(strtoupper($ts), 'Z') ? '' : ' UTC'));
    return $t ?: 0;
}

function getRoomPlayerEntries(PDO $pdo, int $roomId): array {
    $stmt = $pdo->prepare("
        SELECT id, room_id, telegram_id, player_name, cartela_number, stake, created_at
        FROM bingo_room_players
        WHERE room_id = ?
        ORDER BY id ASC
    ");
    $stmt->execute([$roomId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function getTakenCartelas(PDO $pdo, int $roomId): array {
    $entries = getRoomPlayerEntries($pdo, $roomId);
    $taken = [];
    foreach ($entries as $e) {
        $n = (int)($e['cartela_number'] ?? 0);
        if ($n > 0 && !in_array($n, $taken, true)) {
            $taken[] = $n;
        }
    }
    sort($taken);
    return $taken;
}

function computeDerashPool(array $entries, int $defaultStake): float {
    $gross = 0.0;
    foreach ($entries as $e) {
        $s = (int)($e['stake'] ?? 0);
        $gross += ($s > 0 ? $s : $defaultStake);
    }
    return round($gross * 0.80, 2);
}

function finalizeRoomWinners(PDO $pdo, array $room, array $entries, array $called): array {
    $roomId = (int)$room['id'];
    $stake = (int)($room['stake'] ?? 10);
    $now = gmdate('Y-m-d H:i:s');
    $calledSet = array_flip(array_map('intval', $called));

    $existingStmt = $pdo->prepare("
        SELECT telegram_id, player_name, cartela_number, winning_line_json, prize_amount
        FROM game_winners
        WHERE room_id = ?
        ORDER BY id ASC
    ");
    $existingStmt->execute([$roomId]);
    $existingRows = $existingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    if (!empty($existingRows)) {
        $winnersOut = [];
        foreach ($existingRows as $er) {
            $cNum = (int)$er['cartela_number'];
            $winnersOut[] = [
                'telegram_id'    => (string)$er['telegram_id'],
                'name'           => (string)$er['player_name'],
                'cartela_number' => $cNum,
                'winning_line'   => json_decode((string)$er['winning_line_json'], true) ?: [],
                'board'          => generateCartelaBoard($cNum),
                'prize'          => round((float)$er['prize_amount'], 2),
            ];
        }
        return $winnersOut;
    }

    $matched = [];
    foreach ($entries as $e) {
        $cNum = (int)($e['cartela_number'] ?? 0);
        if ($cNum <= 0) {
            continue;
        }
        $board = generateCartelaBoard($cNum);
        $line = findWinningLine($board, $calledSet);
        if ($line !== null) {
            $matched[] = [
                'telegram_id'    => (string)$e['telegram_id'],
                'name'           => trim((string)($e['player_name'] ?? 'Player')) ?: 'Player',
                'cartela_number' => $cNum,
                'winning_line'   => $line,
                'board'          => $board,
            ];
            if (count($matched) >= 2) {
                break;
            }
        }
    }

    $derash = computeDerashPool($entries, $stake);
    $winnersOut = [];

    if (!empty($matched)) {
        $share = round($derash / count($matched), 2);
        foreach ($matched as $w) {
            $tid = $w['telegram_id'];
            $pRow = ensurePlayerRow($pdo, $tid, $w['name']);
            $before = round((float)($pRow['balance'] ?? 0.0), 2);
            $after = round($before + $share, 2);

            $pdo->prepare("UPDATE players SET balance = ?, updated_at = ? WHERE CAST(telegram_id AS TEXT) = ?")
                ->execute([$after, $now, $tid]);

            if (tableExists($pdo, 'balance_ledger')) {
                $pdo->prepare("
                    INSERT INTO balance_ledger (telegram_id, room_id, type, amount, balance_before, balance_after, note, created_at)
                    VALUES (?, ?, 'win', ?, ?, ?, ?, ?)
                ")->execute([
                    $tid,
                    $roomId,
                    $share,
                    $before,
                    $after,
                    "Bingo win on cartela #{$w['cartela_number']}",
                    $now,
                ]);
            }

            $pdo->prepare("
                INSERT INTO game_winners (room_id, telegram_id, player_name, cartela_number, winning_line_json, prize_amount, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $roomId,
                $tid,
                $w['name'],
                $w['cartela_number'],
                json_encode($w['winning_line']),
                $share,
                $now,
            ]);

            $winnersOut[] = [
                'telegram_id'    => $tid,
                'name'           => $w['name'],
                'cartela_number' => $w['cartela_number'],
                'winning_line'   => $w['winning_line'],
                'board'          => $w['board'],
                'prize'          => $share,
            ];
        }
    }

    $pdo->prepare("
        UPDATE bingo_rooms
        SET status = 'finished', ended_at = ?, called_numbers_json = ?, winners_json = ?
        WHERE id = ?
    ")->execute([
        $now,
        json_encode(array_values($called)),
        json_encode($winnersOut),
        $roomId,
    ]);

    return $winnersOut;
}

function syncRoomLifecycle(PDO $pdo, array $room): array {
    $status = strtolower((string)($room['status'] ?? 'waiting'));
    $roomId = (int)$room['id'];
    $stake = (int)($room['stake'] ?? 10);
    $nowTs = time();
    $nowStr = gmdate('Y-m-d H:i:s', $nowTs);

    $pool = json_decode((string)($room['draw_pool_json'] ?? '[]'), true);
    if (!is_array($pool) || count($pool) < 75) {
        $pool = createDrawPool();
    }
    $called = json_decode((string)($room['called_numbers_json'] ?? '[]'), true);
    if (!is_array($called)) {
        $called = [];
    }
    $called = array_values(array_map('intval', $called));

    $entries = getRoomPlayerEntries($pdo, $roomId);
    $lobbyDuration = max(5, (int)($room['lobby_duration'] ?? 15));
    $drawInterval = max(1, (int)($room['draw_interval'] ?? 3));

    if ($status === 'waiting') {
        $lobbyStartedTs = parseTimestampUtc($room['lobby_started_at'] ?? null);
        if ($lobbyStartedTs <= 0 && !empty($entries)) {
            $lobbyStartedTs = $nowTs;
            $pdo->prepare("UPDATE bingo_rooms SET lobby_started_at = ? WHERE id = ?")
                ->execute([$nowStr, $roomId]);
            $room['lobby_started_at'] = $nowStr;
        }

        $elapsedLobby = $lobbyStartedTs > 0 ? max(0, $nowTs - $lobbyStartedTs) : 0;
        if (!empty($entries) && $elapsedLobby >= $lobbyDuration) {
            $startedAtStr = gmdate('Y-m-d H:i:s', $lobbyStartedTs + $lobbyDuration);
            $pdo->prepare("
                UPDATE bingo_rooms
                SET status = 'active', started_at = ?, draw_pool_json = ?
                WHERE id = ?
            ")->execute([$startedAtStr, json_encode($pool), $roomId]);
            $room['status'] = 'active';
            $room['started_at'] = $startedAtStr;
            $room['draw_pool_json'] = json_encode($pool);
            $status = 'active';
        }
    }

    if ($status === 'active') {
        $startedTs = parseTimestampUtc($room['started_at'] ?? null);
        if ($startedTs <= 0) {
            $startedTs = $nowTs;
            $pdo->prepare("UPDATE bingo_rooms SET started_at = ? WHERE id = ?")
                ->execute([$nowStr, $roomId]);
            $room['started_at'] = $nowStr;
        }

        $elapsed = max(0, $nowTs - $startedTs);
        $targetCalls = min(75, (int)floor($elapsed / $drawInterval) + 1);

        $drawnSoFar = $called;
        $winningLineFound = false;

        while (count($drawnSoFar) < $targetCalls && !$winningLineFound) {
            $nextNum = $pool[count($drawnSoFar)] ?? null;
            if ($nextNum === null) {
                break;
            }
            $drawnSoFar[] = (int)$nextNum;

            $stepSet = array_flip($drawnSoFar);
            foreach ($entries as $e) {
                $cNum = (int)($e['cartela_number'] ?? 0);
                if ($cNum <= 0) {
                    continue;
                }
                if (findWinningLine(generateCartelaBoard($cNum), $stepSet) !== null) {
                    $winningLineFound = true;
                    break;
                }
            }
        }

        if ($drawnSoFar !== $called) {
            $called = $drawnSoFar;
            $pdo->prepare("UPDATE bingo_rooms SET called_numbers_json = ? WHERE id = ?")
                ->execute([json_encode($called), $roomId]);
            $room['called_numbers_json'] = json_encode($called);
        }

        if ($winningLineFound || count($called) >= 75) {
            $winners = finalizeRoomWinners($pdo, $room, $entries, $called);
            $room['status'] = 'finished';
            $room['winners_json'] = json_encode($winners);
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM bingo_rooms WHERE id = ? LIMIT 1");
    $stmt->execute([$roomId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: $room;
}

function formatRoomPayload(PDO $pdo, array $room, int $fallbackStake = 10): array {
    $room = syncRoomLifecycle($pdo, $room);
    $roomId = (int)$room['id'];
    $stake = (int)($room['stake'] ?? $fallbackStake);
    $entries = getRoomPlayerEntries($pdo, $roomId);
    $taken = getTakenCartelas($pdo, $roomId);
    $derash = computeDerashPool($entries, $stake);
    $called = json_decode((string)($room['called_numbers_json'] ?? '[]'), true);
    if (!is_array($called)) {
        $called = [];
    }
    $called = array_values(array_map('intval', $called));

    $winners = json_decode((string)($room['winners_json'] ?? '[]'), true);
    if (!is_array($winners)) {
        $winners = [];
    }

    $lobbyDuration = max(5, (int)($room['lobby_duration'] ?? 15));
    $lobbyStartedTs = parseTimestampUtc($room['lobby_started_at'] ?? null);
    $secondsLeft = $lobbyStartedTs > 0
        ? max(0, $lobbyDuration - max(0, time() - $lobbyStartedTs))
        : $lobbyDuration;

    $uniquePlayers = [];
    foreach ($entries as $e) {
        $uniquePlayers[(string)$e['telegram_id']] = true;
    }

    return [
        'room_id'            => $roomId,
        'game_code'          => (string)($room['room_code'] ?? ''),
        'stake'              => $stake,
        'status'             => (string)($room['status'] ?? 'waiting'),
        'lobby_seconds_left' => $secondsLeft,
        'players_count'      => max(1, count($uniquePlayers)),
        'cartelas_count'     => count($entries),
        'taken_cartelas'     => $taken,
        'derash'             => $derash,
        'called_numbers'     => $called,
        'calls_count'        => count($called),
        'winners'            => $winners,
    ];
}

function findOrCreateWaitingRoom(PDO $pdo, int $stake): array {
    $stmt = $pdo->prepare("
        SELECT *
        FROM bingo_rooms
        WHERE stake = ? AND status = 'waiting'
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$stake]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($room) {
        return syncRoomLifecycle($pdo, $room);
    }

    $now = gmdate('Y-m-d H:i:s');
    $code = generateRoomCode($stake);
    $poolJson = json_encode(createDrawPool());
    $calledJson = json_encode([]);

    $pdo->prepare("
        INSERT INTO bingo_rooms (
            room_code, stake, status, lobby_started_at, lobby_duration,
            started_at, ended_at, draw_interval, draw_pool_json, called_numbers_json, winners_json, created_at
        ) VALUES (?, ?, 'waiting', NULL, 15, NULL, NULL, 3, ?, ?, NULL, ?)
    ")->execute([$code, $stake, $poolJson, $calledJson, $now]);

    $id = (int)$pdo->lastInsertId();
    if ($id > 0) {
        $q = $pdo->prepare("SELECT * FROM bingo_rooms WHERE id = ? LIMIT 1");
        $q->execute([$id]);
        $created = $q->fetch(PDO::FETCH_ASSOC);
        if ($created) {
            return $created;
        }
    }

    $q = $pdo->prepare("SELECT * FROM bingo_rooms WHERE room_code = ? LIMIT 1");
    $q->execute([$code]);
    return $q->fetch(PDO::FETCH_ASSOC) ?: [];
}

function findActiveRoomForStake(PDO $pdo, int $stake): ?array {
    $stmt = $pdo->prepare("
        SELECT *
        FROM bingo_rooms
        WHERE stake = ? AND status = 'active'
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$stake]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$room) {
        return null;
    }
    $synced = syncRoomLifecycle($pdo, $room);
    return (($synced['status'] ?? '') === 'active') ? $synced : null;
}

try {
    $pdo = getBingoPdo();
    resetAbortedTransaction($pdo);
    ensureGameSchema($pdo);

    $action = trim((string)($_POST['action'] ?? $_GET['action'] ?? ''));

    if ($action === 'get_balance') {
        $tgId = trim((string)($_GET['telegram_id'] ?? $_POST['telegram_id'] ?? ''));
        $firstName = trim((string)($_GET['first_name'] ?? $_POST['first_name'] ?? 'Player'));
        $username = trim((string)($_GET['username'] ?? $_POST['username'] ?? ''));
        $referrerId = trim((string)($_GET['referrer_id'] ?? $_POST['referrer_id'] ?? ''));

        if ($tgId === '') {
            echo json_encode(['success' => false, 'error' => 'Missing telegram_id']);
            exit;
        }

        $player = ensurePlayerRow($pdo, $tgId, $firstName, $username, $referrerId);
        $bal = round((float)($player['balance'] ?? 0.0), 2);

        echo json_encode([
            'success'     => true,
            'telegram_id' => (string)$player['telegram_id'],
            'balance'     => $bal,
        ]);
        exit;
    }

    if ($action === 'get_room_state') {
        $stake = (int)($_GET['stake'] ?? $_POST['stake'] ?? 10);
        if (!in_array($stake, [10, 20, 50], true)) {
            $stake = 10;
        }
        $roomId = (int)($_GET['room_id'] ?? $_POST['room_id'] ?? 0);

        if ($roomId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM bingo_rooms WHERE id = ? LIMIT 1");
            $stmt->execute([$roomId]);
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$room) {
                echo json_encode(['success' => false, 'error' => 'Room not found']);
                exit;
            }
            echo json_encode([
                'success' => true,
                'room'    => formatRoomPayload($pdo, $room, $stake),
            ]);
            exit;
        }

        $activeRoom = findActiveRoomForStake($pdo, $stake);
        if ($activeRoom) {
            echo json_encode([
                'success' => true,
                'room'    => formatRoomPayload($pdo, $activeRoom, $stake),
            ]);
            exit;
        }

        $waitingRoom = findOrCreateWaitingRoom($pdo, $stake);
        echo json_encode([
            'success' => true,
            'room'    => formatRoomPayload($pdo, $waitingRoom, $stake),
        ]);
        exit;
    }

    if ($action === 'join_room') {
        $tgId = trim((string)($_POST['telegram_id'] ?? ''));
        $firstName = trim((string)($_POST['first_name'] ?? 'Player'));
        $username = trim((string)($_POST['username'] ?? ''));
        $referrerId = trim((string)($_POST['referrer_id'] ?? ''));
        $stake = (int)($_POST['stake'] ?? 10);
        if (!in_array($stake, [10, 20, 50], true)) {
            $stake = 10;
        }

        $rawCartelas = trim((string)($_POST['cartela_numbers'] ?? ''));
        $parts = preg_split('/[\s,]+/', $rawCartelas, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $cartelas = [];
        foreach ($parts as $p) {
            $n = (int)$p;
            if ($n >= 1 && $n <= 400 && !in_array($n, $cartelas, true)) {
                $cartelas[] = $n;
            }
        }

        if ($tgId === '') {
            echo json_encode(['success' => false, 'error' => 'Missing player ID.']);
            exit;
        }
        if (empty($cartelas)) {
            echo json_encode(['success' => false, 'error' => 'Select at least 1 cartela (1–400).']);
            exit;
        }
        if (count($cartelas) > 3) {
            echo json_encode(['success' => false, 'error' => 'Maximum 3 cartelas allowed per round.']);
            exit;
        }

        resetAbortedTransaction($pdo);

        $activeRoom = findActiveRoomForStake($pdo, $stake);
        if ($activeRoom) {
            echo json_encode([
                'success'         => false,
                'already_started' => true,
                'error'           => 'This round has already started. Please wait until it finishes for the next round.',
                'room'            => formatRoomPayload($pdo, $activeRoom, $stake),
            ]);
            exit;
        }

        ensurePlayerRow($pdo, $tgId, $firstName, $username, $referrerId);
        $room = findOrCreateWaitingRoom($pdo, $stake);
        $roomId = (int)$room['id'];
        $totalCost = round($stake * count($cartelas), 2);
        $now = gmdate('Y-m-d H:i:s');

        resetAbortedTransaction($pdo);
        $pdo->beginTransaction();
        try {
            $rStmt = $pdo->prepare("SELECT * FROM bingo_rooms WHERE id = ? LIMIT 1");
            $rStmt->execute([$roomId]);
            $lockedRoom = $rStmt->fetch(PDO::FETCH_ASSOC);
            if (!$lockedRoom || strtolower((string)($lockedRoom['status'] ?? '')) !== 'waiting') {
                $pdo->rollBack();
                $freshActive = findActiveRoomForStake($pdo, $stake);
                echo json_encode([
                    'success'         => false,
                    'already_started' => (bool)$freshActive,
                    'error'           => 'Round is no longer in lobby. Please try again.',
                    'room'            => $freshActive ? formatRoomPayload($pdo, $freshActive, $stake) : null,
                ]);
                exit;
            }

            $takenNow = getTakenCartelas($pdo, $roomId);
            $conflict = array_values(array_intersect($cartelas, $takenNow));
            if (!empty($conflict)) {
                $pdo->rollBack();
                echo json_encode([
                    'success' => false,
                    'error'   => 'Cartela #' . implode(', #', $conflict) . ' was just taken. Pick another number.',
                ]);
                exit;
            }

            $pStmt = $pdo->prepare("SELECT telegram_id, first_name, balance FROM players WHERE CAST(telegram_id AS TEXT) = ? LIMIT 1");
            $pStmt->execute([$tgId]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
            $beforeBal = round((float)($pRow['balance'] ?? 0.0), 2);
            $resolvedName = trim((string)($pRow['first_name'] ?? '')) ?: ($firstName !== '' ? $firstName : 'Player');

            if ($beforeBal < $totalCost) {
                $pdo->rollBack();
                echo json_encode([
                    'success' => false,
                    'error'   => "Insufficient balance ({$beforeBal} ETB). Need {$totalCost} ETB.",
                ]);
                exit;
            }

            $afterBal = round($beforeBal - $totalCost, 2);
            $pdo->prepare("UPDATE players SET balance = ?, updated_at = ? WHERE CAST(telegram_id AS TEXT) = ?")
                ->execute([$afterBal, $now, $tgId]);

            $insPlayer = $pdo->prepare("
                INSERT INTO bingo_room_players (room_id, telegram_id, player_name, cartela_number, stake, created_at)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            foreach ($cartelas as $cNum) {
                $insPlayer->execute([$roomId, $tgId, $resolvedName, $cNum, $stake, $now]);
            }

            if (empty($lockedRoom['lobby_started_at'])) {
                $pdo->prepare("UPDATE bingo_rooms SET lobby_started_at = ? WHERE id = ?")
                    ->execute([$now, $roomId]);
            }

            if (tableExists($pdo, 'balance_ledger')) {
                $pdo->prepare("
                    INSERT INTO balance_ledger (telegram_id, room_id, type, amount, balance_before, balance_after, note, created_at)
                    VALUES (?, ?, 'bet', ?, ?, ?, ?, ?)
                ")->execute([
                    $tgId,
                    $roomId,
                    -$totalCost,
                    $beforeBal,
                    $afterBal,
                    "Joined {$stake} ETB table with cartelas #" . implode(', #', $cartelas),
                    $now,
                ]);
            }

            $pdo->commit();

            $updatedRoomStmt = $pdo->prepare("SELECT * FROM bingo_rooms WHERE id = ? LIMIT 1");
            $updatedRoomStmt->execute([$roomId]);
            $updatedRoom = $updatedRoomStmt->fetch(PDO::FETCH_ASSOC) ?: $lockedRoom;

            echo json_encode([
                'success'     => true,
                'room_id'     => $roomId,
                'new_balance' => $afterBal,
                'room'        => formatRoomPayload($pdo, $updatedRoom, $stake),
            ]);
            exit;
        } catch (Throwable $e) {
            resetAbortedTransaction($pdo);
            echo json_encode([
                'success' => false,
                'error'   => 'Join failed: ' . $e->getMessage(),
            ]);
            exit;
        }
    }

    if ($action === 'request_withdrawal') {
        $tgId = trim((string)($_POST['telegram_id'] ?? ''));
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $method = trim((string)($_POST['method'] ?? 'Telebirr'));
        $account = trim((string)($_POST['account'] ?? ''));

        if ($tgId === '' || $amount <= 0 || $account === '') {
            echo json_encode(['success' => false, 'error' => 'Invalid withdrawal details.']);
            exit;
        }

        $now = gmdate('Y-m-d H:i:s');
        resetAbortedTransaction($pdo);
        $pdo->beginTransaction();
        try {
            $pStmt = $pdo->prepare("SELECT balance FROM players WHERE CAST(telegram_id AS TEXT) = ? LIMIT 1");
            $pStmt->execute([$tgId]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
            $beforeBal = round((float)($pRow['balance'] ?? 0.0), 2);

            if (!$pRow || $beforeBal < $amount) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Insufficient balance for withdrawal.']);
                exit;
            }

            $afterBal = round($beforeBal - $amount, 2);
            $pdo->prepare("UPDATE players SET balance = ?, updated_at = ? WHERE CAST(telegram_id AS TEXT) = ?")
                ->execute([$afterBal, $now, $tgId]);

            $pdo->prepare("
                INSERT INTO withdrawals (telegram_id, amount, method, account_info, status, created_at)
                VALUES (?, ?, ?, ?, 'pending', ?)
            ")->execute([$tgId, $amount, $method, $account, $now]);

            if (tableExists($pdo, 'balance_ledger')) {
                $pdo->prepare("
                    INSERT INTO balance_ledger (telegram_id, room_id, type, amount, balance_before, balance_after, note, created_at)
                    VALUES (?, NULL, 'withdrawal', ?, ?, ?, ?, ?)
                ")->execute([$tgId, -$amount, $beforeBal, $afterBal, "Withdrawal via {$method}", $now]);
            }

            $pdo->commit();

            echo json_encode([
                'success'     => true,
                'new_balance' => $afterBal,
                'message'     => "Withdrawal request of {$amount} ETB submitted for approval.",
            ]);
            exit;
        } catch (Throwable $e) {
            resetAbortedTransaction($pdo);
            echo json_encode([
                'success' => false,
                'error'   => 'Withdrawal failed: ' . $e->getMessage(),
            ]);
            exit;
        }
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
} catch (Throwable $e) {
    resetAbortedTransaction($pdo ?? null);
    error_log("api.php error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
