<?php
require_once __DIR__ . '/includes/auth.php';
require_user();

$connection = db();
ensure_final_schema($connection);
$errors = [];
$values = [
    'item_name' => '',
    'brand' => '',
    'description' => '',
    'image_url' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = trim($_POST[$key] ?? '');
        if ($values[$key] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $key)) . ' is required.';
        }
    }

    if ($values['image_url'] !== '' && !filter_var($values['image_url'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid image URL.';
    }

    if (!$errors) {
        $statement = $connection->prepare(
            'INSERT INTO tblSellerRequest (user_id, item_name, brand, description, image_url)
             VALUES (?, ?, ?, ?, ?)'
        );
        $userId = (int) current_user()['user_id'];
        $statement->bind_param('issss', $userId, $values['item_name'], $values['brand'], $values['description'], $values['image_url']);
        $statement->execute();

        flash('success', 'Your clothing sale request was sent to the administrator.');
        header('Location: seller_request.php');
        exit;
    }
}

$userId = (int) current_user()['user_id'];
$requests = $connection->prepare(
    'SELECT item_name, brand, description, image_url, request_status, admin_note, created_at
     FROM tblSellerRequest
     WHERE user_id = ?
     ORDER BY created_at DESC'
);
$requests->bind_param('i', $userId);
$requests->execute();
$requests = $requests->get_result();

page_header('Sell Clothing');
?>
<h1 class="page-title">Sell Clothing</h1>
<p class="lead">Send a request to sell clothing through the store. Include the brand, description, and an image URL for review.</p>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="panel">
    <h2>New Seller Request</h2>
    <form class="grid two" method="post" action="seller_request.php">
        <label>Clothing item
            <input name="item_name" required value="<?= e($values['item_name']) ?>">
        </label>
        <label>Brand
            <input name="brand" required value="<?= e($values['brand']) ?>">
        </label>
        <label class="full-span">Image URL
            <input type="url" name="image_url" required value="<?= e($values['image_url']) ?>">
        </label>
        <label class="full-span">Description
            <textarea name="description" required><?= e($values['description']) ?></textarea>
        </label>
        <button type="submit">Send Request</button>
    </form>
</section>

<section class="panel request-list">
    <h2>Your Requests</h2>
    <?php if ($requests->num_rows === 0): ?>
        <p>No seller requests have been submitted yet.</p>
    <?php endif; ?>

    <?php while ($request = $requests->fetch_assoc()): ?>
        <article class="request-card">
            <img src="<?= e($request['image_url']) ?>" alt="<?= e($request['item_name']) ?>">
            <div>
                <p class="kicker"><?= e($request['brand']) ?></p>
                <h3><?= e($request['item_name']) ?></h3>
                <p><?= e($request['description']) ?></p>
                <p><span class="badge pending"><?= e($request['request_status']) ?></span> Submitted <?= e($request['created_at']) ?></p>
                <?php if ($request['admin_note']): ?>
                    <p><strong>Admin note:</strong> <?= e($request['admin_note']) ?></p>
                <?php endif; ?>
            </div>
        </article>
    <?php endwhile; ?>
</section>
<?php page_footer(); ?>
