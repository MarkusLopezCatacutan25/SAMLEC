<?php  
session_start();  
include("connections.php");  

// Check if the form has been submitted and retrieve data  
if ($_SERVER['REQUEST_METHOD'] == 'POST') {  
    // Check if the necessary POST variables are set  
    $email = isset($_POST['email']) ? $_POST['email'] : 'Guest';  
    $first_name = isset($_POST['first_name']) ? $_POST['first_name'] : '';  
    $total_amount = isset($_POST['total_amount']) ? $_POST['total_amount'] : 0;  
    $selected_products = isset($_POST['selected_products']) ? json_decode($_POST['selected_products'], true) : [];  

} else {  
    // Redirect if accessed directly without form submission  
    header("Location: checkout.php");  
    exit;  
}  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <title>Thank You</title>  
    <link rel="stylesheet" href="style_checkout.css">  
</head>  
<body>  
    <div class="thankyou-container">  
        <h1>Thank You, <?php echo htmlspecialchars($first_name); ?>!</h1>  
        <p>Your order has been confirmed.</p>  
        <p>Order Total: ₱<?php echo number_format($total_amount, 2); ?></p>  
        <p>We appreciate your business and will process your order shortly.</p>  
        <p><a href="shop.php">Shop More</a></p>  
    </div>  
</body>  
</html>