<?php
// Личный профиль текущего пользователя и безопасный выход по POST с CSRF
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Личный профиль';

// Обработка выхода только через POST с проверкой CSRF-токена
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawAction = $_POST['action'] ?? '';
    $action = is_string($rawAction) ? trim($rawAction) : '';

    if ($action === 'logout') {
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
                        <p class="notice">Запрос на выход отклонён из-за неверного токена безопасности.</p>
                        <p><a href="profile.php">Вернуться в профиль</a></p>
                    </main>
                    <?php include __DIR__ . '/includes/footer.php'; ?>
                </body>
            </html>
            <?php
            exit;
        }

        // Очищаем данные сессии и перевыпускаем ID сессии при выходе
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => (bool)$params['secure'],
                    'httponly' => (bool)$params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }
        session_destroy();

        header('Location: login.php?logged_out=1', true, 303);
        exit;
    }
}

// Гость перенаправляется на страницу входа
$sessionUserId = $_SESSION['user_id'] ?? null;
if (!is_int($sessionUserId) || $sessionUserId <= 0) {
    header('Location: login.php?auth_required=1', true, 303);
    exit;
}

// Берём данные строго по текущему авторизованному user_id из сессии (игнорируем чужие id в GET/POST)
$stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1');
$stmt->bindValue(':id', $sessionUserId, PDO::PARAM_INT);
$stmt->execute();
$currentUser = $stmt->fetch();

if (!is_array($currentUser)) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?auth_required=1', true, 303);
    exit;
}

$_SESSION['user_role'] = (string)$currentUser['role'];
$_SESSION['user_name'] = (string)$currentUser['name'];
$_SESSION['user_email'] = (string)$currentUser['email'];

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
            <dl>
                <dt>Имя</dt>
                <dd><?= e((string)$currentUser['name']) ?></dd>
                <dt>Email</dt>
                <dd><?= e((string)$currentUser['email']) ?></dd>
                <dt>Роль</dt>
                <dd><?= e((string)$currentUser['role']) ?></dd>
            </dl>
            <p><a href="saved.php">Избранное</a></p>
            <form action="profile.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                <input type="hidden" name="action" value="logout" />
                <button type="submit">Выйти</button>
            </form>
            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>