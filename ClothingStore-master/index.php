<?php
require_once __DIR__ . '/includes/auth.php';
page_header('Home');
?>
<section class="hero">
    <div>
        <h1>ClothingStore</h1>
        <p>A PHP and MySQL clothing store with customer shopping, cart checkout, seller requests, and administrator management.</p>
        <div class="actions">
            <a class="button" href="catalog.php">Shop Clothing</a>
            <a class="button" href="register.php">Create Account</a>
            <a class="button secondary" href="login.php">Customer Login</a>
            <a class="button ghost" href="admin_login.php">Admin Login</a>
        </div>
    </div>
    <div class="hero-visual" aria-label="Fashion retail display"></div>
</section>
<?php page_footer(); ?>
