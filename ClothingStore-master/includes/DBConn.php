<?php
declare(strict_types=1);

$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_NAME = getenv('DB_NAME') ?: 'ClothingStore';

function db(bool $selectDatabase = true): mysqli
{
    global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;

    $connection = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $selectDatabase ? $DB_NAME : '');

    if ($connection->connect_errno) {
        die('Database connection failed: ' . htmlspecialchars($connection->connect_error));
    }

    $connection->set_charset('utf8mb4');
    return $connection;
}

function ensure_database(): void
{
    global $DB_NAME;

    $connection = db(false);
    $safeName = $connection->real_escape_string($DB_NAME);
    $connection->query("CREATE DATABASE IF NOT EXISTS `$safeName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $connection->close();
}
