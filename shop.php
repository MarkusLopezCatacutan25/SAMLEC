<?php  
session_start();  
include("connections.php");  
include("connections_user.php");  

// Initialize cart count  
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;  

// Fetch products from database  
$sql = "SELECT * FROM products";  
$result = mysqli_query($connections, $sql);  
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <link rel="stylesheet" href="style_shop.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <title>Shop | Radiant Fitness</title>  
</head>  
<body>  
    <header class="header">  
        <h1 class="site-title"><a href="user.php">RADIANT FITNESS</a></h1>
        
        <div class="search-container">
            <input type="text" id="search" placeholder="Search products...">
            <button type="button" class="search-button"><i class="fas fa-search"></i></button>
        </div>
        
        <div class="header-info">  
            <nav class="navbar">  
                <ul>  
                    <li><a href="user.php">Home</a></li>  
                    <li class="cart-summary">  
                        <a href="cart.php">  
                            <i class="fas fa-shopping-cart"></i> <span><?php echo $cart_count; ?></span>  
                        </a>  
                    </li>  
                    <li><a href="logout.php">Logout</a></li>  
                </ul>  
            </nav>  
        </div>  
    </header>

    <div class="main-content">
        <?php   
        // Group products by product type  
        $product_types = [];  
        foreach ($products as $product) {  
            $type = isset($product['product_type']) ? $product['product_type'] : 'Uncategorized'; 
            $product_types[$type][] = $product; 
        }  
        ?>  

        <?php foreach ($product_types as $category => $items): ?>  
            <div class="category-section">
                <h2 class="category-label"><?php echo htmlspecialchars($category); ?></h2>  
                <div class="category-products">  
                    <?php foreach ($items as $product): ?>  
                        <a href="product.php?id=<?php echo $product['product_id']; ?>" class="product-card-link">
                        <div class="product-card" data-name="<?php echo strtolower(htmlspecialchars($product['product_name'])); ?>">
                            <div class="product-image">
                                <?php
                                    $images = explode(',', $product['images']);
                                    $image_path = 'upload/' . htmlspecialchars(trim($images[0]));
                                    if (!empty($images[0]) && file_exists($image_path)) {
                                        $imgPath = $image_path;
                                    } else {
                                        $imgPath = 'images/placeholder.jpg';
                                    }
                                ?>
                                <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" style="width:100%;height:100%;object-fit:cover;">
                            </div>
                            <div class="product-details">
                                <h3><span class="product-name-link"><?php echo htmlspecialchars($product['product_name']); ?></span></h3>  
                                <p class="price">₱<?php echo number_format($product['product_price'], 2); ?></p>  
                                <p class="rating">
                                    <i class="fas fa-star"></i>
                                    <?php echo isset($product['rating']) ? htmlspecialchars($product['rating']) : 'N/A'; ?>
                                </p>
                            </div>
                        </div>
                        </a>
                    <?php endforeach; ?>  
                </div>
            </div>  
        <?php endforeach; ?>  
    </div>  

    <footer class="footer">  
        <p>&copy; 2025 Radiant Fitness. All rights reserved.</p>  
    </footer>  

    <script>  
        // Search functionality  
        document.getElementById('search').addEventListener('input', function () {  
            let filter = this.value.toLowerCase();  
            let cards = document.querySelectorAll('.product-card');  
            let categories = document.querySelectorAll('.category-section');
            
            // First, hide/show product cards
            cards.forEach(card => {  
                let productName = card.getAttribute('data-name');
                if (productName.includes(filter)) {  
                    card.style.display = "";  
                } else {  
                    card.style.display = "none";  
                }  
            });
            
            // Then check if any category has visible products
            categories.forEach(category => {
                let hasVisibleProducts = false;
                const productsInCategory = category.querySelectorAll('.product-card');
                
                productsInCategory.forEach(product => {
                    if (product.style.display !== "none") {
                        hasVisibleProducts = true;
                    }
                });
                
                // Show/hide category based on whether it has visible products
                category.style.display = hasVisibleProducts ? "" : "none";
            });
        });
        
        // Also trigger search on button click
        document.querySelector('.search-button').addEventListener('click', function() {
            const event = new Event('input');
            document.getElementById('search').dispatchEvent(event);
        });
    </script>  
</body>  
</html>