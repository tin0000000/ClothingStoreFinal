<?php
require_once __DIR__ . '/includes/auth.php';

$values = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'username' => '',
    'phone' => '',
    'address' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = trim($_POST[$key] ?? '');
        if ($values[$key] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $key)) . ' is required.';
        }
    }

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords must match.';
    }

    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if (!$errors) {
        $connection = db();
        $existing = $connection->prepare('SELECT user_id FROM tblUser WHERE username = ? OR email = ? LIMIT 1');
        $existing->bind_param('ss', $values['username'], $values['email']);
        $existing->execute();

        if ($existing->get_result()->fetch_assoc()) {
            $errors[] = 'That username or email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $statement = $connection->prepare(
                'INSERT INTO tblUser (first_name, last_name, email, username, password_hash, phone, address, is_verified)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
            );
            $statement->bind_param(
                'sssssss',
                $values['first_name'],
                $values['last_name'],
                $values['email'],
                $values['username'],
                $hash,
                $values['phone'],
                $values['address']
            );
            $statement->execute();
            flash('success', 'Registration submitted. An administrator must verify your account before you can log in.');
            header('Location: login.php');
            exit;
        }
    }
}

page_header('Register');
?>
<h1 class="page-title">Customer Registration</h1>
<p class="lead">All fields are required. New registrations remain pending until an administrator verifies the customer.</p>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<form class="panel grid two" method="post" action="register.php">
    <label>First name
        <input name="first_name" required value="<?= e($values['first_name']) ?>">
    </label>
    <label>Last name
        <input name="last_name" required value="<?= e($values['last_name']) ?>">
    </label>
    <label>Email
        <input type="email" name="email" required value="<?= e($values['email']) ?>">
    </label>
    <label>Username
        <input name="username" required value="<?= e($values['username']) ?>">
    </label>
    <label>Password
        <input type="password" name="password" required minlength="8">
    </label>
    <label>Confirm password
        <input type="password" name="confirm_password" required minlength="8">
    </label>
    <label>Phone
        <input name="phone" required value="<?= e($values['phone']) ?>">
    </label>
    <label>Address
        <textarea name="address" required><?= e($values['address']) ?></textarea>
    </label>
    <div class="actions">
        <button type="submit">Submit Registration</button>
        <a class="button ghost" href="login.php">Already Registered</a>
    </div>
</form>
<?php page_footer(); ?>
