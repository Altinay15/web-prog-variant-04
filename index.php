<?php
// Подключение конфигурации, функций и массива данных варианта
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/data/info.php';

$pageTitle = 'Главная';

$totalCount = getItemsCount($news);
$avgTitleLength = getAverageTitleLength($news);
$latestNews = array_slice($news, -3);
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
            <section class="hero">
                <h1><?= e((string)$siteTitle) ?></h1>
                <p>Материалы, конференции и исследования по уровням: колледж, город, регион.</p>
                <a class="button" href="catalog.php">Открыть каталог</a>
            </section>

            <h2>Последние записи</h2>
            <div class="grid">
                <?php foreach ($latestNews as $item): ?>
                    <article class="card">
                        <span class="tag"><?= e((string)$item['level']) ?></span>
                        <h2>
                            <a href="detail.php?id=<?= (int)$item['id'] ?>">
                                <?= e((string)$item['title']) ?>
                            </a>
                        </h2>
                        <p class="meta">
                            <time datetime="<?= e((string)$item['created_at']) ?>">
                                <?= e((string)$item['created_at']) ?>
                            </time>
                        </p>
                        <p><?= e((string)$item['content']) ?></p>
                        <a href="detail.php?id=<?= (int)$item['id'] ?>">Подробнее</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <h2>Статистика</h2>
            <ul>
                <li>Всего записей: <?= (int)$totalCount ?></li>
                <li>Средняя длина заголовка: <?= e((string)$avgTitleLength) ?> символов</li>
            </ul>

            <h2>О проекте</h2>
            <p><?= e((string)$siteTitle) ?> — учебный проект на PHP.</p>
            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>