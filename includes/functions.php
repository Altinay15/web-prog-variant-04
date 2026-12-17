<?php

// Подготовка вспомогательных функций для вывода, статистики и отметки уровня новости
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getItemsCount(array $items): int
{
    return count($items);
}

function getAverageTitleLength(array $items): float
{
    if (empty($items)) {
        return 0.0;
    }

    $totalLength = 0;
    foreach ($items as $item) {
        $title = (string)($item['title'] ?? '');
        $totalLength += mb_strlen($title, 'UTF-8');
    }

    return round($totalLength / count($items), 1);
}
// test
// Текстовая отметка по уровню новости: Колледж — внутренний, Город — городской, Регион — региональный
function getLevelBadge(string $level): string
{
    return match ($level) {
        'Колледж' => 'Внутренний уровень',
        'Город'   => 'Муниципальный масштаб',
        'Регион'  => 'Региональный уровень',
        default   => 'Уровень не указан',
    };
}

// Генерация и проверка CSRF-токена в сессии
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}