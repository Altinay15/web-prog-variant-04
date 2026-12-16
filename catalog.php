<?php
// Загрузка конфигурации, функций, фильтрация, сортировка и пагинация записей из БД
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Новости';
$perPage = 6;
$allowedLevels = ['Колледж', 'Город', 'Регион'];
$sortWhitelist = [
    'new'   => 'created_at DESC, id DESC',
    'old'   => 'created_at ASC, id ASC',
    'title' => 'title ASC, id ASC',
];

$statusCode = 200;
$badRequestErrors = [];

$rawQ = $_GET['q'] ?? '';
$rawLevel = $_GET['level'] ?? '';
$rawDate = $_GET['date'] ?? '';
$rawSort = $_GET['sort'] ?? 'new';
$rawPage = $_GET['page'] ?? '1';

// Проверка типов параметров до trim и приведения типов (параметры-массивы -> 400)
if (is_array($rawQ)) {
    $badRequestErrors[] = 'Параметр поиска q должен быть строкой, а не массивом.';
    $q = '';
} else {
    $q = trim((string)$rawQ);
}

if (is_array($rawLevel)) {
    $badRequestErrors[] = 'Параметр level должен быть строкой, а не массивом.';
    $level = '';
} else {
    $level = trim((string)$rawLevel);
}

if (is_array($rawDate)) {
    $badRequestErrors[] = 'Параметр date должен быть строкой, а не массивом.';
    $date = '';
} else {
    $date = trim((string)$rawDate);
}

if (is_array($rawSort)) {
    $badRequestErrors[] = 'Параметр sort должен быть строкой, а не массивом.';
    $sort = 'new';
} else {
    $sort = trim((string)$rawSort);
}

if (is_array($rawPage)) {
    $badRequestErrors[] = 'Параметр page должен быть целым числом, а не массивом.';
    $page = 1;
} else {
    $pageStr = trim((string)$rawPage);
    if ($pageStr === '') {
        $page = 1;
    } elseif (preg_match('/^-?\d+$/', $pageStr) !== 1) {
        $badRequestErrors[] = 'Некорректный формат параметра page.';
        $page = 1;
    } elseif ((int)$pageStr < 1) {
        $badRequestErrors[] = 'Параметр page должен быть положительным целым числом (не меньше 1).';
        $page = 1;
    } else {
        $page = (int)$pageStr;
    }
}

// Проверка длины q (максимум 100 символов -> 400)
if ($q !== '' && mb_strlen($q, 'UTF-8') > 100) {
    $badRequestErrors[] = 'Строка поиска q не должна превышать 100 символов.';
}

// Проверка допустимого значения level (если указано)
if ($level !== '' && !in_array($level, $allowedLevels, true)) {
    $badRequestErrors[] = 'Недопустимое значение фильтра level.';
}

// Проверка формата даты YYYY-MM-DD (если указана)
if ($date !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    $isValidDate = $dt !== false && $dt->format('Y-m-d') === $date;
    if (!$isValidDate) {
        $badRequestErrors[] = 'Некорректный формат даты (ожидается ГГГГ-ММ-ДД).';
    }
}

// Проверка sort по белому списку (неизвестное значение -> 400)
if ($sort === '') {
    $sort = 'new';
} elseif (!array_key_exists($sort, $sortWhitelist)) {
    $badRequestErrors[] = 'Недопустимое значение параметра сортировки sort.';
}

$news = [];
$totalFiltered = 0;
$totalPages = 1;

function buildCatalogUrl(int $targetPage, string $q, string $level, string $date, string $sort): string
{
    $query = [
        'page' => $targetPage,
        'sort' => $sort,
    ];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($level !== '') {
        $query['level'] = $level;
    }
    if ($date !== '') {
        $query['date'] = $date;
    }
    return 'catalog.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

if (!empty($badRequestErrors)) {
    $statusCode = 400;
    http_response_code(400);
} else {
    $whereSql = [];
    $params = [];

    if ($q !== '') {
        $whereSql[] = 'title LIKE :q';
        $params[':q'] = '%' . $q . '%';
    }

    if ($level !== '') {
        $whereSql[] = 'level = :level';
        $params[':level'] = $level;
    }

    if ($date !== '') {
        $whereSql[] = 'DATE(created_at) = :date';
        $params[':date'] = $date;
    }

    $whereClause = '';
    if (!empty($whereSql)) {
        $whereClause = ' WHERE ' . implode(' AND ', $whereSql);
    }

    // Подсчёт количества записей по тем же фильтрам
    $countSql = 'SELECT COUNT(*) FROM news' . $whereClause;
    $stmtCount = $pdo->prepare($countSql);
    foreach ($params as $placeholder => $value) {
        $stmtCount->bindValue($placeholder, $value, PDO::PARAM_STR);
    }
    $stmtCount->execute();
    $totalFiltered = (int)$stmtCount->fetchColumn();

    $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;
    $orderBy = $sortWhitelist[$sort];

    $sql = 'SELECT id, title, content, created_at, level FROM news'
        . $whereClause
        . ' ORDER BY ' . $orderBy
        . ' LIMIT :limit OFFSET :offset';

    $stmt = $pdo->prepare($sql);
    foreach ($params as $placeholder => $value) {
        $stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $news = $stmt->fetchAll();
}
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

            <?php if ($statusCode === 400): ?>
                <div class="notice" role="alert">
                    <strong>Ошибка 400 — Некорректные параметры запроса:</strong>
                    <ul>
                        <?php foreach ($badRequestErrors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="filters" action="catalog.php" method="get">
                <input type="hidden" name="page" value="1" />
                <label
                    >Поиск<input
                        type="search"
                        name="q"
                        maxlength="100"
                        placeholder="Название записи"
                        value="<?= e($q) ?>" /></label
                ><label
                    >Уровень<select name="level">
                        <option value="">Все уровни</option>
                        <?php foreach ($allowedLevels as $levelOption): ?>
                            <option
                                value="<?= e($levelOption) ?>"
                                <?= $level === $levelOption ? 'selected' : '' ?>>
                                <?= e($levelOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select></label
                ><label
                    >Дата<input
                        type="date"
                        name="date"
                        value="<?= e($date) ?>" /></label
                ><label
                    >Порядок<select name="sort">
                        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Сначала новые</option>
                        <option value="old" <?= $sort === 'old' ? 'selected' : '' ?>>Сначала старые</option>
                        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>По названию</option>
                    </select></label
                ><button type="submit">Найти</button>
            </form>

            <?php if ($statusCode === 200): ?>
                <p class="meta" id="search-note">
                    Найдено записей: <?= (int)$totalFiltered ?>. На странице: <?= (int)getItemsCount($news) ?>. Средняя длина заголовка на странице: <?= e((string)getAverageTitleLength($news)) ?>.
                </p>

                <?php if (empty($news)): ?>
                    <p class="notice">Ничего не найдено</p>
                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($news as $item): ?>
                            <article class="card">
                                <span class="tag"><?= e((string)$item['level']) ?></span>
                                <p class="meta"><?= e(getLevelBadge((string)$item['level'])) ?></p>
                                <h2><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e((string)$item['title']) ?></a></h2>
                                <p class="meta"><time datetime="<?= e((string)$item['created_at']) ?>"><?= e((string)$item['created_at']) ?></time></p>
                                <p><?= e((string)$item['content']) ?></p>
                                <a href="detail.php?id=<?= (int)$item['id'] ?>">Подробнее</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <nav aria-label="Пагинация">
                    <?php if (empty($news)): ?>
                        <span aria-current="page">Нет страниц для перехода</span>
                    <?php else: ?>
                        <?php if ($page > 1): ?>
                            <a href="<?= e(buildCatalogUrl($page - 1, $q, $level, $date, $sort)) ?>">Назад</a>
                        <?php endif; ?>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === $page): ?>
                                <span aria-current="page">Страница <?= $p ?> из <?= $totalPages ?></span>
                            <?php else: ?>
                                <a href="<?= e(buildCatalogUrl($p, $q, $level, $date, $sort)) ?>">Страница <?= $p ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e(buildCatalogUrl($page + 1, $q, $level, $date, $sort)) ?>">Вперёд</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

            <p class="notice">
                УУчебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
        <script src="catalog.js"></script>
    </body>
</html>