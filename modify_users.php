<?php  
include("connections.php");  
ini_set('display_errors', 1);  
ini_set('display_startup_errors', 1);  
error_reporting(E_ALL);  

// Handle user update  
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {  
    $id = intval($_POST['user_id']);  
    $username = $_POST['username'];  
    $email = $_POST['email'];  

    $sql = "UPDATE mytbl SET name=?, email=? WHERE id=?";  
    $stmt = $connections->prepare($sql);  
    $stmt->bind_param("ssi", $username, $email, $id);  
    $stmt->execute();  

    header("Location: modify_users.php");  
    exit;  
}  

// Handle deletion  
if (isset($_GET['delete_id'])) {  
    $deleteId = intval($_GET['delete_id']);  
    $sql = "DELETE FROM mytbl WHERE id = ?";  
    $stmt = $connections->prepare($sql);  
    $stmt->bind_param("i", $deleteId);  
    $stmt->execute();  
    header("Location: modify_users.php");  
    exit;  
}  

// Fetch users from the database  
$sql = "SELECT id, name, email FROM mytbl";  
$result = $connections->query($sql);  

if (!$result) {  
    die("Query failed: " . $connections->error);  
}  

$users = [];  
if ($result->num_rows > 0) {  
    while ($row = $result->fetch_assoc()) {  
        $users[] = $row;  
    }  
}  

$connections->close();  
?>  
<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Admin Panel - Modify Users</title>  
    <link rel="stylesheet" href="style_admin.css">  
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
    <h1>Admin Panel - Modify Users</h1>  
    <div class="user-container">  
        <?php if (empty($users)): ?>  
            <p>No users found.</p>  
        <?php else: ?>  
            <?php foreach ($users as $user): ?>  
                <div class="user-card">  
                    <h3><?php echo htmlspecialchars($user['name']); ?></h3>  
                    <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>  
                    <div class="user-actions">  
                        <button class="edit-button" onclick="openEditModal(<?php echo htmlspecialchars($user['id']); ?>, '<?php echo htmlspecialchars(addslashes($user['name'])); ?>', '<?php echo htmlspecialchars($user['email']); ?>')">Edit</button>  
                        <button class="delete-button" onclick="openDeleteModal(<?php echo htmlspecialchars($user['id']); ?>, '<?php echo htmlspecialchars(addslashes($user['name'])); ?>')">Delete</button>  
                    </div>  
                </div>  
            <?php endforeach; ?>  
        <?php endif; ?>  
    </div>  
    
    <!-- Modal for Edit User -->  
    <div id="editModal" class="modal" style="display:none;">  
        <div class="modal-content">  
            <span class="close" onclick="closeEditModal()">&times;</span>  
            <h2>Edit User</h2>  
            <form method="POST" id="editUserForm">  
                <input type="hidden" name="user_id" id="editUserId" required>  
                <label for="username">Username:</label>  
                <input type="text" id="editUsername" name="username" required>  
                <label for="email">Email:</label>  
                <input type="email" id="editEmail" name="email" required>  
                <button type="submit" name="update_user">Update User</button>  
            </form>  
        </div>  
    </div>  

    <!-- Modal for Delete Confirmation -->  
    <div id="deleteModal" class="modal" style="display:none;">  
        <div class="modal-content">  
            <span class="close" onclick="closeModal()">&times;</span>  
            <h2>Confirm Delete</h2>  
            <p id="deleteMessage"></p>  
            <button id="confirmDeleteButton">Delete</button>  
            <button onclick="closeModal()">Cancel</button>  
        </div>  
    </div>  
    
</div>  

<script>  
function openDeleteModal(userId, username) {  
    document.getElementById('deleteMessage').innerText = `Are you sure you want to delete the user ${username}?`;  
    document.getElementById('confirmDeleteButton').onclick = function() {  
        window.location.href = 'modify_users.php?delete_id=' + userId;  
    };  
    document.getElementById('deleteModal').style.display = 'flex';  
}  

function closeModal() {  
    document.getElementById('deleteModal').style.display = 'none';  
}  

function openEditModal(userId, username, email) {  
    document.getElementById('editUserId').value = userId;  
    document.getElementById('editUsername').value = username;  
    document.getElementById('editEmail').value = email;  
    document.getElementById('editModal').style.display = 'flex';  
}  

function closeEditModal() {  
    document.getElementById('editModal').style.display = 'none';  
}  
</script>  

</body>  
</html>