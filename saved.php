<?php
// Избранное в сессии ($_SESSION): добавление, удаление, проверка CSRF и вывод существующих записей
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Избранное';

if (!isset($_SESSION['favorites']) || !is_array($_SESSION['favorites'])) {
    $_SESSION['favorites'] = [];
}

$errors = [];
$noticeMessage = '';

if (isset($_GET['added']) && $_GET['added'] === '1') {
    $noticeMessage = 'Запись добавлена в избранное.';
} elseif (isset($_GET['removed']) && $_GET['removed'] === '1') {
    $noticeMessage = 'Запись удалена из избранного.';
} elseif (isset($_GET['exists']) && $_GET['exists'] === '1') {
    $noticeMessage = 'Эта запись уже есть в избранном.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawToken = $_POST['csrf_token'] ?? null;
    $tokenStr = is_string($rawToken) ? $rawToken : null;

    if (!verifyCsrfToken($tokenStr)) {
        http_response_code(403);
        $pageTitle = 'Доступ запрещён (403)';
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
                    <h1>Ошибка 403 — Неверный CSRF-токен</h1>
                    <p class="notice">Запрос отклонён из-за неверного или отсутствующего токена безопасности. Изменения не сохранены.</p>
                    <p><a href="saved.php">Вернуться в избранное</a></p>
                </main>
                <?php include __DIR__ . '/includes/footer.php'; ?>
            </body>
        </html>
        <?php
        exit;
    }

    $rawAction = $_POST['action'] ?? '';
    $action = is_string($rawAction) ? trim($rawAction) : '';

    $rawId = $_POST['id'] ?? null;
    if ($rawId === null || $rawId === '' || is_array($rawId) || !is_string($rawId) || preg_match('/^[1-9]\d*$/', $rawId) !== 1) {
        $errors[] = 'Некорректный идентификатор записи.';
    } elseif ($action !== 'add' && $action !== 'remove') {
        $errors[] = 'Некорректное действие для избранного.';
    } else {
        $itemId = (int)$rawId;

        // Нормализуем текущий список id в сессии
        $currentFavs = [];
        foreach ($_SESSION['favorites'] as $favId) {
            if (is_int($favId) && $favId > 0 && !in_array($favId, $currentFavs, true)) {
                $currentFavs[] = $favId;
            } elseif (is_string($favId) && preg_match('/^[1-9]\d*$/', $favId) === 1) {
                $parsed = (int)$favId;
                if (!in_array($parsed, $currentFavs, true)) {
                    $currentFavs[] = $parsed;
                }
            }
        }

        if ($action === 'add') {
            // Проверяем, что запись с таким id существует в БД
            $stmtCheck = $pdo->prepare('SELECT id FROM news WHERE id = :id LIMIT 1');
            $stmtCheck->bindValue(':id', $itemId, PDO::PARAM_INT);
            $stmtCheck->execute();

            if ($stmtCheck->fetch() === false) {
                $errors[] = 'Нельзя добавить несуществующую запись.';
            } elseif (in_array($itemId, $currentFavs, true)) {
                $_SESSION['favorites'] = $currentFavs;
                header('Location: saved.php?exists=1', true, 303);
                exit;
            } else {
                $currentFavs[] = $itemId;
                $_SESSION['favorites'] = $currentFavs;
                header('Location: saved.php?added=1', true, 303);
                exit;
            }
        }

        if ($action === 'remove') {
            $updatedFavs = array_values(array_filter(
                $currentFavs,
                static fn(int $idInList): bool => $idInList !== $itemId
            ));
            $_SESSION['favorites'] = $updatedFavs;
            header('Location: saved.php?removed=1', true, 303);
            exit;
        }
    }
}

// Нормализуем сессионный список и оставляем только записи, реально существующие в БД
$rawSessionFavs = $_SESSION['favorites'];
$candidateIds = [];
foreach ($rawSessionFavs as $favId) {
    if (is_int($favId) && $favId > 0 && !in_array($favId, $candidateIds, true)) {
        $candidateIds[] = $favId;
    } elseif (is_string($favId) && preg_match('/^[1-9]\d*$/', $favId) === 1) {
        $parsed = (int)$favId;
        if (!in_array($parsed, $candidateIds, true)) {
            $candidateIds[] = $parsed;
        }
    }
}

$savedItems = [];
if (!empty($candidateIds)) {
    $placeholders = implode(', ', array_fill(0, count($candidateIds), '?'));
    $stmtItems = $pdo->prepare(
        "SELECT id, title, content, created_at, level FROM news WHERE id IN ({$placeholders}) ORDER BY id ASC"
    );
    foreach ($candidateIds as $idx => $favId) {
        $stmtItems->bindValue($idx + 1, $favId, PDO::PARAM_INT);
    }
    $stmtItems->execute();
    $rows = $stmtItems->fetchAll();

    $existingIds = [];
    foreach ($rows as $row) {
        $existingIds[] = (int)$row['id'];
        $savedItems[] = $row;
    }

    // Удаляем из сессии id записей, которые были удалены из БД
    $_SESSION['favorites'] = array_values(array_filter(
        $candidateIds,
        static fn(int $idInList): bool => in_array($idInList, $existingIds, true)
    ));
} else {
    $_SESSION['favorites'] = [];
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
            <h1><?= e($pageTitle) ?></h1>

            <?php if (!empty($errors)): ?>
                <div class="notice" role="alert">
                    <strong>Ошибка:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($noticeMessage !== ''): ?>
                <p class="notice"><?= e($noticeMessage) ?></p>
            <?php endif; ?>

            <?php if (empty($savedItems)): ?>
                <p>Пока здесь нет сохранённых записей.</p>
                <a class="button" href="catalog.php">Выбрать записи</a>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($savedItems as $item): ?>
                        <?php $itemId = (int)$item['id']; ?>
                        <article class="card">
                            <span class="tag"><?= e((string)$item['level']) ?></span>
                            <p class="meta"><?= e(getLevelBadge((string)$item['level'])) ?></p>
                            <h2>
                                <a href="detail.php?id=<?= $itemId ?>">
                                    <?= e((string)$item['title']) ?>
                                </a>
                            </h2>
                            <p class="meta">
                                <time datetime="<?= e((string)$item['created_at']) ?>">
                                    <?= e((string)$item['created_at']) ?>
                                </time>
                            </p>
                            <p><?= e((string)$item['content']) ?></p>
                            <a href="detail.php?id=<?= $itemId ?>">Подробнее</a>
                            <form action="saved.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                                <input type="hidden" name="action" value="remove" />
                                <input type="hidden" name="id" value="<?= $itemId ?>" />
                                <button type="submit">Убрать из избранного</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="notice">
                УУчебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>