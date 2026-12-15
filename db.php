<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $env = loadEnv(__DIR__ . '/.env');

    $host    = $env['DB_HOST'];
    $port    = (int)$env['DB_PORT'];
    $dbname  = $env['DB_NAME'];
    $user    = $env['DB_USER'];
    $pass    = $env['DB_PASS'];
    $charset = $env['DB_CHARSET'];

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset};";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Ошибка подключения к БД: ' . $e->getMessage());
    }

    return $pdo;
}
