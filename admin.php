<?php  
// Include your database connections  
include("connections.php"); 
include("connections_user.php"); 

// Determine which connection to use
$conn = null;
if (isset($connections) && $connections instanceof mysqli) {
    $conn = $connections;
} elseif (isset($connections_user) && $connections_user instanceof mysqli) {
    $conn = $connections_user;
} else {
    die("Database connection error");
}

// Initialize default values
$product_data = [
    'total_products' => 0,
    'total_stock' => 0,
    'total_sold' => 0
];
$order_data = ['total_orders' => 0];
$customer_data = ['total_customers' => 0];

// Fetch product counts and metrics  
$product_count_query = mysqli_query($conn, "SELECT COUNT(*) AS total_products, COALESCE(SUM(stock), 0) AS total_stock, COALESCE(SUM(sold), 0) AS total_sold FROM products");  

if ($product_count_query) {  
    $product_data = mysqli_fetch_assoc($product_count_query);  
} else {
    echo "<!-- Product query error: " . mysqli_error($conn) . " -->";
}

// Fetch order counts
$order_count_query = mysqli_query($conn, "SELECT COUNT(*) AS total_orders FROM orders");  

if ($order_count_query) {  
    $order_data = mysqli_fetch_assoc($order_count_query);  
} else {
    echo "<!-- Order query error: " . mysqli_error($conn) . " -->";
}

// Fetch customer counts
$customer_count_query = mysqli_query($conn, "SELECT COUNT(DISTINCT customer_id) AS total_customers FROM orders");  

if ($customer_count_query) {  
    $customer_data = mysqli_fetch_assoc($customer_count_query);  
} else {
    echo "<!-- Customer query error: " . mysqli_error($conn) . " -->";
}
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Admin Dashboard</title>  
    <link rel="stylesheet" href="style_admin.css">  
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">  
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>  
        .dashboard {  
            display: flex;  
            flex-wrap: wrap;  
            justify-content: space-between;  
            gap: 20px;
        }  

        .nav-container {  
            margin-right: auto;  
        }  

        .nav-container a {  
            color: white;  
            text-decoration: none;  
            padding: 10px;  
            display: block;  
            transition: box-shadow 0.3s ease;  
        }  

        .nav-container a:hover {  
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);  
        }  

        .navbar {  
            position: absolute;  
            top: 10px;  
            left: 10px;  
            padding: 10px;  
            border-radius: 5px;  
        }  

        .navbar ul {  
            list-style-type: none;  
            margin: 0;  
            padding: 0;  
            display: flex;  
            gap: 10px;  
        }  

        .navbar ul li {  
            display: inline;  
        }  

        .navbar ul li a {  
            color: white;  
            text-decoration: none;  
            padding: 10px;  
        }  

        .navbar ul li a:hover {  
            font-weight: bolder;  
        }  

        .card {  
            background: #ffffff;  
            padding: 20px;  
            border-radius: 8px;  
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);  
            flex: 1 1 calc(20% - 16px);
            min-width: 200px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }  

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .card h3 {  
            margin-top: 0;  
            color: #555;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }  

        .metrics {  
            font-size: 36px;  
            font-weight: bold;  
            color: #3498db;  
            margin: 15px 0;
        }  

        .card-icon {
            font-size: 32px;
            color: #3498db;
            margin-bottom: 10px;
        }

        .button {  
            padding: 10px 20px;  
            background-color: #007bff;  
            color: white;  
            border: none;  
            border-radius: 5px;  
            cursor: pointer;  
            text-decoration: none;  
            display: inline-block;  
        }  

        .button:hover {  
            background-color: #0056b3;  
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
    </style>  
</head>  
<body>  

<div class="header">  
    <?php include("nav1.php"); ?>  
    <h1 class="site-title">RADIANT FITNESS</h1>  
</div>  

<div class="sidebar">  
    <h2>Admin Menu</h2>  
    <ul>  
        <li><a href="admin.php">Dashboard</a></li> 
        <li><a href="my_products.php">My Products</a></li>   
        <li><a href="orders.php">Orders</a></li>  
        <li><a href="modify_users.php">Users</a></li>  
    </ul>  
</div>  

<div class="main-content">  
    <h1>📊 Admin Panel - Dashboard Overview</h1>  
    <div class="stats-grid">  
        <div class="card">  
            <div class="card-icon"><i class="fas fa-box"></i></div>
            <h3>Total Products</h3>  
            <div class="metrics"><?php echo htmlspecialchars($product_data['total_products'] ?? 0); ?></div>  
        </div>  
        
        <div class="card">  
            <div class="card-icon"><i class="fas fa-warehouse"></i></div>
            <h3>Total Stock</h3>  
            <div class="metrics"><?php echo htmlspecialchars($product_data['total_stock'] ?? 0); ?></div>  
        </div>  
        
        <div class="card">  
            <div class="card-icon"><i class="fas fa-chart-bar"></i></div>
            <h3>Total Sold</h3>  
            <div class="metrics"><?php echo htmlspecialchars($product_data['total_sold'] ?? 0); ?></div>  
        </div>  
        
        <div class="card">  
            <div class="card-icon"><i class="fas fa-shopping-cart"></i></div>
            <h3>Total Orders</h3>  
            <div class="metrics"><?php echo htmlspecialchars($order_data['total_orders'] ?? 0); ?></div>  
        </div>  
        
        <div class="card">  
            <div class="card-icon"><i class="fas fa-users"></i></div>
            <h3>Total Customers</h3>  
            <div class="metrics"><?php echo htmlspecialchars($customer_data['total_customers'] ?? 0); ?></div>  
        </div>  
    </div>  
</div>  

</body>  
</html>