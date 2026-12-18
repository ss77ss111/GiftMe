<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function sendJson(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(405, [
        'error' => 'Разрешены только POST-запросы.'
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    sendJson(400, [
        'error' => 'Некорректный формат запроса.'
    ]);
}

$message = trim((string) ($input['message'] ?? ''));

if ($message === '') {
    sendJson(400, [
        'error' => 'Введите сообщение.'
    ]);
}

if (mb_strlen($message) > 2000) {
    sendJson(400, [
        'error' => 'Сообщение слишком длинное. Максимум — 2000 символов.'
    ]);
}

$profile = is_array($input['profile'] ?? null)
    ? $input['profile']
    : [];

try {
    require_once __DIR__ . '/agents/GiftMeAssistant.php';

    $assistant = new GiftMeAssistant();

    $result = $assistant->respond($message, $profile);

    sendJson(200, $result);

} catch (Throwable $error) {
    error_log('GiftMe API error: ' . $error->getMessage());

    sendJson(500, [
        'error' => 'Помощник временно недоступен. Попробуйте немного позже.'
    ]);
}