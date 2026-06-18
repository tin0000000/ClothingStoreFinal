<?php
require_once __DIR__ . '/includes/auth.php';

$connection = db();
ensure_final_schema($connection);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function cart_items(mysqli $connection): array
{
    if (empty($_SESSION['cart'])) {
        return [];
    }

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $idList = implode(',', $ids);
    $result = $connection->query(
        "SELECT clothes_id, item_name, brand, price, stock_quantity, image_url
         FROM tblClothes
         WHERE clothes_id IN ($idList)
         ORDER BY item_name"
    );

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $row['cart_quantity'] = (int) ($_SESSION['cart'][(int) $row['clothes_id']] ?? 0);
        if ($row['cart_quantity'] > 0) {
            $items[] = $row;
        }
    }

    return $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        foreach ($_POST['quantities'] ?? [] as $clothesId => $quantity) {
            $clothesId = (int) $clothesId;
            $quantity = (int) $quantity;

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$clothesId]);
                continue;
            }

            $statement = $connection->prepare('SELECT stock_quantity FROM tblClothes WHERE clothes_id = ? LIMIT 1');
            $statement->bind_param('i', $clothesId);
            $statement->execute();
            $item = $statement->get_result()->fetch_assoc();

            if ($item) {
                $_SESSION['cart'][$clothesId] = min($quantity, (int) $item['stock_quantity']);
            }
        }

        flash('success', 'Your cart was updated.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove') {
        $clothesId = (int) ($_POST['clothes_id'] ?? 0);
        unset($_SESSION['cart'][$clothesId]);
        flash('success', 'Item removed from your cart.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'checkout') {
        if (!current_user()) {
            flash('error', 'Please log in before checking out.');
            header('Location: login.php');
            exit;
        }

        $items = cart_items($connection);
        if (!$items) {
            flash('error', 'Your cart is empty.');
            header('Location: cart.php');
            exit;
        }

        $connection->begin_transaction();

        try {
            $orderStatement = $connection->prepare(
                'INSERT INTO `tblOrder` (user_id, clothes_id, quantity, order_status, order_date, total_amount)
                 VALUES (?, ?, ?, ?, CURDATE(), ?)'
            );
            $stockStatement = $connection->prepare('UPDATE tblClothes SET stock_quantity = stock_quantity - ? WHERE clothes_id = ? AND stock_quantity >= ?');
            $status = 'Paid';
            $userId = (int) current_user()['user_id'];

            foreach ($items as $item) {
                $quantity = min((int) $item['cart_quantity'], (int) $item['stock_quantity']);
                if ($quantity < 1) {
                    throw new RuntimeException($item['item_name'] . ' is out of stock.');
                }

                $total = (float) $item['price'] * $quantity;
                $clothesId = (int) $item['clothes_id'];
                $orderStatement->bind_param('iiisd', $userId, $clothesId, $quantity, $status, $total);
                $orderStatement->execute();

                $stockStatement->bind_param('iii', $quantity, $clothesId, $quantity);
                $stockStatement->execute();
                if ($stockStatement->affected_rows !== 1) {
                    throw new RuntimeException($item['item_name'] . ' does not have enough stock.');
                }
            }

            $connection->commit();
            $_SESSION['cart'] = [];
            flash('success', 'Checkout complete. Your order has been placed.');
            header('Location: dashboard.php');
            exit;
        } catch (Throwable $exception) {
            $connection->rollback();
            flash('error', 'Checkout could not be completed: ' . $exception->getMessage());
            header('Location: cart.php');
            exit;
        }
    }
}

$items = cart_items($connection);
$cartTotal = 0.0;

page_header('Cart');
?>
<h1 class="page-title">Shopping Cart</h1>
<p class="lead">Edit quantities, remove items, check out, or continue shopping.</p>

<?php if (!$items): ?>
    <section class="panel empty-state">
        <h2>Your cart is empty</h2>
        <p>Browse the clothing catalogue and add an item when you find something you like.</p>
        <a class="button" href="catalog.php">Continue Shopping</a>
    </section>
<?php else: ?>
    <form class="panel table-wrap" method="post" action="cart.php">
        <input type="hidden" name="action" value="update">
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Remove</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php
                    $quantity = min((int) $item['cart_quantity'], (int) $item['stock_quantity']);
                    $subtotal = (float) $item['price'] * $quantity;
                    $cartTotal += $subtotal;
                    ?>
                    <tr>
                        <td>
                            <div class="cart-line">
                                <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['item_name']) ?>">
                                <span><strong><?= e($item['item_name']) ?></strong><br><?= e($item['brand']) ?></span>
                            </div>
                        </td>
                        <td>R<?= number_format((float) $item['price'], 2) ?></td>
                        <td>
                            <input type="number" name="quantities[<?= e($item['clothes_id']) ?>]" value="<?= e((string) $quantity) ?>" min="0" max="<?= e($item['stock_quantity']) ?>">
                            <small><?= e($item['stock_quantity']) ?> available</small>
                        </td>
                        <td>R<?= number_format($subtotal, 2) ?></td>
                        <td>
                            <button class="danger" type="submit" form="remove-<?= e($item['clothes_id']) ?>">Remove</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="cart-summary">
            <strong>Total: R<?= number_format($cartTotal, 2) ?></strong>
            <div class="actions">
                <a class="button ghost" href="catalog.php">Continue Shopping</a>
                <button type="submit">Update Cart</button>
                <button class="secondary" type="submit" form="checkout-form">Checkout</button>
            </div>
        </div>
    </form>

    <?php foreach ($items as $item): ?>
        <form id="remove-<?= e($item['clothes_id']) ?>" method="post" action="cart.php">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="clothes_id" value="<?= e($item['clothes_id']) ?>">
        </form>
    <?php endforeach; ?>

    <form id="checkout-form" method="post" action="cart.php">
        <input type="hidden" name="action" value="checkout">
    </form>
<?php endif; ?>
<?php page_footer(); ?>
