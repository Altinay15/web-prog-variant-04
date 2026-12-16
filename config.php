<?php

// Название проекта, настройки подключения к БД variant_04 и запуск сессии
$siteTitle = 'Научные новости';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$dbHost = '127.0.0.1';
$dbName = 'variant_04';
$dbUser = 'root';
$dbPass = 'root';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);