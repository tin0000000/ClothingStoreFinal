<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/DBConn.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function show_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    foreach ($_SESSION['flash'] as $item) {
        echo '<div class="alert alert-' . e($item['type']) . '">' . e($item['message']) . '</div>';
    }

    unset($_SESSION['flash']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function require_user(): void
{
    if (!current_user()) {
        flash('error', 'Please log in before viewing your account.');
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    if (!current_admin()) {
        flash('error', 'Please log in with administrator rights.');
        header('Location: admin_login.php');
        exit;
    }
}

function fetch_user_by_username(mysqli $connection, string $username): ?array
{
    $statement = $connection->prepare('SELECT * FROM tblUser WHERE username = ? LIMIT 1');
    $statement->bind_param('s', $username);
    $statement->execute();
    $result = $statement->get_result();
    return $result->fetch_assoc() ?: null;
}

function column_exists(mysqli $connection, string $table, string $column): bool
{
    $statement = $connection->prepare(
        'SELECT COUNT(*) AS found
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $statement->bind_param('ss', $table, $column);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    return (int) ($row['found'] ?? 0) > 0;
}

function ensure_final_schema(mysqli $connection): void
{
    if (!column_exists($connection, 'tblClothes', 'brand')) {
        $connection->query("ALTER TABLE tblClothes ADD brand VARCHAR(100) NOT NULL DEFAULT 'ClothingStore' AFTER stock_quantity");
    }

    if (!column_exists($connection, 'tblClothes', 'description')) {
        $connection->query("ALTER TABLE tblClothes ADD description TEXT NULL AFTER brand");
    }

    $connection->query("
        CREATE TABLE IF NOT EXISTS tblSellerRequest (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $connection->query("
        CREATE TABLE IF NOT EXISTS tblMessage (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            admin_id INT NULL,
            subject VARCHAR(160) NOT NULL,
            message_body TEXT NOT NULL,
            audience VARCHAR(30) NOT NULL DEFAULT 'Customer',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_message_user FOREIGN KEY (user_id) REFERENCES tblUser(user_id) ON DELETE CASCADE,
            CONSTRAINT fk_message_admin FOREIGN KEY (admin_id) REFERENCES tblAdmin(admin_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function page_header(string $title): void
{
    $user = current_user();
    $admin = current_admin();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | ClothingStore</title>
        <link rel="stylesheet" href="assets/styles.css">
    </head>
    <body>
    <header class="site-header">
        <a class="brand" href="index.php">ClothingStore</a>
        <nav>
            <a href="index.php">Home</a>
            <a href="catalog.php">Shop</a>
            <?php if ($user): ?>
                <a href="cart.php">Cart</a>
                <a href="seller_request.php">Sell</a>
                <a href="dashboard.php">Dashboard</a>
            <?php else: ?>
                <a href="register.php">Register</a>
                <a href="login.php">Login</a>
            <?php endif; ?>
            <?php if ($admin): ?>
                <a href="admin.php">Admin</a>
            <?php else: ?>
                <a href="admin_login.php">Admin</a>
            <?php endif; ?>
            <a href="source.php">Code</a>
            <?php if ($user || $admin): ?>
                <a href="logout.php">Logout</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="page-shell">
    <?php show_flash(); ?>
    <?php
}

function page_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">
        Prototype built for WEDE6021 POE Part 2.
    </footer>
    </body>
    </html>
    <?php
}
