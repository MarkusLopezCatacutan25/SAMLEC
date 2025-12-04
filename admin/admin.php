<?php  
include("C:/xampp/htdocs/Catacutan/connections.php");


$query = mysqli_query($connections, "SELECT * FROM products");  
$products = mysqli_fetch_all($query, MYSQLI_ASSOC);  

// Handle product deletion  
if (isset($_GET['delete_id'])) {  
    $delete_id = $_GET['delete_id'];  
    mysqli_query($connections, "DELETE FROM products WHERE id='$delete_id'");  
    header("Location: admin.php");  // Redirect after deletion  
    exit; // Ensure you exit   
}  

// Handle product modification and adding  
if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    $name = $_POST['name'];  
    $price = $_POST['price'];  
    $image = $_FILES['image']['name'];  
    $image_temp = $_FILES['image']['tmp_name'];  
    $id = $_POST['id'] ?? null; // For updating products  

    // Upload image  
    if (!empty($image)) {  
        move_uploaded_file($image_temp, "upload/$image");  
    }  

    if ($id) {  
        // Update existing product  
        $sql = "UPDATE products SET name='$name', price='$price', image='$image' WHERE id='$id'";  
    } else {  
        // Insert new product  
        $sql = "INSERT INTO products (name, price, image) VALUES ('$name', '$price', '$image')";  
    }  

    mysqli_query($connections, $sql);  
    header("Location: admin.php");  // Redirect after saving  
    exit; // Ensure you exit   
}  

// Fetch existing user accounts  
$user_query = mysqli_query($connections, "SELECT * FROM users");  
$users = mysqli_fetch_all($user_query, MYSQLI_ASSOC);  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Admin Panel</title>  
    <style>  
        /* Add your styles here */  
    </style>  
</head>  
<body>  
    <h1>Admin Panel</h1>  

    <h2>Manage Products</h2>  
    <form method="POST" enctype="multipart/form-data">  
        <input type="hidden" name="id" id="product-id" value="" />  
        <input type="text" name="name" placeholder="Product Name" required />  
        <input type="text" name="price" placeholder="Price" required />  
        <input type="file" name="image" accept="image/*" /><br>  
        <button type="submit">Save Product</button>  
    </form>  

    <h3>Existing Products</h3>  
    <ul>  
        <?php foreach ($products as $product): ?>  
            <li>  
                <img src="upload/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" width="100" />  
                <p><?php echo $product['name']; ?> - $<?php echo $product['price']; ?></p>  
                <a href="admin.php?delete_id=<?php echo $product['id']; ?>">Delete</a>  
                <button onclick="editProduct(<?php echo json_encode($product); ?>)">Edit</button>  
            </li>  
        <?php endforeach; ?>  
    </ul>  

    <h2>Manage Users</h2>  
    <ul>  
        <?php foreach ($users as $user): ?>  
            <li>  
                <?php echo $user['name']; ?> (<?php echo $user['email']; ?>)  
                <button onclick="editUser(<?php echo json_encode($user); ?>)">Edit</button>  
            </li>  
        <?php endforeach; ?>  
    </ul>  

    <script>  
        function editProduct(product) {  
            document.getElementById('product-id').value = product.id;  
            document.querySelector('input[name="name"]').value = product.name;  
            document.querySelector('input[name="price"]').value = product.price;  
        }  

        function editUser(user) {  
            alert('Edit user functionality not implemented yet!'); // Add logic for user editing  
        }  
    </script>  
</body>  
</html>  