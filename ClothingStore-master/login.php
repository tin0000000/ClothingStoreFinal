<?php
require_once __DIR__ . '/includes/auth.php';

$username = trim($_POST['username'] ?? '');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } else {
        $connection = db();
        $user = fetch_user_by_username($connection, $username);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'The username or password is incorrect. Please edit the fields below and try again.';
        } elseif ((int) $user['is_verified'] !== 1) {
            $error = 'Your registration is pending. An administrator must verify your account before you can log in.';
        } else {
            $_SESSION['user'] = [
                'user_id' => $user['user_id'],
                'username' => $user['username'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
            ];
            flash('success', 'User ' . $user['first_name'] . ' ' . $user['last_name'] . ' is logged in.');
            header('Location: dashboard.php');
            exit;
        }
    }
}

page_header('Customer Login');
?>
<h1 class="page-title">Customer Login</h1>
<p class="lead">Enter your username and password. HTML5 validation runs first, then the stored MySQL password hash is checked.</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form class="panel grid" method="post" action="login.php">
    <label>Username
        <input name="username" required value="<?= e($username) ?>">
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <div class="actions">
        <button type="submit">Login</button>
        <a class="button ghost" href="register.php">Register New Customer</a>
    </div>
</form>
<?php page_footer(); ?>
