<?php  
// Include the database connection  
include("connections.php"); 
include("connections_user.php"); 


// Handle form submission  
if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    $product_name = $_POST['name'];  
    $product_price = $_POST['price'];  
    $product_description = $_POST['description'];  
    $stock = $_POST['stock'];  
    $images = $_FILES['images'];  

    // Array to hold image paths  
    $imagePaths = [];  

    // Process uploaded images  
    for ($i = 0; $i < count($images['name']); $i++) {  
        $image = $images['name'][$i];  
        $image_temp = $images['tmp_name'][$i];  
        if (!empty($image)) {  
            if (move_uploaded_file($image_temp, "upload/$image")) {  
                $imagePaths[] = $image;  
            } else {  
                error_log("Failed to upload image: $image");  
            }  
        }  
    }  

    $imageString = implode(",", $imagePaths);  

    $sql = "INSERT INTO products (product_name, product_price, product_description, images, stock) VALUES ('$product_name', '$product_price', '$product_description', '$imageString', '$stock')";  

    if (mysqli_query($connections, $sql)) {  
        header("Location: admin.php"); // Redirect to admin page after successful insertion  
        exit;  
    } else {  
        echo "Error: " . mysqli_error($connections);  
    }  
}  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Add Product</title>  
    <link rel="stylesheet" href="style_admin.css">  <!-- Ensure this path is correct -->  
</head>  
<body>   
<div class="header">  
        <?php include("nav1.php"); ?>  
        <h1 class="site-title">RADIANT FITNESS</h1>  
    </div>  

    <div class="sidebar">  
        <h2>Admin Menu</h2>  
        <ul>  
            <li><a href="#">Dashboard</a></li>  
            <li><a href="#">My Products</a></li>  
            <li><a href="#">Orders</a></li>  
            <li><a href="#">Users</a></li>  
        </ul>  
    </div>  

    <div class="main-content">  
        <h1>Admin Panel - Manage Products</h1>  

        <div class="form-container">  
        <h1>Add New Product</h1>  
    <form action="addproduct.php" method="POST" enctype="multipart/form-data">  
        <label for="name">Product Name:</label>  
        <input type="text" id="name" name="name" required>  

        <label for="price">Price(₱):</label>  
        <input type="number" id="price" name="price" required step="0.01">  

        <label for="stock">Stock:</label>  
        <input type="number" id="stock" name="stock" required>  

        <label for="description">Description:</label>  
        <textarea id="description" name="description" required></textarea>  

        <label for="images">Upload Images:</label>  
        <input type="file" id="images" name="images[]" multiple>  

        <button type="submit" class="add-product">Add Product</button>  
    </form>  
    <a href="admin.php" class="cancel">Cancel</a>  
</div>  

</body>  
</html>  