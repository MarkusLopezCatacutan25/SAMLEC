<?php  
ini_set('display_errors', 1);  
ini_set('display_startup_errors', 1);  
error_reporting(E_ALL);  

$conn = new mysqli('localhost', 'root', '', 'admin_db');  

if ($conn->connect_error) {  
    die("Connection failed: " . $conn->connect_error);  
}  

// Fetch user data if editing  
$user = [];  
if (isset($_GET['id'])) {  
    $id = intval($_GET['id']);  
    $sql = "SELECT id, username, email FROM users WHERE id = ?";  
    $stmt = $conn->prepare($sql);  
    $stmt->bind_param("i", $id);  
    $stmt->execute();  
    $result = $stmt->get_result();  
    $user = $result->fetch_assoc();  
}  

// Handle update  
if ($_SERVER['REQUEST_METHOD'] === 'POST') {  
    $username = $_POST['username'];  
    $email = $_POST['email'];  
    // Update query  
    $sql = "UPDATE users SET username=?, email=? WHERE id=?";  
    $stmt = $conn->prepare($sql);  
    $stmt->bind_param("ssi", $username, $email, $id);  
    $stmt->execute();  
    
    header("Location: modify_users.php"); // Redirect after updating  
    exit;  
}  

$conn->close();  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Edit User</title>  
</head>  
<body>  
    <h1>Edit User</h1>  
    <form method="POST">  
        <label for="username">Username:</label>  
        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>  
        
        <label for="email">Email:</label>  
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>  
        
        <button type="submit">Update User</button>  
    </form>  
    <a href="modify_users.php">Cancel</a>  
</body>  
</html>