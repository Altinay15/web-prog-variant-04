<?php
// Отдача записей предметной области в формате JSON без HTML-разметки
declare(strict_types=1);

require_once __DIR__ . '/data/info.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$items = [];
foreach ($news as $item) {
    $level = (string)($item['level'] ?? '');

    $items[] = [
        'id'         => (int)($item['id'] ?? 0),
        'title'      => (string)($item['title'] ?? ''),
        'content'    => (string)($item['content'] ?? ''),
        'created_at' => (string)($item['created_at'] ?? ''),
        'level'      => $level,
        'level_note' => getLevelBadge($level),
    ];
}

$payload = [
    'ok'    => true,
    'count' => count($items),
    'items' => $items,
];

$json = json_encode(
    $payload,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
);

if ($json === false) {
    http_response_code(500);
    echo json_encode(
        [
            'ok'    => false,
            'error' => 'Ошибка кодирования данных в JSON',
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

echo $json;