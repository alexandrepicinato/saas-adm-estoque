<?php
$configPath = __DIR__ . '/../config.php';
if (!file_exists($configPath)) {
    $configPath = __DIR__ . '/../config.example.php';
}
$config = require $configPath;
date_default_timezone_set($config['timezone'] ?? 'America/Sao_Paulo');

function db(): PDO
{
    static $pdo = null;
    global $config;
    if ($pdo instanceof PDO) return $pdo;
    $charset = $config['db_charset'] ?? 'utf8mb4';
    $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset={$charset}";
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
