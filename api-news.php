<?php
// JSON API для чтения (публично) и изменения новостей (только admin с проверкой роли из БД и CSRF)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$allowedLevels = ['Колледж', 'Город', 'Регион'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function sendJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
    );
    exit;
}

function readJsonOrPostBody(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            sendJson(400, [
                'ok'    => false,
                'error' => 'Некорректный формат JSON в теле запроса.',
            ]);
        }
        return $decoded;
    }

    return $_POST;
}

function extractCsrfFromRequest(array $body): ?string
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (is_string($headerToken) && $headerToken !== '') {
        return $headerToken;
    }

    $bodyToken = $body['csrf_token'] ?? ($_POST['csrf_token'] ?? null);
    if (is_string($bodyToken) && $bodyToken !== '') {
        return $bodyToken;
    }

    return null;
}

function requireAdminAndCsrf(PDO $pdo, array $body): void
{
    $sessionUserId = $_SESSION['user_id'] ?? null;
    if (!is_int($sessionUserId) || $sessionUserId <= 0) {
        sendJson(401, [
            'ok'    => false,
            'error' => 'Требуется вход в систему (401).',
        ]);
    }

    $stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $sessionUserId, PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch();

    if (!is_array($user)) {
        sendJson(401, [
            'ok'    => false,
            'error' => 'Учётная запись не найдена (401).',
        ]);
    }

    $actualRole = (string)($user['role'] ?? 'user');
    $_SESSION['user_role'] = $actualRole;

    if ($actualRole !== 'admin') {
        sendJson(403, [
            'ok'    => false,
            'error' => 'Недостаточно прав для изменения записей (403).',
        ]);
    }

    $csrfToken = extractCsrfFromRequest($body);
    if (!verifyCsrfToken($csrfToken)) {
        sendJson(403, [
            'ok'    => false,
            'error' => 'Неверный или отсутствующий CSRF-токен (403).',
        ]);
    }
}

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT id, title, content, created_at, level FROM news ORDER BY id DESC');
    $rows = $stmt->fetchAll();

    $items = [];
    foreach ($rows as $row) {
        $level = (string)($row['level'] ?? '');
        $items[] = [
            'id'         => (int)($row['id'] ?? 0),
            'title'      => (string)($row['title'] ?? ''),
            'content'    => (string)($row['content'] ?? ''),
            'created_at' => (string)($row['created_at'] ?? ''),
            'level'      => $level,
            'level_note' => getLevelBadge($level),
        ];
    }

    sendJson(200, [
        'ok'    => true,
        'count' => count($items),
        'items' => $items,
    ]);
}

if ($method === 'POST') {
    $input = readJsonOrPostBody();
    requireAdminAndCsrf($pdo, $input);

    $rawTitle = $input['title'] ?? null;
    $rawContent = $input['content'] ?? null;
    $rawLevel = $input['level'] ?? null;

    if (is_array($rawTitle)) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Поле title должно быть строкой, а не массивом.',
        ]);
    }
    if (is_array($rawContent)) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Поле content должно быть строкой, а не массивом.',
        ]);
    }
    if (is_array($rawLevel)) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Поле level должно быть строкой, а не массивом.',
        ]);
    }

    $title = trim((string)$rawTitle);
    $content = trim((string)$rawContent);
    $level = trim((string)$rawLevel);

    $titleLen = mb_strlen($title, 'UTF-8');
    if ($title === '' || $titleLen < 3 || $titleLen > 120) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Поле title обязательно и должно содержать от 3 до 120 символов.',
        ]);
    }

    $contentLen = mb_strlen($content, 'UTF-8');
    if ($content === '' || $contentLen < 20 || $contentLen > 3000) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Поле content обязательно и должно содержать от 20 до 3000 символов.',
        ]);
    }

    if (!in_array($level, $allowedLevels, true)) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Недопустимое значение level. Разрешены: Колледж, Город, Регион.',
        ]);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO news (title, content, level) VALUES (:title, :content, :level)'
    );
    $stmt->bindValue(':title', $title, PDO::PARAM_STR);
    $stmt->bindValue(':content', $content, PDO::PARAM_STR);
    $stmt->bindValue(':level', $level, PDO::PARAM_STR);
    $stmt->execute();

    $newId = (int)$pdo->lastInsertId();

    $stmtSelect = $pdo->prepare(
        'SELECT id, title, content, created_at, level FROM news WHERE id = :id LIMIT 1'
    );
    $stmtSelect->bindValue(':id', $newId, PDO::PARAM_INT);
    $stmtSelect->execute();
    $createdRow = $stmtSelect->fetch();

    $createdLevel = (string)($createdRow['level'] ?? $level);

    sendJson(201, [
        'ok'   => true,
        'item' => [
            'id'         => (int)($createdRow['id'] ?? $newId),
            'title'      => (string)($createdRow['title'] ?? $title),
            'content'    => (string)($createdRow['content'] ?? $content),
            'created_at' => (string)($createdRow['created_at'] ?? date('Y-m-d H:i:s')),
            'level'      => $createdLevel,
            'level_note' => getLevelBadge($createdLevel),
        ],
    ]);
}

if ($method === 'DELETE') {
    $input = readJsonOrPostBody();
    requireAdminAndCsrf($pdo, $input);

    $rawId = $_GET['id'] ?? ($input['id'] ?? null);

    if (is_array($rawId) || (!is_string($rawId) && !is_int($rawId))) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Некорректный параметр id для удаления.',
        ]);
    }

    $idStr = trim((string)$rawId);
    if (preg_match('/^[1-9]\d*$/', $idStr) !== 1) {
        sendJson(400, [
            'ok'    => false,
            'error' => 'Параметр id должен быть положительным целым числом.',
        ]);
    }

    $id = (int)$idStr;

    $stmt = $pdo->prepare('DELETE FROM news WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        sendJson(404, [
            'ok'    => false,
            'error' => 'Запись с указанным id не найдена.',
        ]);
    }

    sendJson(200, [
        'ok'         => true,
        'deleted_id' => $id,
    ]);
}

sendJson(405, [
    'ok'    => false,
    'error' => 'Метод запроса не поддерживается.',
]);