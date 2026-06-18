<?php
require_once __DIR__ . '/includes/auth.php';

page_header('POE Evidence');
?>
<h1 class="page-title">POE Evidence Checklist</h1>
<p class="lead">This page maps the final POE requirements to the working pages in the ClothingStore app.</p>

<section class="panel evidence-grid">
    <article>
        <h2>Customer Shopping</h2>
        <ul>
            <li>Customers can browse clothing in <a href="catalog.php">Shop Clothing</a>.</li>
            <li>Customers can add items to a session cart.</li>
            <li>Customers can edit item quantities or remove items in <a href="cart.php">Shopping Cart</a>.</li>
            <li>Customers can continue shopping from the cart.</li>
            <li>Checkout creates order records and reduces stock.</li>
        </ul>
    </article>

    <article>
        <h2>Administrator Management</h2>
        <ul>
            <li>Admin can add, update, verify, and delete users in <a href="admin.php#customers">Customer Registrations</a>.</li>
            <li>Admin can add, update, and delete clothing in <a href="admin.php#clothes">Clothing Catalogue</a>.</li>
            <li>Admin can update order delivery statuses in <a href="admin.php#orders">Delivery Status</a>.</li>
        </ul>
    </article>

    <article>
        <h2>Seller Requests</h2>
        <ul>
            <li>Logged-in users can request to sell clothing in <a href="seller_request.php">Sell Clothing</a>.</li>
            <li>Seller requests include item name, brand, image URL, and description.</li>
            <li>Admin can review seller requests and leave notes in <a href="admin.php#requests">Seller Requests</a>.</li>
        </ul>
    </article>

    <article>
        <h2>Communication</h2>
        <ul>
            <li>Admin can contact buyers, sellers, or customers in <a href="admin.php#messages">Contact Buyers and Sellers</a>.</li>
            <li>Customers can read admin messages on <a href="dashboard.php">Customer Dashboard</a>.</li>
            <li>Order history helps confirm the correct items are delivered in good condition.</li>
        </ul>
    </article>

    <article>
        <h2>Own Extra Features</h2>
        <ul>
            <li>Product search and category filtering.</li>
            <li>Order history on the customer dashboard.</li>
            <li>Stock control during checkout.</li>
            <li>Flash messages for successful actions and validation errors.</li>
        </ul>
    </article>

    <article>
        <h2>Submission Evidence</h2>
        <ul>
            <li><a href="source.php">Source Code</a> displays the core PHP/CSS files.</li>
            <li><a href="database/loadClothingStore.php">Full database loader</a> creates 30 seeded records.</li>
            <li><a href="database/createData.php">Text-file loader</a> loads the supplied five-record files.</li>
            <li>The design is responsive and uses product images throughout the shopping flow.</li>
        </ul>
    </article>
</section>

<section class="panel stack-section">
    <h2>Test Logins</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Role</th>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Start Page</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Customer</td>
                    <td>adlamini1</td>
                    <td>Password123!</td>
                    <td><a href="login.php">Customer Login</a></td>
                </tr>
                <tr>
                    <td>Administrator</td>
                    <td>admin1</td>
                    <td>Admin123!</td>
                    <td><a href="admin_login.php">Admin Login</a></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<?php page_footer(); ?>
