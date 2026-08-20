<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function sanitize(mixed $value): string
{
    return trim((string) $value);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $value = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $value;
}

function formatDateTime(?string $value): string
{
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d H:i:s', $timestamp) : $value;
}

function getStatusBadge(string $status): string
{
    $map = [
        'pending' => 'secondary',
        'sent' => 'success',
        'failed' => 'danger',
        'partial' => 'warning',
        'processing' => 'info',
    ];

    $class = $map[strtolower($status)] ?? 'dark';
    return '<span class="badge bg-' . $class . '">' . e(ucfirst($status)) . '</span>';
}

function sendTelegramMessage(string $chatId, string $message): array
{
    $request = telegramApiRequest('sendMessage', [
        'chat_id' => $chatId,
        'text' => $message,
        'disable_web_page_preview' => 'true',
    ], 'POST');

    return [
        'ok' => $request['ok'],
        'http_code' => $request['http_code'],
        'response' => $request['response'],
        'error' => $request['error'],
    ];
}

function sendTelegramMessageByToken(string $botToken, string $chatId, string $message): array
{
    $request = telegramApiRequestByToken($botToken, 'sendMessage', [
        'chat_id' => $chatId,
        'text' => $message,
        'disable_web_page_preview' => 'true',
    ], 'POST');

    return [
        'ok' => $request['ok'],
        'http_code' => $request['http_code'],
        'response' => $request['response'],
        'error' => $request['error'],
    ];
}

function telegramApiRequest(string $method, array $params = [], string $httpMethod = 'POST'): array
{
    if (TELEGRAM_BOT_TOKEN === 'YOUR_BOT_TOKEN_HERE' || TELEGRAM_BOT_TOKEN === '') {
        return [
            'ok' => false,
            'http_code' => 0,
            'response' => null,
            'error' => 'Telegram bot token is not configured.',
        ];
    }

    $endpoint = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/' . $method;
    $payload = http_build_query($params);
    $httpMethod = strtoupper($httpMethod);
    if ($httpMethod === 'GET' && $payload !== '') {
        $endpoint .= '?' . $payload;
    }

    $responseBody = null;
    $httpCode = 0;
    $error = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ];
        if ($httpMethod === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $payload;
        }

        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);
        if ($responseBody === false) {
            $error = curl_error($ch);
        }
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => $httpMethod,
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $httpMethod === 'POST' ? $payload : '',
                'timeout' => 20,
            ],
        ]);

        $responseBody = @file_get_contents($endpoint, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $httpCode = (int) $matches[1];
        }
        if ($responseBody === false) {
            $error = 'Unable to send request to Telegram API.';
            $responseBody = null;
        }
    }

    $decoded = $responseBody !== null ? json_decode($responseBody, true) : null;
    $ok = is_array($decoded) ? (bool) ($decoded['ok'] ?? false) : false;

    if (!$ok && $error === null) {
        $error = is_array($decoded)
            ? ($decoded['description'] ?? 'Telegram API rejected the message.')
            : 'Invalid response from Telegram API.';
    }

    return [
        'ok' => $ok,
        'http_code' => $httpCode,
        'response' => $decoded,
        'error' => $error,
    ];
}

function fetchTelegramChatsFromUpdates(): array
{
    $request = telegramApiRequest('getUpdates', [
        'limit' => 100,
        'allowed_updates' => json_encode(['message', 'edited_message', 'channel_post', 'edited_channel_post']),
    ], 'GET');

    if (!$request['ok']) {
        return [
            'ok' => false,
            'chats' => [],
            'error' => $request['error'],
        ];
    }

    $updates = is_array($request['response']['result'] ?? null) ? $request['response']['result'] : [];
    $chats = [];

    foreach ($updates as $update) {
        if (!is_array($update)) {
            continue;
        }

        foreach (['message', 'edited_message', 'channel_post', 'edited_channel_post'] as $key) {
            $message = $update[$key] ?? null;
            if (!is_array($message) || !is_array($message['chat'] ?? null)) {
                continue;
            }

            $chat = $message['chat'];
            if (!array_key_exists('id', $chat)) {
                continue;
            }

            $chatId = (string) $chat['id'];
            $name = '';

            if (($chat['type'] ?? '') === 'private') {
                $name = trim(((string) ($chat['first_name'] ?? '')) . ' ' . ((string) ($chat['last_name'] ?? '')));
                if ($name === '' && !empty($chat['username'])) {
                    $name = '@' . (string) $chat['username'];
                }
            } else {
                $name = (string) ($chat['title'] ?? '');
                if ($name === '' && !empty($chat['username'])) {
                    $name = '@' . (string) $chat['username'];
                }
            }

            if ($name === '') {
                $name = 'Chat ' . $chatId;
            }

            $chats[$chatId] = [
                'chat_id' => $chatId,
                'name' => $name,
            ];
        }
    }

    return [
        'ok' => true,
        'chats' => array_values($chats),
        'error' => null,
    ];
}

function telegramApiRequestByToken(string $botToken, string $method, array $params = [], string $httpMethod = 'POST'): array
{
    $botToken = trim($botToken);
    if ($botToken === '') {
        return [
            'ok' => false,
            'http_code' => 0,
            'response' => null,
            'error' => 'Telegram bot token is required.',
        ];
    }

    if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $botToken)) {
        return [
            'ok' => false,
            'http_code' => 0,
            'response' => null,
            'error' => 'Invalid Telegram bot token format.',
        ];
    }

    $endpoint = 'https://api.telegram.org/bot' . $botToken . '/' . $method;
    $payload = http_build_query($params);
    $httpMethod = strtoupper($httpMethod);
    if ($httpMethod === 'GET' && $payload !== '') {
        $endpoint .= '?' . $payload;
    }

    $responseBody = null;
    $httpCode = 0;
    $error = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ];
        if ($httpMethod === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $payload;
        }
        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);
        if ($responseBody === false) {
            $error = curl_error($ch);
        }
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => $httpMethod,
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $httpMethod === 'POST' ? $payload : '',
                'timeout' => 20,
            ],
        ]);

        $responseBody = @file_get_contents($endpoint, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $httpCode = (int) $matches[1];
        }
        if ($responseBody === false) {
            $error = 'Unable to send request to Telegram API.';
            $responseBody = null;
        }
    }

    $decoded = $responseBody !== null ? json_decode($responseBody, true) : null;
    $ok = is_array($decoded) ? (bool) ($decoded['ok'] ?? false) : false;

    if (!$ok && $error === null) {
        $error = is_array($decoded)
            ? ($decoded['description'] ?? 'Telegram API rejected the request.')
            : 'Invalid response from Telegram API.';
    }

    return [
        'ok' => $ok,
        'http_code' => $httpCode,
        'response' => $decoded,
        'error' => $error,
    ];
}

function fetchLatestPrivateChatFromToken(string $botToken): array
{
    $request = telegramApiRequestByToken($botToken, 'getUpdates', [
        'limit' => 100,
        'allowed_updates' => json_encode(['message', 'edited_message']),
    ], 'GET');

    if (!$request['ok']) {
        return [
            'ok' => false,
            'chat_id' => '',
            'name' => '',
            'error' => $request['error'],
        ];
    }

    $updates = is_array($request['response']['result'] ?? null) ? $request['response']['result'] : [];
    $latest = null;
    $latestUpdateId = -1;

    foreach ($updates as $update) {
        if (!is_array($update)) {
            continue;
        }

        $updateId = (int) ($update['update_id'] ?? 0);
        foreach (['message', 'edited_message'] as $key) {
            $message = $update[$key] ?? null;
            if (!is_array($message) || !is_array($message['chat'] ?? null)) {
                continue;
            }

            $chat = $message['chat'];
            if (($chat['type'] ?? '') !== 'private' || !array_key_exists('id', $chat)) {
                continue;
            }

            if ($updateId >= $latestUpdateId) {
                $latestUpdateId = $updateId;
                $latest = $chat;
            }
        }
    }

    if (!is_array($latest)) {
        return [
            'ok' => false,
            'chat_id' => '',
            'name' => '',
            'error' => 'No private chat found. Ask the user to send /start to your bot first.',
        ];
    }

    $name = trim(((string) ($latest['first_name'] ?? '')) . ' ' . ((string) ($latest['last_name'] ?? '')));
    if ($name === '' && !empty($latest['username'])) {
        $name = '@' . (string) $latest['username'];
    }
    if ($name === '') {
        $name = 'Telegram User';
    }

    return [
        'ok' => true,
        'chat_id' => (string) $latest['id'],
        'name' => $name,
        'error' => null,
    ];
}

function arrayValueList(array $values): array
{
    $clean = [];
    foreach ($values as $value) {
        $value = sanitize($value);
        if ($value !== '') {
            $clean[] = $value;
        }
    }

    return array_values(array_unique($clean));
}
