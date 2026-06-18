<?php
require_once __DIR__ . '/includes/auth.php';
require_user();

$connection = db();
ensure_final_schema($connection);
$statement = $connection->prepare('SELECT user_id, first_name, last_name, email, username, phone, address, is_verified, created_at FROM tblUser WHERE user_id = ?');
$statement->bind_param('i', $_SESSION['user']['user_id']);
$statement->execute();
$user = $statement->get_result()->fetch_assoc();

$orders = $connection->prepare(
    'SELECT o.order_id, o.quantity, o.order_status, o.order_date, o.total_amount, c.item_name, c.brand
     FROM `tblOrder` o
     INNER JOIN tblClothes c ON c.clothes_id = o.clothes_id
     WHERE o.user_id = ?
     ORDER BY o.order_date DESC, o.order_id DESC
     LIMIT 10'
);
$orders->bind_param('i', $_SESSION['user']['user_id']);
$orders->execute();
$orders = $orders->get_result();

$messages = $connection->prepare(
    'SELECT subject, message_body, audience, created_at
     FROM tblMessage
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 5'
);
$messages->bind_param('i', $_SESSION['user']['user_id']);
$messages->execute();
$messages = $messages->get_result();

page_header('Customer Dashboard');
?>
<h1 class="page-title">Customer Details</h1>
<p class="lead">User <?= e($user['first_name'] . ' ' . $user['last_name']) ?> is logged in.</p>

<div class="actions dashboard-actions">
    <a class="button" href="catalog.php">Continue Shopping</a>
    <a class="button ghost" href="cart.php">View Cart</a>
    <a class="button ghost" href="seller_request.php">Sell Clothing</a>
</div>

<section class="panel table-wrap">
    <table>
        <thead>
            <tr>
                <th>User ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Username</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= e($user['user_id']) ?></td>
                <td><?= e($user['first_name'] . ' ' . $user['last_name']) ?></td>
                <td><?= e($user['email']) ?></td>
                <td><?= e($user['username']) ?></td>
                <td><?= e($user['phone']) ?></td>
                <td><?= e($user['address']) ?></td>
                <td><span class="badge verified">Verified customer</span></td>
                <td><?= e($user['created_at']) ?></td>
            </tr>
        </tbody>
    </table>
</section>

<section class="panel table-wrap stack-section">
    <h2>Recent Orders</h2>
    <?php if ($orders->num_rows === 0): ?>
        <p>No orders have been placed yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $orders->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= e($order['order_id']) ?></td>
                        <td><?= e($order['brand'] . ' ' . $order['item_name']) ?></td>
                        <td><?= e($order['quantity']) ?></td>
                        <td><span class="badge verified"><?= e($order['order_status']) ?></span></td>
                        <td><?= e($order['order_date']) ?></td>
                        <td>R<?= number_format((float) $order['total_amount'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="panel stack-section">
    <h2>Messages From Admin</h2>
    <?php if ($messages->num_rows === 0): ?>
        <p>No messages have been sent to you yet.</p>
    <?php endif; ?>

    <div class="message-list">
        <?php while ($message = $messages->fetch_assoc()): ?>
            <article class="message-card">
                <p class="kicker"><?= e($message['audience']) ?> message</p>
                <h3><?= e($message['subject']) ?></h3>
                <p><?= e($message['message_body']) ?></p>
                <small><?= e($message['created_at']) ?></small>
            </article>
        <?php endwhile; ?>
    </div>
</section>
<?php page_footer(); ?>
