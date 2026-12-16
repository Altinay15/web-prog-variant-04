<?php
// Подключение конфигурации и вспомогательных функций
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$rawId = $_GET['id'] ?? null;
$statusCode = 200;
$badRequestMessage = '';
$currentItem = null;
$id = 0;

// Проверка типа и формата входного id до преобразования в число
if ($rawId === null || $rawId === '') {
    $statusCode = 400;
    $badRequestMessage = 'Не указан параметр id.';
} elseif (is_array($rawId)) {
    $statusCode = 400;
    $badRequestMessage = 'Параметр id должен быть числом, а не массивом.';
} elseif (!is_string($rawId) || preg_match('/^[1-9]\d*$/', $rawId) !== 1) {
    $statusCode = 400;
    $badRequestMessage = 'Некорректный формат параметра id. Ожидается положительное целое число.';
} else {
    $id = (int)$rawId;

    // Чтение одной записи из таблицы news по параметризованному запросу
    $stmt = $pdo->prepare(
        'SELECT id, title, content, created_at, level FROM news WHERE id = :id LIMIT 1'
    );
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();

    if (is_array($row)) {
        $currentItem = $row;
    } else {
        // Формирование 404 при отсутствии записи с указанным id
        $statusCode = 404;
    }
}

http_response_code($statusCode);

if ($statusCode === 400) {
    $pageTitle = 'Некорректный запрос (400)';
} elseif ($statusCode === 404) {
    $pageTitle = 'Запись не найдена (404)';
} else {
    $pageTitle = (string)$currentItem['title'];
}

$csrfToken = getCsrfToken();
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= e($pageTitle) ?> — <?= e((string)$siteTitle) ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <p><a href="catalog.php">Вернуться в каталог</a></p>

            <?php if ($statusCode === 200 && $currentItem !== null): ?>
                <article class="prose">
                    <h1><?= e((string)$currentItem['title']) ?></h1>
                    <p class="meta">
                        <time datetime="<?= e((string)$currentItem['created_at']) ?>">
                            <?= e((string)$currentItem['created_at']) ?>
                        </time>
                    </p>
                    <p><?= e((string)$currentItem['content']) ?></p>
                    <p><strong>Уровень:</strong> <?= e((string)$currentItem['level']) ?></p>
                    <p><strong>Примечание по уровню:</strong> <?= e(getLevelBadge((string)$currentItem['level'])) ?></p>
                </article>
                <form action="saved.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                    <input type="hidden" name="id" value="<?= (int)$currentItem['id'] ?>" />
                    <input type="hidden" name="action" value="add" />
                    <button type="submit">Добавить в избранное</button>
                </form>
            <?php elseif ($statusCode === 400): ?>
                <h1>Ошибка 400 — Некорректный запрос</h1>
                <p class="notice"><?= e($badRequestMessage) ?></p>
            <?php else: ?>
                <h1>Ошибка 404 — Запись не найдена</h1>
                <p class="notice">Запись с указанным идентификатором отсутствует.</p>
            <?php endif; ?>

            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>