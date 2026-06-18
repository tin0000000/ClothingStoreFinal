<?php
require_once __DIR__ . '/../includes/DBConn.php';
require_once __DIR__ . '/schema.php';

ensure_database();
$connection = db();
create_schema($connection, true);

$firstNames = ['Amahle', 'John', 'Lerato', 'Thabo', 'Sarah', 'Mia', 'Ethan', 'Naledi', 'Noah', 'Aisha'];
$lastNames = ['Dlamini', 'Doe', 'Mokoena', 'Nkosi', 'Jacobs', 'Patel', 'Smith', 'Khumalo', 'Williams', 'Naidoo'];
$clothingItems = [
    ['Classic Denim Jacket', 'Jackets', 'M', 'Indigo', 699.99, 18, 'Urban Loom', 'Structured denim jacket with metal buttons and everyday layering weight.'],
    ['Cotton Summer Dress', 'Dresses', 'S', 'Yellow', 459.99, 24, 'Marula Studio', 'Light cotton dress with a soft waistline and warm-weather movement.'],
    ['Slim Fit Chinos', 'Pants', 'L', 'Khaki', 399.99, 30, 'Threadline', 'Tapered chinos cut for smart casual wear and all-day comfort.'],
    ['Graphic Tee', 'Tops', 'M', 'White', 189.99, 60, 'Ink & Hem', 'Breathable cotton tee with a screen-printed front graphic.'],
    ['Running Hoodie', 'Hoodies', 'XL', 'Charcoal', 549.99, 15, 'Pacewear', 'Soft fleece hoodie with ribbed cuffs and a relaxed athletic fit.'],
    ['Pleated Midi Skirt', 'Skirts', 'M', 'Navy', 329.99, 21, 'Marula Studio', 'Pleated midi skirt with a clean waistband and flowing drape.'],
    ['Linen Button Shirt', 'Shirts', 'L', 'Sage', 299.99, 34, 'Coastline', 'Light linen shirt with a breathable weave and button front.'],
    ['Cargo Joggers', 'Pants', 'M', 'Olive', 379.99, 27, 'Urban Loom', 'Utility joggers with cargo pockets and a tapered ankle.'],
    ['Knit Cardigan', 'Knitwear', 'S', 'Cream', 489.99, 16, 'Threadline', 'Soft knit cardigan with front buttons and a neat everyday fit.'],
    ['Formal Blazer', 'Jackets', 'L', 'Black', 899.99, 12, 'Executive Cut', 'Single-breasted blazer suited to office, events, and formal styling.'],
];

$userStatement = $connection->prepare(
    'INSERT INTO tblUser (first_name, last_name, email, username, password_hash, phone, address, is_verified)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$adminStatement = $connection->prepare('INSERT INTO tblAdmin (full_name, username, password_hash, email) VALUES (?, ?, ?, ?)');
$clothesStatement = $connection->prepare(
    'INSERT INTO tblClothes (item_name, category, size, colour, price, stock_quantity, brand, description, image_url)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$orderStatement = $connection->prepare(
    'INSERT INTO `tblOrder` (user_id, clothes_id, quantity, order_status, order_date, total_amount)
     VALUES (?, ?, ?, ?, ?, ?)'
);

$passwordHash = password_hash('Password123!', PASSWORD_DEFAULT);
$adminHash = password_hash('Admin123!', PASSWORD_DEFAULT);

for ($i = 1; $i <= 30; $i++) {
    $firstName = $firstNames[($i - 1) % count($firstNames)];
    $lastName = $lastNames[($i - 1) % count($lastNames)];
    $email = strtolower($firstName . '.' . $lastName . $i . '@example.com');
    $username = strtolower(substr($firstName, 0, 1) . $lastName . $i);
    $phone = '07' . str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT);
    $address = $i . ' Commerce Road, Johannesburg';
    $verified = $i % 4 === 0 ? 0 : 1;
    $userStatement->bind_param('sssssssi', $firstName, $lastName, $email, $username, $passwordHash, $phone, $address, $verified);
    $userStatement->execute();

    $adminName = 'Admin User ' . $i;
    $adminUsername = 'admin' . $i;
    $adminEmail = 'admin' . $i . '@clothingstore.test';
    $adminStatement->bind_param('ssss', $adminName, $adminUsername, $adminHash, $adminEmail);
    $adminStatement->execute();

    $item = $clothingItems[($i - 1) % count($clothingItems)];
    $itemName = $item[0] . ' ' . $i;
    $imageUrl = 'https://images.unsplash.com/photo-1523381210434-271e8be1f52b';
    $clothesStatement->bind_param('ssssdisss', $itemName, $item[1], $item[2], $item[3], $item[4], $item[5], $item[6], $item[7], $imageUrl);
    $clothesStatement->execute();
}

for ($i = 1; $i <= 30; $i++) {
    $userId = $i;
    $clothesId = $i;
    $quantity = ($i % 3) + 1;
    $status = ['Pending', 'Processing', 'Paid', 'Delivered'][$i % 4];
    $date = '2026-05-' . str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT);
    $amountResult = $connection->query('SELECT price FROM tblClothes WHERE clothes_id = ' . $clothesId);
    $price = (float) $amountResult->fetch_assoc()['price'];
    $total = $price * $quantity;
    $orderStatement->bind_param('iiissd', $userId, $clothesId, $quantity, $status, $date, $total);
    $orderStatement->execute();
}

echo 'ClothingStore database was rebuilt with 30 records in each base table. Customer password: Password123!. Admin password: Admin123!.';
