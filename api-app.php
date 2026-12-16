<?php
// Страница клиентской работы с JSON API через fetch без перезагрузки
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Новости без перезагрузки';
$allowedLevels = ['Колледж', 'Город', 'Регион'];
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
            <p>Загрузка (публично), добавление и удаление (для администратора) через fetch и JSON API.</p>

            <p id="api-status" role="status" aria-live="polite">Ожидание действия.</p>
            <button type="button" id="load-news-btn">Загрузить записи</button>
            <div id="api-list" class="grid"></div>

            <h2>Добавить запись</h2>
            <form class="form" id="create-news-form" action="api-news.php" method="post">
                <input type="hidden" id="news-csrf" name="csrf_token" value="<?= e($csrfToken) ?>" />
                <label
                    >Название<input
                        id="news-title"
                        name="title"
                        required
                        minlength="3"
                        maxlength="120" /></label
                ><label
                    >Описание<textarea
                        id="news-content"
                        name="content"
                        required
                        minlength="20"
                        maxlength="3000"></textarea></label
                ><label
                    >Уровень<select id="news-level" name="level">
                        <?php foreach ($allowedLevels as $levelOption): ?>
                            <option value="<?= e($levelOption) ?>"><?= e($levelOption) ?></option>
                        <?php endforeach; ?>
                    </select></label
                ><button type="submit" id="submit-news-btn">Добавить</button>
            </form>

            <p class="notice">
                Учебный проект на PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>

        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = 'api-news.php';
            const statusEl = document.getElementById('api-status');
            const listEl = document.getElementById('api-list');
            const loadBtn = document.getElementById('load-news-btn');
            const formEl = document.getElementById('create-news-form');
            const csrfInput = document.getElementById('news-csrf');
            const titleInput = document.getElementById('news-title');
            const contentInput = document.getElementById('news-content');
            const levelSelect = document.getElementById('news-level');
            const submitBtn = document.getElementById('submit-news-btn');

            function setStatus(message, isError = false) {
                statusEl.textContent = message;
                statusEl.dataset.state = isError ? 'error' : 'info';
            }

            function renderEmptyState() {
                listEl.textContent = '';
                const emptyP = document.createElement('p');
                emptyP.className = 'notice';
                emptyP.textContent = 'Записей пока нет.';
                listEl.appendChild(emptyP);
            }

            function createCardElement(item) {
                const article = document.createElement('article');
                article.className = 'card';
                article.dataset.id = String(item.id ?? '');

                const badge = document.createElement('span');
                badge.className = 'tag';
                badge.textContent = String(item.level ?? '');

                const note = document.createElement('p');
                note.className = 'meta';
                note.textContent = String(item.level_note ?? '');

                const heading = document.createElement('h3');
                heading.textContent = String(item.title ?? '');

                const dateP = document.createElement('p');
                dateP.className = 'meta';
                dateP.textContent = String(item.created_at ?? '');

                const bodyP = document.createElement('p');
                bodyP.textContent = String(item.content ?? '');

                const deleteBtn = document.createElement('button');
                deleteBtn.type = 'button';
                deleteBtn.textContent = 'Удалить';
                deleteBtn.addEventListener('click', () => {
                    deleteItem(item.id, deleteBtn);
                });

                article.append(badge, note, heading, dateP, bodyP, deleteBtn);
                return article;
            }

            function renderItems(items) {
                listEl.textContent = '';
                if (!Array.isArray(items) || items.length === 0) {
                    renderEmptyState();
                    return;
                }

                const fragment = document.createDocumentFragment();
                items.forEach((item) => {
                    fragment.appendChild(createCardElement(item));
                });
                listEl.appendChild(fragment);
            }

            async function parseJsonSafe(response) {
                const text = await response.text();
                try {
                    return JSON.parse(text);
                } catch (_) {
                    throw new Error('Сервер вернул некорректный JSON (HTTP ' + response.status + ').');
                }
            }

            async function loadItems() {
                setStatus('Загрузка записей...');
                loadBtn.disabled = true;

                try {
                    const response = await fetch(endpoint, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await parseJsonSafe(response);

                    if (!response.ok || !data.ok) {
                        throw new Error(data.error || ('Ошибка загрузки (HTTP ' + response.status + ')'));
                    }

                    renderItems(data.items);
                    setStatus('Загружено записей: ' + String(data.count ?? 0) + '.');
                } catch (err) {
                    setStatus('Ошибка: ' + err.message, true);
                } finally {
                    loadBtn.disabled = false;
                }
            }

            async function deleteItem(id, buttonEl) {
                const numericId = Number(id);
                if (!Number.isInteger(numericId) || numericId <= 0) {
                    setStatus('Ошибка: некорректный идентификатор записи.', true);
                    return;
                }

                setStatus('Удаление записи #' + String(numericId) + '...');
                buttonEl.disabled = true;

                try {
                    const response = await fetch(endpoint + '?id=' + encodeURIComponent(String(numericId)), {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-Token': csrfInput.value,
                        },
                    });
                    const data = await parseJsonSafe(response);

                    if (!response.ok || !data.ok) {
                        throw new Error(data.error || ('Ошибка удаления (HTTP ' + response.status + ')'));
                    }

                    const cardToRemove = listEl.querySelector('article[data-id="' + String(numericId) + '"]');
                    if (cardToRemove) {
                        cardToRemove.remove();
                    }

                    if (listEl.querySelectorAll('article.card').length === 0) {
                        renderEmptyState();
                    }

                    setStatus('Запись #' + String(numericId) + ' удалена.');
                } catch (err) {
                    setStatus('Ошибка: ' + err.message, true);
                    buttonEl.disabled = false;
                }
            }

            formEl.addEventListener('submit', async (event) => {
                event.preventDefault();

                const payload = {
                    title: titleInput.value.trim(),
                    content: contentInput.value.trim(),
                    level: levelSelect.value,
                    csrf_token: csrfInput.value,
                };

                setStatus('Отправка записи...');
                submitBtn.disabled = true;

                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json; charset=utf-8',
                            'Accept': 'application/json',
                            'X-CSRF-Token': csrfInput.value,
                        },
                        body: JSON.stringify(payload),
                    });
                    const data = await parseJsonSafe(response);

                    if (!response.ok || !data.ok || !data.item) {
                        throw new Error(data.error || ('Ошибка сохранения (HTTP ' + response.status + ')'));
                    }

                    const emptyNotice = listEl.querySelector('p.notice');
                    if (emptyNotice && listEl.querySelectorAll('article.card').length === 0) {
                        listEl.textContent = '';
                    }

                    const newCard = createCardElement(data.item);
                    listEl.prepend(newCard);

                    titleInput.value = '';
                    contentInput.value = '';
                    setStatus('Запись добавлена без перезагрузки страницы.');
                } catch (err) {
                    setStatus('Ошибка: ' + err.message, true);
                } finally {
                    submitBtn.disabled = false;
                }
            });

            loadBtn.addEventListener('click', loadItems);
            loadItems();
        });
        </script>
    </body>
</html>