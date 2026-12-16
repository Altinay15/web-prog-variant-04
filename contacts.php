<?php
// Загрузка конфигурации, функций и списка контактов из БД
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Контакты';

$stmt = $pdo->query('SELECT id, name, email, address, working_hours FROM contacts ORDER BY id ASC');
$contacts = $stmt->fetchAll();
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
            <div class="grid">
                <?php foreach ($contacts as $contact): ?>
                    <section>
                        <h2><?= e((string)$contact['name']) ?></h2>
                        <p>
                            <a href="mailto:<?= e((string)$contact['email']) ?>">
                                <?= e((string)$contact['email']) ?>
                            </a>
                        </p>
                        <p><?= e((string)$contact['address']) ?></p>
                        <p><?= e((string)$contact['working_hours']) ?></p>
                    </section>
                <?php endforeach; ?>
            </div>
            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>