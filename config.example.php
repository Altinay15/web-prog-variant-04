<?php

// Пример конфигурации проекта: перед запуском скопируйте в config.php и укажите свои параметры БД
$siteTitle = 'Научные новости';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$dbHost = '127.0.0.1';
$dbName = 'your_database_name';
$dbUser = 'your_db_user';
$dbPass = 'your_db_password';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);ё