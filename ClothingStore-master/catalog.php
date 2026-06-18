<?php
require_once __DIR__ . '/includes/auth.php';

$connection = db();
ensure_final_schema($connection);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clothesId = (int) ($_POST['clothes_id'] ?? 0);
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    $statement = $connection->prepare('SELECT item_name, stock_quantity FROM tblClothes WHERE clothes_id = ? LIMIT 1');
    $statement->bind_param('i', $clothesId);
    $statement->execute();
    $item = $statement->get_result()->fetch_assoc();

    if (!$item) {
        flash('error', 'That clothing item could not be found.');
    } elseif ((int) $item['stock_quantity'] < 1) {
        flash('error', 'That clothing item is currently out of stock.');
    } else {
        $quantity = min($quantity, (int) $item['stock_quantity']);
        $_SESSION['cart'][$clothesId] = ($_SESSION['cart'][$clothesId] ?? 0) + $quantity;
        $_SESSION['cart'][$clothesId] = min($_SESSION['cart'][$clothesId], (int) $item['stock_quantity']);
        flash('success', $item['item_name'] . ' was added to your cart.');
    }

    header('Location: catalog.php');
    exit;
}

$category = trim($_GET['category'] ?? '');
$search = trim($_GET['search'] ?? '');
$categories = $connection->query('SELECT DISTINCT category FROM tblClothes ORDER BY category');

$sql = 'SELECT clothes_id, item_name, category, size, colour, price, stock_quantity, brand, description, image_url FROM tblClothes';
$where = [];

if ($category !== '') {
    $where[] = 'category = ?';
}

if ($search !== '') {
    $where[] = '(item_name LIKE ? OR brand LIKE ? OR description LIKE ?)';
    $like = '%' . $search . '%';
}

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY item_name';
$statement = $connection->prepare($sql);
if ($category !== '' && $search !== '') {
    $statement->bind_param('ssss', $category, $like, $like, $like);
} elseif ($category !== '') {
    $statement->bind_param('s', $category);
} elseif ($search !== '') {
    $statement->bind_param('sss', $like, $like, $like);
}
$statement->execute();
$clothes = $statement->get_result();

page_header('Shop');
?>
<h1 class="page-title">Shop Clothing</h1>
<p class="lead">Select clothing items, add them to your cart, then check out when you are ready.</p>

<form class="panel product-filters" method="get" action="catalog.php">
    <label>Search
        <input name="search" value="<?= e($search) ?>" placeholder="Item, brand or description">
    </label>
    <label>Category
        <select name="category">
            <option value="">All categories</option>
            <?php while ($row = $categories->fetch_assoc()): ?>
                <option value="<?= e($row['category']) ?>" <?= $category === $row['category'] ? 'selected' : '' ?>><?= e($row['category']) ?></option>
            <?php endwhile; ?>
        </select>
    </label>
    <button type="submit">Filter</button>
    <a class="button ghost" href="cart.php">View Cart</a>
</form>

<section class="product-grid">
    <?php while ($item = $clothes->fetch_assoc()): ?>
        <article class="product-card">
            <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['item_name']) ?>">
            <div class="product-body">
                <div>
                    <p class="kicker"><?= e($item['brand']) ?></p>
                    <h2><?= e($item['item_name']) ?></h2>
                    <p><?= e($item['description'] ?: 'Quality clothing item ready to add to your wardrobe.') ?></p>
                </div>
                <dl class="product-meta">
                    <div><dt>Category</dt><dd><?= e($item['category']) ?></dd></div>
                    <div><dt>Size</dt><dd><?= e($item['size']) ?></dd></div>
                    <div><dt>Colour</dt><dd><?= e($item['colour']) ?></dd></div>
                    <div><dt>Stock</dt><dd><?= e($item['stock_quantity']) ?></dd></div>
                </dl>
                <form class="cart-add" method="post" action="catalog.php">
                    <input type="hidden" name="clothes_id" value="<?= e($item['clothes_id']) ?>">
                    <strong>R<?= number_format((float) $item['price'], 2) ?></strong>
                    <input type="number" name="quantity" value="1" min="1" max="<?= e($item['stock_quantity']) ?>" <?= (int) $item['stock_quantity'] < 1 ? 'disabled' : '' ?>>
                    <button type="submit" <?= (int) $item['stock_quantity'] < 1 ? 'disabled' : '' ?>>Add to Cart</button>
                </form>
            </div>
        </article>
    <?php endwhile; ?>
</section>
<?php page_footer(); ?>
