<?php
declare(strict_types=1);

// webhook.php - Handles incoming Telegram Bot updates
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';

$botToken = trim((string)(getenv('BOT_TOKEN') ?: getenv('TELEGRAM_BOT_TOKEN') ?: ''));
$appUrl   = rtrim((string)(getenv('APP_URL') ?: 'https://lali-bingo-bot.onrender.com'), '/');

if ($botToken === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'BOT_TOKEN is not set']);
    exit;
}

$rawInput = file_get_contents('php://input');
$update   = json_decode($rawInput ?: '', true);

if (!is_array($update)) {
    http_response_code(200);
    echo json_encode(['ok' => true]);
    exit;
}

// FIXED: syntax error (int\vert{}string) -> int|string
function sendTelegramMessage(string $botToken, int|string $chatId, string $text, ?array $replyMarkup = null): void
{
    $payload = [
        'chat_id'    => $chatId,
        'text'       => $text,
        'parse_mode' => 'Markdown',
    ];

    if ($replyMarkup !== null) {
        $payload['reply_markup'] = json_encode($replyMarkup);
    }

    $ch = curl_init("https://api.telegram.org/bot{$botToken}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $result = curl_exec($ch);
    if ($result === false) {
        error_log('Telegram sendMessage error: ' . curl_error($ch));
    }
    curl_close($ch);
}

try {
    $pdo = getBingoPdo();
    $isPgsql = strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'pgsql';

    $message = $update['message'] ?? null;
    if (is_array($message)) {
        $chatId    = $message['chat']['id'] ?? null;
        $from      = $message['from'] ?? [];
        $userId    = isset($from['id']) ? preg_replace('/\D+/', '', (string)$from['id']) : null;
        $firstName = trim((string)($from['first_name'] ?? 'Player'));
        if ($firstName === '') {
            $firstName = 'Player';
        }
        $username  = trim((string)($from['username'] ?? ''));
        $text      = trim((string)($message['text'] ?? ''));

        if ($userId !== null && $userId !== '') {
            $ts = gmdate('Y-m-d H:i:s');
            // FIXED: Use 'players' table to sync with bot.php and api.php
            if ($isPgsql) {
                $stmt = $pdo->prepare("
                    INSERT INTO players (telegram_id, chat_id, first_name, username, phone, balance, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 'WebUser', 0.00, ?, ?)
                    ON CONFLICT(telegram_id) DO UPDATE SET
                        chat_id = EXCLUDED.chat_id,
                        first_name = EXCLUDED.first_name,
                        username = EXCLUDED.username,
                        updated_at = EXCLUDED.updated_at
                ");
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO players (telegram_id, chat_id, first_name, username, phone, balance, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 'WebUser', 0.00, ?, ?)
                    ON CONFLICT(telegram_id) DO UPDATE SET
                        chat_id = EXCLUDED.chat_id,
                        first_name = EXCLUDED.first_name,
                        username = EXCLUDED.username,
                        updated_at = EXCLUDED.updated_at
                ");
            }
            $stmt->execute([$userId, $userId, $firstName, $username, $ts, $ts]);
        }

        // FIXED: syntax error (\vert{}\vert{}) -> ||
        if ($chatId !== null && ($text === '/start' || str_starts_with($text, '/start '))) {
            $queryParams = ['first_name' => $firstName];
            if ($userId !== null && $userId !== '') {
                $queryParams['telegram_id'] = $userId;
            }
            $webAppUrl = $appUrl . '/index.php?' . http_build_query($queryParams);

            $keyboard = [
                'inline_keyboard' => [[
                    [
                        'text'    => '🎮 Play Smart Bingo',
                        'web_app' => ['url' => $webAppUrl],
                    ],
                ]],
            ];

            sendTelegramMessage(
                $botToken, $chatId,
                "Welcome to *Smart Bingo*, {$firstName}!\n\nTap the button below to launch the game.",
                $keyboard
            );
        }
    }

    http_response_code(200);
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Webhook error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Internal server error']);
}
