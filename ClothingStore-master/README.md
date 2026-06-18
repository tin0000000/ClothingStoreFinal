# ClothingStore Final POE App

This is a PHP and MySQLi clothing store app for the WEDE6021 POE requirements.

## What Is Included

- Customer registration with required HTML5 fields.
- Password hashing with `password_hash()`.
- Customer login with `password_verify()` against the stored MySQL hash.
- Pending registrations that cannot log in until an administrator verifies them.
- Administrator login.
- Administrator customer verification, add, update, and delete.
- Shop catalogue with product search/filtering.
- Shopping cart with add, update quantity, remove, continue shopping, and checkout.
- Checkout that creates order records and updates clothing stock.
- Seller request form where a customer can submit clothing to sell with brand, image, and description.
- Administrator clothing add, update, and delete.
- Administrator seller-request review notes and buyer/seller messaging.
- Customer dashboard with order history and administrator messages.
- A source-code page at `source.php`.
- `DBConn.php`, `createTable.php`, `createData.php`, `loadClothingStore.php`, text seed files, and `myClothingStore.sql`.

## Setup

1. Copy the `ClothingStore` folder into your local web server folder, for example `xampp/htdocs/ClothingStore`.
2. Start Apache and MySQL.
3. Open `http://localhost/ClothingStore/database/loadClothingStore.php` to create the `ClothingStore` database and load 30 records into each base table.
4. Open `http://localhost/ClothingStore/index.php`.

## Main Pages

- `catalog.php`: browse clothing and add items to the cart.
- `cart.php`: edit cart quantities, remove items, continue shopping, or checkout.
- `seller_request.php`: submit clothing requests for administrator review.
- `dashboard.php`: view customer details, recent orders, and admin messages.
- `admin.php`: manage users, clothing, seller requests, messages, and delivery status.

## Login Details

When using `database/loadClothingStore.php`:

- Customer usernames: `adlamini1`, `jdoe2`, `lmokoena3`, and so on.
- Customer password: `Password123!`
- Admin usernames: `admin1`, `admin2`, and so on.
- Admin password: `Admin123!`

When using `database/createData.php` with the five-entry text files:

- Customer username: `jdoe`
- Customer password: `Password123!`
- Admin username: `admin`
- Admin password: `Admin123!`

## Required Files

- `includes/DBConn.php`: MySQL connection include.
- `userData.txt`: five customer seed records.
- `adminData.txt`, `clothesData.txt`, `orderData.txt`: five seed records for the other base tables.
- `database/createTable.php`: recreates `tblUser` and loads `userData.txt`.
- `database/createData.php`: recreates all tables and loads the five-entry text files.
- `database/myClothingStore.sql`: exported SQL with DDL and 30 generated rows for each base table.
- `database/loadClothingStore.php`: creates and loads the full prototype database.
