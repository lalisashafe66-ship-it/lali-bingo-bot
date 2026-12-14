<?php
declare(strict_types=1);

// balance.php - Fetches player wallet balance
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/db.php';

$telegramId = trim((string)($_GET['telegram_id'] ?? ''));

if ($telegramId === '' || $telegramId === 'undefined' || $telegramId === 'null') {
    echo json_encode(['success' => false, 'balance' => 0.00]);
    exit;
}

try {
    $pdo = getBingoPdo();
    
    // FIX: Search by BOTH telegram_id and chat_id to prevent 0.00 balance issues
    $stmt = $pdo->prepare("SELECT balance FROM players WHERE CAST(telegram_id AS TEXT) = ? OR CAST(chat_id AS TEXT) = ? LIMIT 1");
    $stmt->execute([$telegramId, $telegramId]);
    $player = $stmt->fetch(PDO::FETCH_ASSOC);

    $balance = $player ? round((float)$player['balance'], 2) : 0.00;
    echo json_encode(['success' => true, 'balance' => $balance]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'balance' => 0.00]);
}
