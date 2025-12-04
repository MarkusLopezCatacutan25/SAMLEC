<?php  
session_start();  
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure user is logged in
if (!isset($_SESSION['email'])) {  
    header("Location: index.php");  
    exit;  
}  

// Initialize cart
if (!isset($_SESSION['cart'])) {  
    $_SESSION['cart'] = [];  
}  

// Connect to database
include("connections_user.php");

// Determine which DB to use
$db = null;
if (isset($connections_user) && $connections_user instanceof mysqli) {
    $db = $connections_user;
} elseif (isset($connections) && $connections instanceof mysqli) {
    $db = $connections;
}

if (!$db) {
    die('Database connection error. Please contact support.');
}

// Handle product removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {  
    $product_id = intval($_POST['remove']);  
    $key = array_search($product_id, $_SESSION['cart'], true);
    if ($key !== false) {  
        unset($_SESSION['cart'][$key]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header("Location: cart.php");
    exit;
}  

// Fetch cart products
$cart_products = [];  
$cart_count = count($_SESSION['cart']);

if ($cart_count > 0) {
    // Remove duplicates and sanitize
    $unique_ids = array_unique(array_map('intval', $_SESSION['cart']));
    $ids_string = implode(',', $unique_ids);
    
    $query = "SELECT * FROM products WHERE product_id IN ({$ids_string})";
    $result = mysqli_query($db, $query);
    
    if ($result) {
        $cart_products = mysqli_fetch_all($result, MYSQLI_ASSOC);
    } else {
        $error_msg = "Database error: " . mysqli_error($db);
    }
}
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Shopping Cart - Radiant Fitness</title>  
    <link rel="stylesheet" href="cart.css">  
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">  
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background-color: #f5f5f5; }
        .main-container { max-width: 1200px; margin: 0 auto; background: white; min-height: 100vh; display: flex; flex-direction: column; }
        header { background-color: #333; color: white; padding: 20px; text-align: center; }
        .site-title { margin: 0; font-size: 28px; }
        .site-title a { color: white; text-decoration: none; }
        nav { background-color: #444; padding: 10px 0; }
        nav ul { list-style: none; margin: 0; padding: 0; display: flex; justify-content: center; gap: 30px; }
        nav a { color: white; text-decoration: none; padding: 10px 15px; }
        nav a:hover { background-color: #555; border-radius: 4px; }
        .cart-container { flex: 1; padding: 30px; }
        .cart-container h3 { font-size: 24px; margin-bottom: 20px; }
        .error { color: red; padding: 15px; background-color: #ffe6e6; border-radius: 4px; margin-bottom: 20px; }
        .empty-message { padding: 40px; text-align: center; }
        .empty-message a { color: #3498db; text-decoration: none; font-weight: 600; }
        .cart-item { display: flex; gap: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 15px; align-items: flex-start; }
        .cart-item img { width: 120px; height: 120px; object-fit: cover; border-radius: 4px; }
        .product-details { flex: 1; }
        .product-details h4 { margin: 0 0 10px 0; font-size: 18px; }
        .product-details p { margin: 8px 0; }
        .price { font-weight: 600; font-size: 16px; color: #27ae60; }
        .quantity-input { width: 70px; padding: 5px; border: 1px solid #ddd; border-radius: 4px; }
        .remove-button { background-color: #e74c3c; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; }
        .remove-button:hover { background-color: #c0392b; }
        .checkout-summary { background-color: #f9f9f9; padding: 20px; border-radius: 8px; margin-top: 30px; text-align: right; }
        .checkout-summary h3 { margin-top: 0; }
        .checkout-button { background-color: #27ae60; color: white; border: none; padding: 12px 30px; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: 600; }
        .checkout-button:hover { background-color: #229954; }
        footer { background-color: #333; color: white; text-align: center; padding: 15px; margin-top: auto; }
    </style>
</head>  
<body>  
    <div class="main-container">  
        <header>  
            <h1 class="site-title"><a href="user.php">RADIANT FITNESS</a></h1>  
        </header>  

        <nav>  
            <ul>  
                <li><a href="user.php"><i class="fas fa-home"></i> Home</a></li>  
                <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart (<?php echo $cart_count; ?>)</a></li>  
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>  
            </ul>  
        </nav>  

        <div class="cart-container">  
            <h3>Your Shopping Cart</h3>  
            
            <?php if (isset($error_msg)): ?>
                <div class="error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <?php if (empty($cart_products)): ?>  
                <div class="empty-message">
                    <p>Your cart is empty.</p>
                    <p><a href="user.php">Continue Shopping</a></p>  
                </div>
            <?php else: ?>  
                <form method="POST" action="checkout.php" id="checkout-form">
                    <?php foreach ($cart_products as $product): ?>  
                        <div class="cart-item">  
                            <input type="checkbox" name="selected_products[]" value="<?php echo (int)$product['product_id']; ?>" checked style="margin-top: 10px;">  

                            <?php   
                            $imageArray = explode(',', $product['images'] ?? ''); 
                            $firstImage = trim($imageArray[0] ?? '');
                            $imagePath = !empty($firstImage) ? 'uploads/' . $firstImage : 'placeholder.jpg';
                            $displayImage = file_exists($imagePath) ? $imagePath : 'placeholder.jpg';
                            ?>  
                            <img src="<?php echo htmlspecialchars($displayImage); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">  

                            <div class="product-details">  
                                <h4><?php echo htmlspecialchars($product['product_name']); ?></h4>  
                                <p class="price">Price: ₱<?php echo number_format((float)$product['product_price'], 2); ?></p>
                                <p>
                                    <label>Quantity:</label>
                                    <input type="number" name="quantity[<?php echo (int)$product['product_id']; ?>]" value="1" min="1" max="100" class="quantity-input">  
                                </p>
                                <button type="button" onclick="removeItem(<?php echo (int)$product['product_id']; ?>)" class="remove-button">Remove from Cart</button>
                            </div>  
                        </div>  
                    <?php endforeach; ?>
                    
                    <div class="checkout-summary">  
                        <h3>Order Summary</h3>
                        <p>Total Items: <strong><?php echo count($cart_products); ?></strong></p>
                        <p>Total Price: <strong>₱<?php   
                            $total = 0;  
                            foreach ($cart_products as $product) {  
                                $total += (float)$product['product_price'];  
                            }  
                            echo number_format($total, 2);   
                        ?></strong></p>  
                        <button type="submit" class="checkout-button">Proceed to Checkout</button>  
                    </div>
                </form>
                
                <form id="remove-form" method="POST" style="display: none;">
                    <input type="hidden" name="remove" id="remove-id" value="">
                </form>
                
                <script>
                function removeItem(id) {
                    if (confirm('Remove this item from cart?')) {
                        document.getElementById('remove-id').value = id;
                        document.getElementById('remove-form').submit();
                    }
                }
                </script>
            <?php endif; ?>  
        </div>  

        <footer>  
            <p>&copy; 2025 Radiant Fitness. All rights reserved.</p>  
        </footer>  
    </div>  
</body>  
</html>