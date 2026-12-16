<?php
// Регистрация пользователя: валидация, проверка дубля email, хеш пароля и роль user на сервере
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Регистрация';

$formData = [
    'name'  => '',
    'email' => '',
];

$errors = [];
$registeredNotice = isset($_GET['registered']) && $_GET['registered'] === '1'
    ? 'Регистрация выполнена успешно. Теперь можно перейти на страницу входа.'
    : '';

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
                    <p><a href="register.php">Вернуться к регистрации</a></p>
                </main>
                <?php include __DIR__ . '/includes/footer.php'; ?>
            </body>
        </html>
        <?php
        exit;
    }

    $rawName = $_POST['name'] ?? null;
    $rawEmail = $_POST['email'] ?? null;
    $rawPassword = $_POST['password'] ?? null;
    $rawConfirmation = $_POST['confirmation'] ?? null;

    // Проверка типа входов до trim и преобразований
    if (!is_string($rawName)) {
        $errors[] = 'Поле «Имя» должно быть строкой.';
        $name = '';
    } else {
        $name = trim($rawName);
        $formData['name'] = $name;
    }

    if (!is_string($rawEmail)) {
        $errors[] = 'Поле «Email» должно быть строкой.';
        $email = '';
    } else {
        $email = mb_strtolower(trim($rawEmail), 'UTF-8');
        $formData['email'] = $email;
    }

    if (!is_string($rawPassword)) {
        $errors[] = 'Поле «Пароль» должно быть строкой.';
        $password = '';
    } else {
        $password = $rawPassword;
    }

    if (!is_string($rawConfirmation)) {
        $errors[] = 'Поле «Повтор пароля» должно быть строкой.';
        $confirmation = '';
    } else {
        $confirmation = $rawConfirmation;
    }

    // Проверка имени (2..80 символов)
    if (is_string($rawName)) {
        $nameLen = mb_strlen($name, 'UTF-8');
        if ($name === '') {
            $errors[] = 'Поле «Имя» обязательно для заполнения.';
        } elseif ($nameLen < 2 || $nameLen > 80) {
            $errors[] = 'Поле «Имя» должно содержать от 2 до 80 символов.';
        }
    }

    // Проверка email (до 191 символов и корректный формат)
    if (is_string($rawEmail)) {
        if ($email === '') {
            $errors[] = 'Поле «Email» обязательно для заполнения.';
        } elseif (mb_strlen($email, 'UTF-8') > 191 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Введите корректный адрес электронной почты (до 191 символа).';
        }
    }

    // Проверка пароля: строго 12..72 байта и совпадение с confirmation
    if (is_string($rawPassword) && is_string($rawConfirmation)) {
        $passwordBytes = strlen($password);
        if ($passwordBytes < 12 || $passwordBytes > 72) {
            $errors[] = 'Пароль должен занимать от 12 до 72 байт.';
        } elseif (!hash_equals($password, $confirmation)) {
            $errors[] = 'Пароль и повтор пароля не совпадают.';
        }
    }

    // Проверка уникальности email в таблице users
    if (empty($errors)) {
        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmtCheck->bindValue(':email', $email, PDO::PARAM_STR);
        $stmtCheck->execute();
        if ($stmtCheck->fetch() !== false) {
            $errors[] = 'Пользователь с таким email уже зарегистрирован.';
        }
    }

    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            $errors[] = 'Не удалось обработать пароль.';
        } else {
            // Роль 'user' задаётся только на сервере; любое $_POST['role'] игнорируется
            $role = 'user';

            try {
                $stmtInsert = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)'
                );
                $stmtInsert->bindValue(':name', $name, PDO::PARAM_STR);
                $stmtInsert->bindValue(':email', $email, PDO::PARAM_STR);
                $stmtInsert->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
                $stmtInsert->bindValue(':role', $role, PDO::PARAM_STR);
                $stmtInsert->execute();

                header('Location: register.php?registered=1', true, 303);
                exit;
            } catch (PDOException $e) {
                $sqlState = (string)$e->getCode();
                $driverCode = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
                if ($sqlState === '23000' || $driverCode === 1062) {
                    $errors[] = 'Пользователь с таким email уже зарегистрирован.';
                } else {
                    throw $e;
                }
            }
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

            <?php if ($registeredNotice !== ''): ?>
                <p class="notice"><?= e($registeredNotice) ?></p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="notice" role="alert">
                    <strong>Ошибки регистрации:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form" action="register.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                <label
                    >Имя<input
                        name="name"
                        required
                        minlength="2"
                        maxlength="80"
                        autocomplete="name"
                        value="<?= e($formData['name']) ?>" /></label
                ><label
                    >Email<input
                        name="email"
                        type="email"
                        required
                        maxlength="191"
                        autocomplete="email"
                        value="<?= e($formData['email']) ?>"
                    /><small>Email используется для входа.</small></label
                ><label
                    >Пароль<input
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        aria-describedby="password-hint"
                /></label>
                <p id="password-hint">
                    12–72 байта. Для первой проверки используйте латинские буквы и цифры.
                </p>
                <label
                    >Повтор пароля<input
                        name="confirmation"
                        type="password"
                        required
                        autocomplete="new-password" /></label
                ><button type="submit">Зарегистрироваться</button>
            </form>
            <p><a href="login.php">Уже есть учётная запись</a></p>
            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>