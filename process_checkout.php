<?php  
session_start();  
include("connections.php");  
include("connections_user.php");  

// Ensure the user is logged in  
if (!isset($_SESSION['email'])) {  
    header("Location: index.php");  
    exit;  
}  

// Check if `selected_products` is set in the POST request  
if (!isset($_POST['selected_products']) || empty($_POST['selected_products'])) {  
    echo "No products selected for checkout.";  
    exit;  
}  

// Get and sanitize selected products  
$selected_products = $_POST['selected_products'];  
$selected_products = array_map('intval', $selected_products);   

// Fetch product details from the database  
$product_ids = implode(',', $selected_products);  
$sql = "SELECT * FROM products WHERE product_id IN ($product_ids)";  
$result = mysqli_query($connections, $sql);  

if ($result) {  
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);  
    
    // Example: Calculate total amount  
    $product_total = array_sum(array_column($products, 'product_price'));  
    $delivery_fee = 36;  // Fixed delivery fee  
    $total_amount = $product_total + $delivery_fee;  // Total amount including delivery fee  

    // Capture order details  
    $email = $_POST['email'];  
    $first_name = $_POST['first_name'];  
    $last_name = $_POST['last_name'];  
    $address1 = $_POST['address1'];  
    $address2 = $_POST['address2'];  
    $postal_code = $_POST['postal_code'];  
    $city = $_POST['city'];  
    $phone = $_POST['phone'];  
    $payment_method = $_POST['payment_method'];  

    // Store credit card details if the selected payment method is 'credit_card'  
    if ($payment_method === 'credit_card') {  
        $card_number = $_POST['card_number'];  
        $exp_date = $_POST['exp_date'];  
        $security_code = $_POST['security_code'];  
        $name_on_card = $_POST['name_on_card'];  

        // Validate the card details here (basic validation)  
        if (empty($card_number) || empty($exp_date) || empty($security_code) || empty($name_on_card)) {  
            echo "Please fill in all credit card fields.";  
            exit;  
        }  
        // Process credit card payment as needed  
    }  

    // Insert order into the database (pseudo-code; adjust according to your DB schema)  
    $sql_insert_order = "INSERT INTO orders (email, first_name, last_name, address1, address2, postal_code, city, phone, payment_method, total_amount)   
                         VALUES ('$email', '$first_name', '$last_name', '$address1', '$address2', '$postal_code', '$city', '$phone', '$payment_method', '$total_amount')";  
    
    if (mysqli_query($connections, $sql_insert_order)) {  
        echo "Order processed successfully.";  
        // Optionally, clear cart or perform other actions  
    } else {  
        echo "Error processing order: " . mysqli_error($connections);  
    }  
} else {  
    echo "Error fetching product details.";  
}  
?>