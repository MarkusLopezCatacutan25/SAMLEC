<?php  
session_start();  
include("connections_user.php");  

if (!isset($_SESSION['email'])) {  
    header("Location: index.php");  
    exit;  
}  

if (!isset($_SESSION['cart'])) {  
    $_SESSION['cart'] = [];  
}  

$cart_count = count($_SESSION['cart']);  

// Fetch volleyball products from the database  
$product_query = mysqli_query($connections_user, "SELECT p.* FROM products p 
    JOIN product_categories pc ON p.product_id = pc.product_id 
    JOIN categories c ON pc.category_id = c.category_id 
    WHERE c.category_name = 'Volleyball'");  
if ($product_query) {  
    $products = mysqli_fetch_all($product_query, MYSQLI_ASSOC);  
} else {  
    echo "<script>alert('Failed to retrieve volleyball products.');</script>";  
    $products = [];  
}  

// Fetch all categories for navigation  
$categories_query = mysqli_query($connections_user, "SELECT * FROM categories");  
if ($categories_query) {  
    $categories = mysqli_fetch_all($categories_query, MYSQLI_ASSOC);  
} else {  
    $categories = [];  
}  

if (isset($_POST['add_to_cart'])) {  
    $_SESSION['cart'][] = $_POST['product_id'];  
    echo "<script>alert('Product added to cart!');</script>";  
}  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Volleyball - Radiant Fitness</title>  
    <link rel="stylesheet" href="user_style.css">  
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">  
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">  
</head>  
<body class="body">  

    <!-- Header -->  
    <header class="header">  
        <div class="site-title">  
            <a href="user.php">RADIANT FIT</a>  
        </div>  
        
        <div class="search-container">  
            <input type="text" placeholder="Search volleyball gear..." id="searchInput">  
            <button class="search-button" onclick="searchProducts()">  
                <i class="fas fa-search"></i>  
            </button>  
        </div>  
        
        <div class="header-info">  
            <?php include("nav1.php"); ?>  
            <div class="cart-summary">  
                <a href="cart.php">  
                    <i class="fas fa-shopping-cart"></i>  
                    Cart (<?php echo $cart_count; ?>)  
                </a>  
            </div>  
        </div>  
    </header>  

    <!-- Category Navigation -->
    <section class="categories-container">
        <h3>Sport Categories</h3>
        <div class="categories">
            <a href="basketball.php" class="category" style="text-decoration:none; color:inherit; width:180px; text-align:center;">
                <div class="category-icon" style="font-size:28px; margin-bottom:6px;">
                    <i class="fas fa-basketball-ball"></i>
                </div>
                <p>Basketball</p>
            </a>
            <a href="gym.php" class="category" style="text-decoration:none; color:inherit; width:180px; text-align:center;">
                <div class="category-icon" style="font-size:28px; margin-bottom:6px;">
                    <i class="fas fa-dumbbell"></i>
                </div>
                <p>Gym</p>
            </a>
            <a href="running.php" class="category" style="text-decoration:none; color:inherit; width:180px; text-align:center;">
                <div class="category-icon" style="font-size:28px; margin-bottom:6px;">
                    <i class="fas fa-running"></i>
                </div>
                <p>Running</p>
            </a>
            <a href="swimming.php" class="category" style="text-decoration:none; color:inherit; width:180px; text-align:center;">
                <div class="category-icon" style="font-size:28px; margin-bottom:6px;">
                    <i class="fas fa-swimmer"></i>
                </div>
                <p>Swimming</p>
            </a>
            <a href="volleyball.php" class="category" style="text-decoration:none; color:inherit; width:180px; text-align:center;">
                <div class="category-icon" style="font-size:28px; margin-bottom:6px; background:#fce4ec; color:#c2185b;">
                    <i class="fas fa-volleyball-ball"></i>
                </div>
                <p style="font-weight:600; color:#c2185b;">Volleyball</p>
            </a>
        </div>
    </section>

    <!-- Volleyball Products -->  
    <section class="products-container" aria-label="Volleyball Products">  
        <h3>Volleyball Gear & Equipment</h3>  
        <div class="products">  
            <?php if (!empty($products)) : ?>  
                <?php foreach ($products as $product): ?>  
                    <div class="product">  
                        <a href="product.php?id=<?php echo htmlspecialchars($product['product_id']); ?>">  
                            <?php  
                            $images = explode(',', $product['images']);  
                            $image_path = 'upload/' . htmlspecialchars(trim($images[0]));  
                            if (file_exists($image_path) && !empty($images[0])) {  
                                echo "<img src=\"{$image_path}\" alt=\"" . htmlspecialchars($product['product_name']) . "\">";  
                            } else {  
                                echo "<img src=\"placeholder.jpg\" alt=\"No image available\">";  
                            }  
                            ?>  
                            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>  
                        </a>  
                        <p class="price">₱<?php echo number_format($product['product_price'], 2); ?></p>  
                        <form method="POST" style="margin-top: auto;">
                            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                        </form>
                    </div>  
                <?php endforeach; ?>  
            <?php else: ?>  
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-volleyball-ball" style="font-size: 48px; margin-bottom: 20px; color: #ddd;"></i>
                    <h3>No Volleyball Products Available</h3>
                    <p>Check back soon for new volleyball gear!</p>
                </div>
            <?php endif; ?>  
        </div>  
    </section>  

    

    <footer class="footer">  
        <p>&copy; 2025 Radiant Fitness. All rights reserved.</p>  
    </footer>  

    <script>
        function searchProducts() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const products = document.querySelectorAll('.product');
            
            products.forEach(product => {
                const productName = product.querySelector('h3').textContent.toLowerCase();
                if (productName.includes(searchTerm)) {
                    product.style.display = 'flex';
                } else {
                    product.style.display = 'none';
                }
            });
        }
        
        // Allow search on Enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchProducts();
            }
        });
    </script>

</body>  
</html>
