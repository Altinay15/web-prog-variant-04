<?php
// Панель управления новостями: проверка авторизации, актуальной роли admin из БД и CSRF при изменениях
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Управление записями';
$allowedLevels = ['Колледж', 'Город', 'Регион'];

// Получаем текущего пользователя из сессии и сверяем актуальную роль в БД
function resolveCurrentUserFromDb(PDO $pdo): ?array
{
    $sessionUserId = $_SESSION['user_id'] ?? null;
    if (!is_int($sessionUserId) || $sessionUserId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $sessionUserId, PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch();

    if (!is_array($user)) {
        return null;
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = (string)$user['name'];
    $_SESSION['user_email'] = (string)$user['email'];
    $_SESSION['user_role'] = (string)$user['role'];

    return $user;
}

$currentUser = resolveCurrentUserFromDb($pdo);

if ($currentUser === null) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(401);
        $pageTitle = 'Требуется вход (401)';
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
                    <h1>Ошибка 401 — Требуется авторизация</h1>
                    <p class="notice">Для изменения записей необходимо войти под учётной записью администратора.</p>
                    <p><a href="login.php">Перейти ко входу</a></p>
                </main>
                <?php include __DIR__ . '/includes/footer.php'; ?>
            </body>
        </html>
        <?php
        exit;
    }

    header('Location: login.php?auth_required=1', true, 303);
    exit;
}

if ((string)$currentUser['role'] !== 'admin') {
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
                <h1>Ошибка 403 — Недостаточно прав</h1>
                <p class="notice">Раздел управления записями доступен только пользователям с ролью admin.</p>
                <p><a href="catalog.php">Вернуться в каталог</a> · <a href="profile.php">Профиль</a></p>
            </main>
            <?php include __DIR__ . '/includes/footer.php'; ?>
        </body>
    </html>
    <?php
    exit;
}

// Состояние формы и сообщений
$mode = 'create';
$editId = null;
$formData = [
    'title'   => '',
    'content' => '',
    'level'   => 'Колледж',
];

$errors = [];
$successMessage = '';

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $successMessage = 'Запись успешно добавлена в базу данных.';
} elseif (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $successMessage = 'Запись успешно обновлена в базе данных.';
} elseif (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $successMessage = 'Запись успешно удалена из базы данных.';
}

// Проверка параметра edit при GET-запросе для режима редактирования (без изменения БД)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && array_key_exists('edit', $_GET)) {
    $rawEdit = $_GET['edit'];

    if (is_array($rawEdit) || !is_string($rawEdit) || preg_match('/^[1-9]\d*$/', $rawEdit) !== 1) {
        $errors[] = 'Некорректный идентификатор записи для редактирования.';
    } else {
        $candidateId = (int)$rawEdit;
        $stmtEdit = $pdo->prepare(
            'SELECT id, title, content, level FROM news WHERE id = :id LIMIT 1'
        );
        $stmtEdit->bindValue(':id', $candidateId, PDO::PARAM_INT);
        $stmtEdit->execute();
        $rowToEdit = $stmtEdit->fetch();

        if (!is_array($rowToEdit)) {
            $errors[] = 'Запись с указанным id для редактирования не найдена.';
        } else {
            $mode = 'edit';
            $editId = (int)$rowToEdit['id'];
            $formData = [
                'title'   => (string)$rowToEdit['title'],
                'content' => (string)$rowToEdit['content'],
                'level'   => (string)$rowToEdit['level'],
            ];
        }
    }
}

// Обработка POST-запросов (создание, редактирование и удаление записи)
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
                    <p class="notice">Запрос отклонён из-за неверного или отсутствующего токена безопасности. Изменения не применены.</p>
                    <p><a href="admin.php">Вернуться к управлению записями</a></p>
                </main>
                <?php include __DIR__ . '/includes/footer.php'; ?>
            </body>
        </html>
        <?php
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $rawTitle = $_POST['title'] ?? null;
        $rawContent = $_POST['content'] ?? null;
        $rawLevel = $_POST['level'] ?? null;
        $rawId = $_POST['id'] ?? null;

        if ($action === 'update') {
            $mode = 'edit';

            if ($rawId === null || $rawId === '') {
                $errors[] = 'Отсутствует идентификатор записи (id) для обновления.';
            } elseif (is_array($rawId) || !is_string($rawId) || preg_match('/^[1-9]\d*$/', $rawId) !== 1) {
                $errors[] = 'Некорректный идентификатор записи (id) для обновления.';
            } else {
                $editId = (int)$rawId;
            }
        }

        if (is_array($rawTitle)) {
            $errors[] = 'Поле «Название» должно быть строкой, а не массивом.';
            $title = '';
        } else {
            $title = trim((string)$rawTitle);
            $formData['title'] = $title;
        }

        if (is_array($rawContent)) {
            $errors[] = 'Поле «Описание» должно быть строкой, а не массивом.';
            $content = '';
        } else {
            $content = trim((string)$rawContent);
            $formData['content'] = $content;
        }

        if (is_array($rawLevel)) {
            $errors[] = 'Поле «Уровень» должно быть строкой, а не массивом.';
            $level = 'Колледж';
        } else {
            $level = trim((string)$rawLevel);
            if (in_array($level, $allowedLevels, true)) {
                $formData['level'] = $level;
            }
        }

        if (!is_array($rawTitle)) {
            $titleLen = mb_strlen($title, 'UTF-8');
            if ($title === '') {
                $errors[] = 'Поле «Название» обязательно для заполнения.';
            } elseif ($titleLen < 3 || $titleLen > 120) {
                $errors[] = 'Поле «Название» должно содержать от 3 до 120 символов.';
            }
        }

        if (!is_array($rawContent)) {
            $contentLen = mb_strlen($content, 'UTF-8');
            if ($content === '') {
                $errors[] = 'Поле «Описание» обязательно для заполнения.';
            } elseif ($contentLen < 20 || $contentLen > 3000) {
                $errors[] = 'Поле «Описание» должно содержать от 20 до 3000 символов.';
            }
        }

        if (!is_array($rawLevel)) {
            if (!in_array($level, $allowedLevels, true)) {
                $errors[] = 'Выбран недопустимый уровень. Доступные значения: Колледж, Город, Регион.';
            }
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmtInsert = $pdo->prepare(
                    'INSERT INTO news (title, content, level) VALUES (:title, :content, :level)'
                );
                $stmtInsert->bindValue(':title', $title, PDO::PARAM_STR);
                $stmtInsert->bindValue(':content', $content, PDO::PARAM_STR);
                $stmtInsert->bindValue(':level', $level, PDO::PARAM_STR);
                $stmtInsert->execute();

                header('Location: admin.php?created=1', true, 303);
                exit;
            }

            if ($action === 'update' && $editId !== null) {
                $stmtUpdate = $pdo->prepare(
                    'UPDATE news SET title = :title, content = :content, level = :level WHERE id = :id'
                );
                $stmtUpdate->bindValue(':title', $title, PDO::PARAM_STR);
                $stmtUpdate->bindValue(':content', $content, PDO::PARAM_STR);
                $stmtUpdate->bindValue(':level', $level, PDO::PARAM_STR);
                $stmtUpdate->bindValue(':id', $editId, PDO::PARAM_INT);
                $stmtUpdate->execute();

                if ($stmtUpdate->rowCount() === 0) {
                    $stmtCheck = $pdo->prepare('SELECT id FROM news WHERE id = :id LIMIT 1');
                    $stmtCheck->bindValue(':id', $editId, PDO::PARAM_INT);
                    $stmtCheck->execute();
                    if ($stmtCheck->fetch() === false) {
                        $errors[] = 'Запись с указанным id не найдена в базе данных.';
                    }
                }

                if (empty($errors)) {
                    header('Location: admin.php?updated=1', true, 303);
                    exit;
                }
            }
        }
    } elseif ($action === 'delete') {
        $rawDeleteId = $_POST['id'] ?? null;

        if ($rawDeleteId === null || $rawDeleteId === '') {
            $errors[] = 'Не указан идентификатор записи для удаления.';
        } elseif (is_array($rawDeleteId)) {
            $errors[] = 'Идентификатор записи для удаления должен быть числом, а не массивом.';
        } elseif (!is_string($rawDeleteId) || preg_match('/^[1-9]\d*$/', $rawDeleteId) !== 1) {
            $errors[] = 'Некорректный идентификатор записи для удаления.';
        } else {
            $deleteId = (int)$rawDeleteId;

            $stmtDelete = $pdo->prepare('DELETE FROM news WHERE id = :id');
            $stmtDelete->bindValue(':id', $deleteId, PDO::PARAM_INT);
            $stmtDelete->execute();

            if ($stmtDelete->rowCount() === 0) {
                $errors[] = 'Запись с ID #' . $deleteId . ' не найдена (возможно, она уже удалена).';
            } else {
                header('Location: admin.php?deleted=1', true, 303);
                exit;
            }
        }
    }
}

// Чтение актуального списка записей из БД
$stmtSelect = $pdo->query('SELECT id, title, content, created_at, level FROM news ORDER BY id ASC');
$news = $stmtSelect->fetchAll();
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
                    <strong>Ошибки при выполнении операции:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <p class="notice"><?= e($successMessage) ?></p>
            <?php endif; ?>

            <h2><?= $mode === 'edit' && $editId !== null ? 'Редактирование записи #' . (int)$editId : 'Новая запись' ?></h2>

            <form class="form" action="admin.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                <input type="hidden" name="action" value="<?= $mode === 'edit' ? 'update' : 'create' ?>" />
                <?php if ($mode === 'edit' && $editId !== null): ?>
                    <input type="hidden" name="id" value="<?= (int)$editId ?>" />
                <?php endif; ?>
                <label
                    >Название<input
                        name="title"
                        maxlength="120"
                        value="<?= e($formData['title']) ?>" /></label
                ><label
                    >Описание<textarea
                        name="content"
                        maxlength="3000"><?= e($formData['content']) ?></textarea></label
                ><label
                    >Уровень<select name="level">
                        <?php foreach ($allowedLevels as $levelOption): ?>
                            <option
                                value="<?= e($levelOption) ?>"
                                <?= $formData['level'] === $levelOption ? 'selected' : '' ?>>
                                <?= e($levelOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select></label
                ><button type="submit"><?= $mode === 'edit' ? 'Обновить запись' : 'Сохранить запись' ?></button>
                <?php if ($mode === 'edit'): ?>
                    <a href="admin.php">Отменить редактирование</a>
                <?php endif; ?>
            </form>

            <h2>Записи</h2>
            <p class="meta">
                Всего записей: <?= (int)getItemsCount($news) ?>. Средняя длина заголовка: <?= e((string)getAverageTitleLength($news)) ?>.
            </p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Название</th>
                            <th scope="col">Уровень</th>
                            <th scope="col">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news as $row): ?>
                            <?php $rowId = (int)$row['id']; ?>
                            <tr>
                                <td><?= $rowId ?></td>
                                <td><?= e((string)$row['title']) ?></td>
                                <td><?= e((string)$row['level']) ?></td>
                                <td>
                                    <a href="detail.php?id=<?= $rowId ?>">Открыть</a>
                                    <a href="admin.php?edit=<?= $rowId ?>">Редактировать</a>
                                    <form
                                        action="admin.php"
                                        method="post"
                                        onsubmit="return confirm('Удалить запись #<?= $rowId ?> «<?= e(addslashes((string)$row['title'])) ?>»?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                                        <input type="hidden" name="action" value="delete" />
                                        <input type="hidden" name="id" value="<?= $rowId ?>" />
                                        <button type="submit">Удалить запись</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>