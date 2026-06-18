CREATE DATABASE IF NOT EXISTS ClothingStore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ClothingStore;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS tblMessage;
DROP TABLE IF EXISTS tblSellerRequest;
DROP TABLE IF EXISTS `tblOrder`;
DROP TABLE IF EXISTS tblClothes;
DROP TABLE IF EXISTS tblUser;
DROP TABLE IF EXISTS tblAdmin;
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

CREATE TABLE tblAdmin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tblClothes (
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

CREATE TABLE `tblOrder` (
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

CREATE TABLE tblSellerRequest (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_name VARCHAR(140) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    request_status VARCHAR(60) NOT NULL DEFAULT 'Pending',
    admin_note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_request_user FOREIGN KEY (user_id) REFERENCES tblUser(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tblMessage (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    admin_id INT NULL,
    subject VARCHAR(160) NOT NULL,
    message_body TEXT NOT NULL,
    audience VARCHAR(30) NOT NULL DEFAULT 'Customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_message_user FOREIGN KEY (user_id) REFERENCES tblUser(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_message_admin FOREIGN KEY (admin_id) REFERENCES tblAdmin(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$
CREATE PROCEDURE seed_clothingstore()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE hash_value VARCHAR(255) DEFAULT '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';

    WHILE i <= 30 DO
        INSERT INTO tblUser (first_name, last_name, email, username, password_hash, phone, address, is_verified)
        VALUES (
            CONCAT('Customer', i),
            CONCAT('Surname', i),
            CONCAT('customer', i, '@example.com'),
            CONCAT('customer', i),
            hash_value,
            CONCAT('07', LPAD(i, 8, '0')),
            CONCAT(i, ' Commerce Road, Johannesburg'),
            IF(MOD(i, 4) = 0, 0, 1)
        );

        INSERT INTO tblAdmin (full_name, username, password_hash, email)
        VALUES (
            CONCAT('Admin User ', i),
            CONCAT('admin', i),
            hash_value,
            CONCAT('admin', i, '@clothingstore.test')
        );

        INSERT INTO tblClothes (item_name, category, size, colour, price, stock_quantity, brand, description, image_url)
        VALUES (
            CONCAT('Clothing Item ', i),
            ELT((MOD(i, 5) + 1), 'Jackets', 'Dresses', 'Pants', 'Tops', 'Hoodies'),
            ELT((MOD(i, 5) + 1), 'XS', 'S', 'M', 'L', 'XL'),
            ELT((MOD(i, 5) + 1), 'Black', 'White', 'Indigo', 'Olive', 'Charcoal'),
            150.00 + (i * 17.50),
            10 + i,
            ELT((MOD(i, 5) + 1), 'Urban Loom', 'Marula Studio', 'Threadline', 'Ink & Hem', 'Pacewear'),
            CONCAT('Quality clothing item ', i, ' with a clear brand, description, and catalogue image.'),
            'https://images.unsplash.com/photo-1523381210434-271e8be1f52b'
        );

        SET i = i + 1;
    END WHILE;

    SET i = 1;
    WHILE i <= 30 DO
        INSERT INTO `tblOrder` (user_id, clothes_id, quantity, order_status, order_date, total_amount)
        SELECT
            i,
            i,
            (MOD(i, 3) + 1),
            ELT((MOD(i, 4) + 1), 'Pending', 'Processing', 'Paid', 'Delivered'),
            DATE_ADD('2026-05-01', INTERVAL MOD(i, 28) DAY),
            price * (MOD(i, 3) + 1)
        FROM tblClothes
        WHERE clothes_id = i;

        SET i = i + 1;
    END WHILE;
END$$
DELIMITER ;

CALL seed_clothingstore();
DROP PROCEDURE seed_clothingstore;
