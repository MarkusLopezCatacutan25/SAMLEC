<?php  
session_start();  
include("connections.php");  
include("connections_user.php");  

// Ensure the user is logged in  
if (!isset($_SESSION['email'])) {  
    header("Location: index.php");  
    exit;  
}  

// Determine which database connection to use
$db = null;
if (isset($connections_user) && $connections_user instanceof mysqli) {
    $db = $connections_user;
} elseif (isset($connections) && $connections instanceof mysqli) {
    $db = $connections;
}

if (!$db) {
    die('Database connection error. Please contact support.');
}

// Check if checkout form was submitted  
if (!isset($_POST['checkout']) && !isset($_POST['selected_products']) && !isset($_POST['confirm_order'])) {  
    header("Location: cart.php");  
    exit;  
}  

// Check if any products were selected for checkout  
if (!isset($_POST['selected_products']) || empty($_POST['selected_products'])) {  
    echo "<script>alert('No products selected for checkout.'); window.location.href='cart.php';</script>";  
    exit;  
}  

// Get and sanitize selected products  
$selected_products = array_map('intval', $_POST['selected_products']);  
$product_ids = implode(',', $selected_products);  

error_log('checkout.php: Fetching products with IDs: ' . $product_ids);

// Fetch product details from the database  
$sql = "SELECT * FROM products WHERE product_id IN ($product_ids)";  
$result = mysqli_query($db, $sql);  

if (!$result) {
    error_log('checkout.php: Query failed - ' . mysqli_error($db));
    echo "Error fetching product details: " . mysqli_error($db);
    exit;
}

if (mysqli_num_rows($result) == 0) {
    error_log('checkout.php: No products found with IDs: ' . $product_ids);
    echo "No products found. Please go back and try again.";
    exit;
}

$products = mysqli_fetch_all($result, MYSQLI_ASSOC);  
$product_total = array_sum(array_column($products, 'product_price'));  
$delivery_fee = 36;  // Fixed delivery fee  
$total_amount = $product_total + $delivery_fee;

error_log('checkout.php: Found ' . count($products) . ' products, total: ' . $total_amount);

// Handle the order placement  
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {  
    if (!isset($_POST['selected_products']) || empty($_POST['selected_products'])) {  
        echo "<script>alert('Product selection lost. Please try again.'); window.location.href='cart.php';</script>";  
        exit;  
    }  

    $customer_email = $_SESSION['email'];
    $customer_name = trim($_POST['first_name'] ?? '') . ' ' . trim($_POST['last_name'] ?? '');
    $delivery_address = trim($_POST['address1'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cash_on_delivery';
    $status = 'Pending';

    // Validate required fields
    if (empty($customer_name) || empty($delivery_address) || empty($phone)) {
        echo "<script>alert('Please fill in all required fields.'); window.location.href='" . $_SERVER['PHP_SELF'] . "';</script>";
        exit;
    }

    // Escape strings for database
    $customer_name = mysqli_real_escape_string($db, $customer_name);
    $customer_email = mysqli_real_escape_string($db, $customer_email);
    $delivery_address = mysqli_real_escape_string($db, $delivery_address);
    $phone = mysqli_real_escape_string($db, $phone);
    $payment_method = mysqli_real_escape_string($db, $payment_method);
    $status = mysqli_real_escape_string($db, $status);

    // Check if orders table exists
    $tableCheck = mysqli_query($db, "SHOW TABLES LIKE 'orders'");
    if (!$tableCheck || mysqli_num_rows($tableCheck) == 0) {
        error_log('checkout.php: orders table not found');
        echo "Error: Orders table not found. Please contact support.";
        exit;
    }

    // Insert order into database
    $insertOrderSql = "INSERT INTO orders 
        (customer_name, customer_email, delivery_address, phone, total_amount, payment_method, status, created_at) 
        VALUES 
        ('{$customer_name}', '{$customer_email}', '{$delivery_address}', '{$phone}', {$total_amount}, '{$payment_method}', '{$status}', NOW())";

    error_log('checkout.php: Inserting order - ' . substr($insertOrderSql, 0, 150) . '...');

    $insertResult = mysqli_query($db, $insertOrderSql);
    
    if (!$insertResult) {
        error_log('checkout.php: Order insert failed - ' . mysqli_error($db));
        echo "Error placing order: " . mysqli_error($db);
        exit;
    }

    $order_id = mysqli_insert_id($db);
    error_log('checkout.php: Order created with ID: ' . $order_id);

    // Insert order items into database
    $insertedItems = 0;
    foreach ($products as $product) {
        $product_id = $product['product_id'];
        $product_name = mysqli_real_escape_string($db, $product['product_name']);
        $product_price = $product['product_price'];
        $qty = 1; // Default quantity

        // Check if order_items table exists
        $itemTableCheck = mysqli_query($db, "SHOW TABLES LIKE 'order_items'");
        if ($itemTableCheck && mysqli_num_rows($itemTableCheck) > 0) {
            $insertItemSql = "INSERT INTO order_items 
                (order_id, product_id, product_name, qty, price) 
                VALUES 
                ({$order_id}, {$product_id}, '{$product_name}', {$qty}, {$product_price})";

            if (mysqli_query($db, $insertItemSql)) {
                $insertedItems++;
            } else {
                error_log('checkout.php: Order item insert failed - ' . mysqli_error($db));
            }
        }
    }

    error_log('checkout.php: Inserted ' . $insertedItems . ' order items');

    // Clear the cart
    $_SESSION['cart'] = [];

    // Redirect to success page
    header("Location: " . $_SERVER['PHP_SELF'] . "?success=1&order_id=" . $order_id . "&total=" . urlencode($total_amount));
    exit;
}  

// Show thank you modal only if redirected after order  
$show_thank_you = isset($_GET['success']) && $_GET['success'] == 1;
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$thank_you_total = isset($_GET['total']) ? floatval($_GET['total']) : 0;
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <link rel="stylesheet" href="style_checkout.css">  
    <title>Checkout - Radiant Fitness</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: #f5f5f5; padding: 20px; }
        .checkout-container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { font-size: 28px; margin-bottom: 30px; color: #333; }
        h2 { font-size: 18px; margin: 20px 0 15px 0; color: #444; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .contact-section, .delivery-section, .payment-section { margin-bottom: 30px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        input[type="text"], input[type="email"], input[type="tel"], select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; }
        input[type="text"]:focus, input[type="email"]:focus, input[type="tel"]:focus, select:focus { outline: none; border-color: #3498db; box-shadow: 0 0 5px rgba(52, 152, 219, 0.3); }
        .order-summary { background: #f9f9f9; padding: 20px; border-radius: 4px; margin-bottom: 30px; }
        .product { padding: 10px 0; border-bottom: 1px solid #eee; }
        .product:last-child { border-bottom: none; }
        .product p { color: #555; margin: 5px 0; }
        .order-summary h3 { color: #27ae60; font-size: 20px; margin-top: 15px; }
        .card-inputs { background: #f0f0f0; padding: 15px; border-radius: 4px; margin-top: 15px; }
        .card-inputs input { background: white; }
        button[type="submit"] { width: 100%; padding: 12px; background: #27ae60; color: white; border: none; border-radius: 4px; font-size: 16px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        button[type="submit"]:hover { background: #229954; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 10% auto; padding: 30px; border-radius: 8px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        .close-button { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close-button:hover { color: #000; }
        .modal-content p { margin-bottom: 20px; color: #333; font-size: 16px; }
        .modal-content button { width: 100%; padding: 10px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .modal-content button:hover { background: #2980b9; }
    </style>
</head>  
<body>  
<div class="checkout-container">  
    <h1>Checkout</h1>  

    <?php if ($show_thank_you): ?>
        <!-- Show thank you message directly -->
        <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 20px; border-radius: 4px; text-align: center; margin-bottom: 30px;">
            <h2 style="border: none; margin: 0 0 10px 0; color: #155724;">✓ Order Placed Successfully!</h2>
            <p>Order ID: <strong>#<?php echo $order_id; ?></strong></p>
            <p>Total Amount: <strong>₱<?php echo number_format($thank_you_total, 2); ?></strong></p>
            <p>You will receive an email confirmation shortly.</p>
            <a href="user.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 4px;">Continue Shopping</a>
        </div>
    <?php else: ?>
        <form id="checkout-form" method="POST" action="">  
            <?php foreach ($selected_products as $product_id): ?>  
                <input type="hidden" name="selected_products[]" value="<?php echo $product_id; ?>">  
            <?php endforeach; ?>  

            <div class="contact-section">  
                <label for="email">Email</label>  
                <input type="email" name="email" id="email" required placeholder="Email" value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>" readonly>  
            </div>  

            <div class="delivery-section">  
                <h2>Delivery Information</h2>  
                <label for="country">Country/Region</label>  
                <select name="country" required>  
                    <option value="Philippines">Philippines</option>  
                </select>  
                <label for="first_name">First Name *</label>  
                <input type="text" name="first_name" required placeholder="First Name">  
                <label for="last_name">Last Name *</label>  
                <input type="text" name="last_name" required placeholder="Last Name">  
                <label for="address1">Address Line 1 *</label>  
                <input type="text" name="address1" required placeholder="Street Address">  
                <label for="address2">Address Line 2</label>  
                <input type="text" name="address2" placeholder="Apt, Suite, etc. (Optional)">  
                <label for="city">City *</label>  
                <input type="text" name="city" required placeholder="City">  
                <label for="postal_code">Postal Code *</label>  
                <input type="text" name="postal_code" required placeholder="Postal Code">  
                <label for="phone">Phone Number *</label>  
                <input type="tel" name="phone" required placeholder="09XXXXXXXXX">  
            </div>  

            <div class="order-summary">  
                <h2>Order Summary</h2>  
                <?php foreach ($products as $product): ?>  
                    <div class="product">  
                        <p><strong><?php echo htmlspecialchars($product['product_name']); ?></strong> - ₱<?php echo number_format($product['product_price'], 2); ?></p>  
                    </div>  
                <?php endforeach; ?>  
                <p><strong>Subtotal:</strong> ₱<?php echo number_format($product_total, 2); ?></p>  
                <p><strong>Delivery Fee:</strong> ₱<?php echo number_format($delivery_fee, 2); ?></p>  
                <h3>Total: ₱<?php echo number_format($total_amount, 2); ?></h3>  
            </div>  

            <div class="payment-section">  
                <h2>Payment Method</h2>  
                <label>  
                    <input type="radio" name="payment_method" value="cash_on_delivery" checked onchange="toggleCardInputs()"> Cash on Delivery  
                </label>  
                <label>  
                    <input type="radio" name="payment_method" value="credit_card" onchange="toggleCardInputs()"> Credit/Debit Card  
                </label>  

                <div class="card-inputs" style="display:none;">  
                    <label for="card_number">Card Number</label>  
                    <input type="text" name="card_number" placeholder="1234 5678 9012 3456">  
                    <label for="expiry_date">Expiration Date</label>  
                    <input type="text" name="expiry_date" placeholder="MM/YY">  
                    <label for="cvv">CVV</label>  
                    <input type="text" name="cvv" placeholder="123">  
                </div>  
            </div>  

            <button type="submit" name="confirm_order">Place Order</button>  
        </form>
    <?php endif; ?>
</div>  

<script>  
    function toggleCardInputs() {  
        const cardInputs = document.querySelector('.card-inputs');  
        const isChecked = document.querySelector('input[name="payment_method"]:checked').value;  
        cardInputs.style.display = isChecked === 'credit_card' ? 'block' : 'none';  
        const cardFields = cardInputs.querySelectorAll('input');  
        cardFields.forEach(field => {  
            field.required = isChecked === 'credit_card';  
        });  
    }  
</script>  
</body>  
</html>