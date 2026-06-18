<?php
declare(strict_types=1);

function run_sql(mysqli $connection, string $sql): void
{
    if (!$connection->multi_query($sql)) {
        die('SQL failed: ' . htmlspecialchars($connection->error));
    }

    do {
        if ($result = $connection->store_result()) {
            $result->free();
        }
    } while ($connection->more_results() && $connection->next_result());
}

function create_schema(mysqli $connection, bool $dropExisting = false): void
{
    if ($dropExisting) {
        run_sql($connection, '
            SET FOREIGN_KEY_CHECKS = 0;
            DROP TABLE IF EXISTS tblMessage;
            DROP TABLE IF EXISTS tblSellerRequest;
            DROP TABLE IF EXISTS `tblOrder`;
            DROP TABLE IF EXISTS tblClothes;
            DROP TABLE IF EXISTS tblUser;
            DROP TABLE IF EXISTS tblAdmin;
            SET FOREIGN_KEY_CHECKS = 1;
        ');
    }

    run_sql($connection, '
        CREATE TABLE IF NOT EXISTS tblUser (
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

        CREATE TABLE IF NOT EXISTS tblAdmin (
            admin_id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            username VARCHAR(80) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            email VARCHAR(160) NOT NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS tblClothes (
            clothes_id INT AUTO_INCREMENT PRIMARY KEY,
            item_name VARCHAR(140) NOT NULL,
            category VARCHAR(80) NOT NULL,
            size VARCHAR(20) NOT NULL,
            colour VARCHAR(40) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            stock_quantity INT NOT NULL DEFAULT 0,
            brand VARCHAR(100) NOT NULL,
            description TEXT NULL,
            image_url VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS `tblOrder` (
            order_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            clothes_id INT NOT NULL,
            quantity INT NOT NULL,
            order_status VARCHAR(60) NOT NULL,
            order_date DATE NOT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES tblUser(user_id) ON DELETE CASCADE,
            CONSTRAINT fk_order_clothes FOREIGN KEY (clothes_id) REFERENCES tblClothes(clothes_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS tblSellerRequest (
            request_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            item_name VARCHAR(140) NOT NULL,
            brand VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            image_url VARCHAR(255) NOT NULL,
            request_status VARCHAR(60) NOT NULL DEFAULT "Pending",
            admin_note TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_request_user FOREIGN KEY (user_id) REFERENCES tblUser(user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS tblMessage (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            admin_id INT NULL,
            subject VARCHAR(160) NOT NULL,
            message_body TEXT NOT NULL,
            audience VARCHAR(30) NOT NULL DEFAULT "Customer",
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_message_user FOREIGN KEY (user_id) REFERENCES tblUser(user_id) ON DELETE CASCADE,
            CONSTRAINT fk_message_admin FOREIGN KEY (admin_id) REFERENCES tblAdmin(admin_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ');
}

function load_users_from_file(mysqli $connection, string $file): int
{
    $count = 0;
    $statement = $connection->prepare(
        'INSERT INTO tblUser (first_name, last_name, email, username, password_hash, phone, address, is_verified)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        [$firstName, $lastName, $email, $username, $password, $phone, $address, $verified] = array_map('trim', explode('|', $line));
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $isVerified = (int) $verified;
        $statement->bind_param('sssssssi', $firstName, $lastName, $email, $username, $hash, $phone, $address, $isVerified);
        $statement->execute();
        $count++;
    }

    return $count;
}

function load_admins_from_file(mysqli $connection, string $file): int
{
    $count = 0;
    $statement = $connection->prepare('INSERT INTO tblAdmin (full_name, username, password_hash, email) VALUES (?, ?, ?, ?)');

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        [$fullName, $username, $password, $email] = array_map('trim', explode('|', $line));
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $statement->bind_param('ssss', $fullName, $username, $hash, $email);
        $statement->execute();
        $count++;
    }

    return $count;
}

function load_clothes_from_file(mysqli $connection, string $file): int
{
    $count = 0;
    $statement = $connection->prepare(
        'INSERT INTO tblClothes (item_name, category, size, colour, price, stock_quantity, brand, description, image_url)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) >= 9) {
            [$item, $category, $size, $colour, $price, $stock, $brand, $description, $imageUrl] = $parts;
        } else {
            [$item, $category, $size, $colour, $price, $stock, $imageUrl] = $parts;
            $brand = 'ClothingStore';
            $description = $item . ' in ' . strtolower($colour) . ', available in size ' . $size . '.';
        }
        $price = (float) $price;
        $stock = (int) $stock;
        $statement->bind_param('ssssdisss', $item, $category, $size, $colour, $price, $stock, $brand, $description, $imageUrl);
        $statement->execute();
        $count++;
    }

    return $count;
}

function load_orders_from_file(mysqli $connection, string $file): int
{
    $count = 0;
    $statement = $connection->prepare(
        'INSERT INTO `tblOrder` (user_id, clothes_id, quantity, order_status, order_date, total_amount)
         SELECT u.user_id, c.clothes_id, ?, ?, ?, c.price * ?
         FROM tblUser u, tblClothes c
         WHERE u.username = ? AND c.item_name = ?
         LIMIT 1'
    );

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        [$username, $item, $quantity, $status, $date] = array_map('trim', explode('|', $line));
        $quantity = (int) $quantity;
        $statement->bind_param('ississ', $quantity, $status, $date, $quantity, $username, $item);
        $statement->execute();
        $count++;
    }

    return $count;
}
