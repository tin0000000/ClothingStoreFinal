<?php
require_once __DIR__ . '/includes/auth.php';

$files = [
    'includes/DBConn.php',
    'register.php',
    'login.php',
    'dashboard.php',
    'catalog.php',
    'cart.php',
    'seller_request.php',
    'admin_login.php',
    'admin.php',
    'assets/styles.css',
    'database/schema.php',
    'database/createTable.php',
    'database/createData.php',
    'database/loadClothingStore.php',
];

page_header('Source Code');
?>
<h1 class="page-title">Prototype Code</h1>
<p class="lead">The PHP source below shows registration, login, customer shopping, cart checkout, seller requests, administrator CRUD, communication, and database loading.</p>

<section class="code-list">
    <?php foreach ($files as $file): ?>
        <article class="panel">
            <h2><?= e($file) ?></h2>
            <pre><code><?= e(file_get_contents(__DIR__ . '/' . $file)) ?></code></pre>
        </article>
    <?php endforeach; ?>
</section>
<?php page_footer(); ?>
