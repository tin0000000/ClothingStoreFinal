<?php
require_once __DIR__ . '/../includes/DBConn.php';
require_once __DIR__ . '/schema.php';

ensure_database();
$connection = db();

run_sql($connection, '
    SET FOREIGN_KEY_CHECKS = 0;
    DROP TABLE IF EXISTS tblMessage;
    DROP TABLE IF EXISTS tblSellerRequest;
    DROP TABLE IF EXISTS `tblOrder`;
    DROP TABLE IF EXISTS tblUser;
    SET FOREIGN_KEY_CHECKS = 1;

    CREATE TABLE tblUser (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(80) NOT NULL,
        last_name VARCHAR(80) NOT NULL,
        email VARCHAR(160) NOT NULL UNIQUE,
        username VARCHAR(80) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        address VARCHAR(255) NOT NULL,
        is_verified TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
');

$loaded = load_users_from_file($connection, __DIR__ . '/../userData.txt');
echo "tblUser was recreated and loaded with {$loaded} users from userData.txt.";
