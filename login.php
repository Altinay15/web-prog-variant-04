<?php
// Вход пользователя: проверка CSRF, пароля через password_verify и обновление ID сессии
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Вход';

// Если пользователь уже вошёл, сразу направляем в профиль
if (isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
    header('Location: profile.php', true, 303);
    exit;
}

$emailValue = '';
$errors = [];
$infoMessage = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $infoMessage = 'Регистрация завершена. Войдите с указанными email и паролем.';
} elseif (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $infoMessage = 'Вы вышли из аккаунта.';
} elseif (isset($_GET['auth_required']) && $_GET['auth_required'] === '1') {
    $infoMessage = 'Для просмотра профиля необходимо войти в систему.';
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
                    <p class="notice">Запрос отклонён из-за неверного или отсутствующего токена безопасности.</p>
                    <p><a href="login.php">Вернуться ко входу</a></p>
                </main>
                <?php include __DIR__ . '/includes/footer.php'; ?>
            </body>
        </html>
        <?php
        exit;
    }

    $rawEmail = $_POST['email'] ?? null;
    $rawPassword = $_POST['password'] ?? null;

    if (!is_string($rawEmail)) {
        $errors[] = 'Неверный email или пароль.';
        $email = '';
    } else {
        $email = mb_strtolower(trim($rawEmail), 'UTF-8');
        $emailValue = $email;
    }

    if (!is_string($rawPassword)) {
        $errors[] = 'Неверный email или пароль.';
        $password = '';
    } else {
        $password = $rawPassword;
    }

    if ($email === '' || $password === '') {
        $errors[] = 'Неверный email или пароль.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch();

        $hash = is_array($user) ? (string)($user['password_hash'] ?? '') : '';
        if (!is_array($user) || $hash === '' || !password_verify($password, $hash)) {
            // Единое сообщение при несуществующем email и при неверном пароле
            $errors[] = 'Неверный email или пароль.';
        } else {
            // Обновляем идентификатор сессии после успешного входа
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = (string)$user['name'];
            $_SESSION['user_email'] = (string)$user['email'];
            $_SESSION['user_role'] = (string)$user['role'];

            header('Location: profile.php', true, 303);
            exit;
        }
    }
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

            <?php if ($infoMessage !== ''): ?>
                <p class="notice"><?= e($infoMessage) ?></p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="notice" role="alert">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form" action="login.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                <label
                    >Email<input
                        type="email"
                        name="email"
                        required
                        autocomplete="username"
                        value="<?= e($emailValue) ?>" /></label
                ><label
                    >Пароль<input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password" /></label
                ><button type="submit">Войти</button>
            </form>
            <p><a href="register.php">Создать учётную запись</a></p>
            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>