<?php
require_once __DIR__ . '/../includes/DBConn.php';
require_once __DIR__ . '/schema.php';

ensure_database();
$connection = db();
create_schema($connection, true);

$users = load_users_from_file($connection, __DIR__ . '/../userData.txt');
$admins = load_admins_from_file($connection, __DIR__ . '/../adminData.txt');
$clothes = load_clothes_from_file($connection, __DIR__ . '/../clothesData.txt');
$orders = load_orders_from_file($connection, __DIR__ . '/../orderData.txt');

echo "Loaded {$users} users, {$admins} admins, {$clothes} clothes records, and {$orders} orders from the text files.";
