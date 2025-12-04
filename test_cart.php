<?php
session_start();

echo "<h2>Cart Debug Info</h2>";
echo "<p><strong>Session Cart Contents:</strong></p>";
echo "<pre>";
print_r($_SESSION['cart'] ?? []);
echo "</pre>";

echo "<p><strong>Cart Count:</strong> " . count($_SESSION['cart'] ?? []) . "</p>";

// Test database connection
include("connections_user.php");

$db = (isset($connections_user) && $connections_user instanceof mysqli) ? $connections_user : $connections;

if (!$db) {
    echo "<p style='color:red;'><strong>ERROR: No database connection!</strong></p>";
    exit;
}

echo "<p><strong>Database Connection:</strong> OK</p>";

// Test if products table exists
$tableCheck = mysqli_query($db, "SHOW TABLES LIKE 'products'");
if (!$tableCheck || mysqli_num_rows($tableCheck) == 0) {
    echo "<p style='color:red;'><strong>ERROR: products table not found!</strong></p>";
    exit;
}

echo "<p><strong>Products table:</strong> Found</p>";

// Try to fetch a product
$result = mysqli_query($db, "SELECT * FROM products LIMIT 1");
if (!$result) {
    echo "<p style='color:red;'><strong>ERROR: Query failed - " . mysqli_error($db) . "</strong></p>";
    exit;
}

$count = mysqli_num_rows($result);
echo "<p><strong>Total products in DB:</strong> " . $count . "</p>";

// Now test with actual cart IDs
if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_map('intval', $_SESSION['cart']));
    echo "<p><strong>Fetching products with IDs:</strong> " . $ids . "</p>";
    
    $cartQuery = mysqli_query($db, "SELECT product_id, product_name, product_price FROM products WHERE product_id IN ($ids)");
    
    if (!$cartQuery) {
        echo "<p style='color:red;'><strong>ERROR: Cart query failed - " . mysqli_error($db) . "</strong></p>";
    } else {
        echo "<p><strong>Products found in cart:</strong> " . mysqli_num_rows($cartQuery) . "</p>";
        while ($row = mysqli_fetch_assoc($cartQuery)) {
            echo "<pre>";
            print_r($row);
            echo "</pre>";
        }
    }
}
?>