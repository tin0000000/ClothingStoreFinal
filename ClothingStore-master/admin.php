<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$connection = db();
ensure_final_schema($connection);
$errors = [];

function redirect_admin(string $type, string $message, string $anchor = ''): void
{
    flash($type, $message);
    header('Location: admin.php' . $anchor);
    exit;
}

function require_fields(array $fields, array &$errors, string $label): void
{
    foreach ($fields as $field) {
        if (trim((string) $field) === '') {
            $errors[] = 'All ' . $label . ' fields are required.';
            return;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify' || $action === 'user_delete') {
        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($action === 'verify' && $userId > 0) {
            $statement = $connection->prepare('UPDATE tblUser SET is_verified = 1 WHERE user_id = ?');
            $statement->bind_param('i', $userId);
            $statement->execute();
            redirect_admin('success', 'Customer registration verified.', '#customers');
        }

        if ($action === 'user_delete' && $userId > 0) {
            $statement = $connection->prepare('DELETE FROM tblUser WHERE user_id = ?');
            $statement->bind_param('i', $userId);
            $statement->execute();
            redirect_admin('success', 'Customer deleted.', '#customers');
        }
    }

    if ($action === 'user_add' || $action === 'user_update') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $isVerified = isset($_POST['is_verified']) ? 1 : 0;
        $password = $_POST['password'] ?? '';

        require_fields([$firstName, $lastName, $email, $username, $phone, $address], $errors, 'customer');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }

        if ($action === 'user_add' && strlen($password) < 8) {
            $errors[] = 'New customer password must be at least 8 characters.';
        }

        if (!$errors) {
            $duplicateId = $action === 'user_update' ? $userId : 0;
            $duplicate = $connection->prepare('SELECT user_id FROM tblUser WHERE (username = ? OR email = ?) AND user_id <> ? LIMIT 1');
            $duplicate->bind_param('ssi', $username, $email, $duplicateId);
            $duplicate->execute();

            if ($duplicate->get_result()->fetch_assoc()) {
                $errors[] = 'That username or email is already used by another customer.';
            }
        }

        if (!$errors && $action === 'user_add') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $statement = $connection->prepare(
                'INSERT INTO tblUser (first_name, last_name, email, username, password_hash, phone, address, is_verified)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->bind_param('sssssssi', $firstName, $lastName, $email, $username, $hash, $phone, $address, $isVerified);
            $statement->execute();
            redirect_admin('success', 'Customer added.', '#customers');
        }

        if (!$errors && $action === 'user_update' && $userId > 0) {
            if ($password !== '') {
                if (strlen($password) < 8) {
                    $errors[] = 'Replacement password must be at least 8 characters.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $statement = $connection->prepare(
                        'UPDATE tblUser SET first_name = ?, last_name = ?, email = ?, username = ?, password_hash = ?, phone = ?, address = ?, is_verified = ? WHERE user_id = ?'
                    );
                    $statement->bind_param('sssssssii', $firstName, $lastName, $email, $username, $hash, $phone, $address, $isVerified, $userId);
                    $statement->execute();
                    redirect_admin('success', 'Customer updated.', '#customers');
                }
            } else {
                $statement = $connection->prepare(
                    'UPDATE tblUser SET first_name = ?, last_name = ?, email = ?, username = ?, phone = ?, address = ?, is_verified = ? WHERE user_id = ?'
                );
                $statement->bind_param('ssssssii', $firstName, $lastName, $email, $username, $phone, $address, $isVerified, $userId);
                $statement->execute();
                redirect_admin('success', 'Customer updated.', '#customers');
            }
        }
    }

    if ($action === 'clothes_add' || $action === 'clothes_update') {
        $clothesId = (int) ($_POST['clothes_id'] ?? 0);
        $itemName = trim($_POST['item_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $size = trim($_POST['size'] ?? '');
        $colour = trim($_POST['colour'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock_quantity'] ?? 0);
        $brand = trim($_POST['brand'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');

        require_fields([$itemName, $category, $size, $colour, $brand, $description, $imageUrl], $errors, 'clothing');
        if ($price <= 0) {
            $errors[] = 'Clothing price must be greater than zero.';
        }
        if ($stock < 0) {
            $errors[] = 'Stock quantity cannot be negative.';
        }
        if ($imageUrl !== '' && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'The clothing image must be a valid URL.';
        }

        if (!$errors && $action === 'clothes_add') {
            $statement = $connection->prepare(
                'INSERT INTO tblClothes (item_name, category, size, colour, price, stock_quantity, brand, description, image_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->bind_param('ssssdisss', $itemName, $category, $size, $colour, $price, $stock, $brand, $description, $imageUrl);
            $statement->execute();
            redirect_admin('success', 'Clothing item added.', '#clothes');
        }

        if (!$errors && $action === 'clothes_update' && $clothesId > 0) {
            $statement = $connection->prepare(
                'UPDATE tblClothes
                 SET item_name = ?, category = ?, size = ?, colour = ?, price = ?, stock_quantity = ?, brand = ?, description = ?, image_url = ?
                 WHERE clothes_id = ?'
            );
            $statement->bind_param('ssssdisssi', $itemName, $category, $size, $colour, $price, $stock, $brand, $description, $imageUrl, $clothesId);
            $statement->execute();
            redirect_admin('success', 'Clothing item updated.', '#clothes');
        }
    }

    if ($action === 'clothes_delete') {
        $clothesId = (int) ($_POST['clothes_id'] ?? 0);
        if ($clothesId > 0) {
            $statement = $connection->prepare('DELETE FROM tblClothes WHERE clothes_id = ?');
            $statement->bind_param('i', $clothesId);
            $statement->execute();
            redirect_admin('success', 'Clothing item deleted.', '#clothes');
        }
    }

    if ($action === 'request_update') {
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $status = trim($_POST['request_status'] ?? 'Pending');
        $note = trim($_POST['admin_note'] ?? '');
        $statement = $connection->prepare('UPDATE tblSellerRequest SET request_status = ?, admin_note = ? WHERE request_id = ?');
        $statement->bind_param('ssi', $status, $note, $requestId);
        $statement->execute();
        redirect_admin('success', 'Seller request updated.', '#requests');
    }

    if ($action === 'message_send') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['message_body'] ?? '');
        $audience = trim($_POST['audience'] ?? 'Customer');
        $adminId = (int) $_SESSION['admin']['admin_id'];

        require_fields([$subject, $body], $errors, 'message');
        if ($userId <= 0) {
            $errors[] = 'Choose a customer or seller to message.';
        }

        if (!$errors) {
            $statement = $connection->prepare(
                'INSERT INTO tblMessage (user_id, admin_id, subject, message_body, audience)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->bind_param('iisss', $userId, $adminId, $subject, $body, $audience);
            $statement->execute();
            redirect_admin('success', 'Message sent.', '#messages');
        }
    }

    if ($action === 'order_update') {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $status = trim($_POST['order_status'] ?? 'Processing');
        $statement = $connection->prepare('UPDATE `tblOrder` SET order_status = ? WHERE order_id = ?');
        $statement->bind_param('si', $status, $orderId);
        $statement->execute();
        redirect_admin('success', 'Order status updated.', '#orders');
    }
}

$users = [];
$usersResult = $connection->query('SELECT user_id, first_name, last_name, email, username, phone, address, is_verified, created_at FROM tblUser ORDER BY created_at DESC, user_id DESC');
while ($row = $usersResult->fetch_assoc()) {
    $users[] = $row;
}

$clothes = $connection->query('SELECT clothes_id, item_name, category, size, colour, price, stock_quantity, brand, description, image_url FROM tblClothes ORDER BY item_name');
$requests = $connection->query(
    'SELECT r.*, u.first_name, u.last_name, u.email
     FROM tblSellerRequest r
     INNER JOIN tblUser u ON u.user_id = r.user_id
     ORDER BY r.created_at DESC'
);
$orders = $connection->query(
    'SELECT o.order_id, o.quantity, o.order_status, o.order_date, o.total_amount, u.first_name, u.last_name, c.item_name
     FROM `tblOrder` o
     INNER JOIN tblUser u ON u.user_id = o.user_id
     INNER JOIN tblClothes c ON c.clothes_id = o.clothes_id
     ORDER BY o.order_date DESC, o.order_id DESC
     LIMIT 30'
);

page_header('Admin');
?>
<h1 class="page-title">Admin Management</h1>
<p class="lead">Logged in as <?= e($_SESSION['admin']['full_name']) ?>. Manage users, clothing, seller requests, delivery messages, and order status.</p>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<section id="customers" class="panel">
    <h2>Add Customer</h2>
    <form class="grid two" method="post" action="admin.php#customers">
        <input type="hidden" name="action" value="user_add">
        <label>First name <input name="first_name" required></label>
        <label>Last name <input name="last_name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Username <input name="username" required></label>
        <label>Password <input type="password" name="password" required minlength="8"></label>
        <label>Phone <input name="phone" required></label>
        <label class="full-span">Address <textarea name="address" required></textarea></label>
        <label><span>Verified customer</span><input type="checkbox" name="is_verified" value="1"></label>
        <button type="submit">Add Customer</button>
    </form>
</section>

<section class="panel table-wrap stack-section">
    <h2>Customer Registrations</h2>
    <table>
        <thead>
            <tr>
                <th>Customer</th>
                <th>Contact</th>
                <th>Status</th>
                <th>Update</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><br>
                        <?= e($user['username']) ?><br>
                        Joined <?= e($user['created_at']) ?>
                    </td>
                    <td>
                        <?= e($user['email']) ?><br>
                        <?= e($user['phone']) ?><br>
                        <?= e($user['address']) ?>
                    </td>
                    <td>
                        <?php if ((int) $user['is_verified'] === 1): ?>
                            <span class="badge verified">Verified</span>
                        <?php else: ?>
                            <span class="badge pending">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form class="grid admin-inline-form" method="post" action="admin.php#customers">
                            <input type="hidden" name="action" value="user_update">
                            <input type="hidden" name="user_id" value="<?= e($user['user_id']) ?>">
                            <input name="first_name" required value="<?= e($user['first_name']) ?>">
                            <input name="last_name" required value="<?= e($user['last_name']) ?>">
                            <input type="email" name="email" required value="<?= e($user['email']) ?>">
                            <input name="username" required value="<?= e($user['username']) ?>">
                            <input name="phone" required value="<?= e($user['phone']) ?>">
                            <textarea name="address" required><?= e($user['address']) ?></textarea>
                            <input type="password" name="password" minlength="8" placeholder="New password optional">
                            <label><span>Verified customer</span><input type="checkbox" name="is_verified" value="1" <?= (int) $user['is_verified'] === 1 ? 'checked' : '' ?>></label>
                            <button type="submit">Update</button>
                        </form>
                    </td>
                    <td>
                        <?php if ((int) $user['is_verified'] !== 1): ?>
                            <form method="post" action="admin.php#customers">
                                <input type="hidden" name="action" value="verify">
                                <input type="hidden" name="user_id" value="<?= e($user['user_id']) ?>">
                                <button type="submit">Verify</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="admin.php#customers" onsubmit="return confirm('Delete this customer?');" class="stacked-action">
                            <input type="hidden" name="action" value="user_delete">
                            <input type="hidden" name="user_id" value="<?= e($user['user_id']) ?>">
                            <button class="danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section id="clothes" class="panel stack-section">
    <h2>Add Clothing</h2>
    <form class="grid two" method="post" action="admin.php#clothes">
        <input type="hidden" name="action" value="clothes_add">
        <label>Item name <input name="item_name" required></label>
        <label>Brand <input name="brand" required></label>
        <label>Category <input name="category" required></label>
        <label>Size <input name="size" required></label>
        <label>Colour <input name="colour" required></label>
        <label>Price <input type="number" step="0.01" min="0.01" name="price" required></label>
        <label>Stock <input type="number" min="0" name="stock_quantity" required></label>
        <label>Image URL <input type="url" name="image_url" required></label>
        <label class="full-span">Description <textarea name="description" required></textarea></label>
        <button type="submit">Add Clothing</button>
    </form>
</section>

<section class="panel table-wrap stack-section">
    <h2>Clothing Catalogue</h2>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Details</th>
                <th>Update</th>
                <th>Delete</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($item = $clothes->fetch_assoc()): ?>
                <tr>
                    <td>
                        <img class="admin-thumb" src="<?= e($item['image_url']) ?>" alt="<?= e($item['item_name']) ?>">
                        <strong><?= e($item['item_name']) ?></strong><br>
                        <?= e($item['brand']) ?>
                    </td>
                    <td>
                        <?= e($item['category']) ?>, size <?= e($item['size']) ?>, <?= e($item['colour']) ?><br>
                        R<?= number_format((float) $item['price'], 2) ?> with <?= e($item['stock_quantity']) ?> in stock
                    </td>
                    <td>
                        <form class="grid admin-inline-form" method="post" action="admin.php#clothes">
                            <input type="hidden" name="action" value="clothes_update">
                            <input type="hidden" name="clothes_id" value="<?= e($item['clothes_id']) ?>">
                            <input name="item_name" required value="<?= e($item['item_name']) ?>">
                            <input name="brand" required value="<?= e($item['brand']) ?>">
                            <input name="category" required value="<?= e($item['category']) ?>">
                            <input name="size" required value="<?= e($item['size']) ?>">
                            <input name="colour" required value="<?= e($item['colour']) ?>">
                            <input type="number" step="0.01" min="0.01" name="price" required value="<?= e($item['price']) ?>">
                            <input type="number" min="0" name="stock_quantity" required value="<?= e($item['stock_quantity']) ?>">
                            <input type="url" name="image_url" required value="<?= e($item['image_url']) ?>">
                            <textarea name="description" required><?= e($item['description']) ?></textarea>
                            <button type="submit">Update Clothing</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" action="admin.php#clothes" onsubmit="return confirm('Delete this clothing item?');">
                            <input type="hidden" name="action" value="clothes_delete">
                            <input type="hidden" name="clothes_id" value="<?= e($item['clothes_id']) ?>">
                            <button class="danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</section>

<section id="requests" class="panel table-wrap stack-section">
    <h2>Seller Requests</h2>
    <?php if ($requests->num_rows === 0): ?>
        <p>No seller requests have been submitted yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Seller</th>
                    <th>Clothing</th>
                    <th>Review</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($request = $requests->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?= e($request['first_name'] . ' ' . $request['last_name']) ?></strong><br>
                            <?= e($request['email']) ?><br>
                            <?= e($request['created_at']) ?>
                        </td>
                        <td>
                            <img class="admin-thumb" src="<?= e($request['image_url']) ?>" alt="<?= e($request['item_name']) ?>">
                            <strong><?= e($request['item_name']) ?></strong><br>
                            <?= e($request['brand']) ?><br>
                            <?= e($request['description']) ?>
                        </td>
                        <td>
                            <form class="grid admin-inline-form" method="post" action="admin.php#requests">
                                <input type="hidden" name="action" value="request_update">
                                <input type="hidden" name="request_id" value="<?= e($request['request_id']) ?>">
                                <select name="request_status">
                                    <?php foreach (['Pending', 'Approved', 'Declined', 'Needs More Information'] as $status): ?>
                                        <option value="<?= e($status) ?>" <?= $request['request_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <textarea name="admin_note" placeholder="Admin note for the seller"><?= e($request['admin_note']) ?></textarea>
                                <button type="submit">Update Request</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section id="messages" class="panel stack-section">
    <h2>Contact Buyers and Sellers</h2>
    <form class="grid two" method="post" action="admin.php#messages">
        <input type="hidden" name="action" value="message_send">
        <label>Recipient
            <select name="user_id" required>
                <option value="">Choose recipient</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= e($user['user_id']) ?>"><?= e($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['username'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Audience
            <select name="audience">
                <option value="Buyer">Buyer</option>
                <option value="Seller">Seller</option>
                <option value="Customer">Customer</option>
            </select>
        </label>
        <label class="full-span">Subject <input name="subject" required></label>
        <label class="full-span">Message <textarea name="message_body" required></textarea></label>
        <button type="submit">Send Message</button>
    </form>
</section>

<section id="orders" class="panel table-wrap stack-section">
    <h2>Delivery Status</h2>
    <?php if ($orders->num_rows === 0): ?>
        <p>No orders have been placed yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Buyer</th>
                    <th>Item</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $orders->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= e($order['order_id']) ?><br><?= e($order['order_date']) ?></td>
                        <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                        <td><?= e($order['item_name']) ?> x <?= e($order['quantity']) ?></td>
                        <td><span class="badge verified"><?= e($order['order_status']) ?></span></td>
                        <td>R<?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td>
                            <form class="order-status-form" method="post" action="admin.php#orders">
                                <input type="hidden" name="action" value="order_update">
                                <input type="hidden" name="order_id" value="<?= e($order['order_id']) ?>">
                                <select name="order_status">
                                    <?php foreach (['Pending', 'Processing', 'Paid', 'Packed', 'Out for Delivery', 'Delivered'] as $status): ?>
                                        <option value="<?= e($status) ?>" <?= $order['order_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
