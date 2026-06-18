<?php
require_once __DIR__ . '/includes/auth.php';

$username = trim($_POST['username'] ?? '');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Administrator username and password are required.';
    } else {
        $connection = db();
        $statement = $connection->prepare('SELECT * FROM tblAdmin WHERE username = ? LIMIT 1');
        $statement->bind_param('s', $username);
        $statement->execute();
        $admin = $statement->get_result()->fetch_assoc();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $error = 'Administrator login details are incorrect.';
        } else {
            $_SESSION['admin'] = [
                'admin_id' => $admin['admin_id'],
                'username' => $admin['username'],
                'full_name' => $admin['full_name'],
            ];
            flash('success', 'Administrator ' . $admin['full_name'] . ' is logged in.');
            header('Location: admin.php');
            exit;
        }
    }
}

page_header('Admin Login');
?>
<h1 class="page-title">Administrator Login</h1>
<p class="lead">Administrator rights are required before customer registrations can be verified or managed.</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form class="panel grid" method="post" action="admin_login.php">
    <label>Admin username
        <input name="username" required value="<?= e($username) ?>">
    </label>
    <label>Admin password
        <input type="password" name="password" required>
    </label>
    <button type="submit">Admin Login</button>
</form>
<?php page_footer(); ?>
