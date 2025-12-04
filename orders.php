<?php
session_start();

// Include the database connection file
if (!file_exists('connections_orders.php')) {
    die("Error: connections_orders.php file not found.");
}

include("connections_orders.php");

/* Use the correct connection variable */
$conn = isset($connections) ? $connections : null;

if (!$conn || !is_object($conn)) {
    die("Database connection not available. Please check connections_orders.php");
}

/* Handle order status update */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $update_query = "UPDATE orders SET status = '$status' WHERE id = $order_id";
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success_message'] = "Order status updated successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to update order status: " . mysqli_error($conn);
    }
    header("Location: orders.php");
    exit;
}

/* Handle order cancellation */
if (isset($_GET['cancel_id'])) {
    $order_id = (int)$_GET['cancel_id'];
    
    $update_query = "UPDATE orders SET status = 'Canceled' WHERE id = $order_id";
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success_message'] = "Order #" . $order_id . " has been canceled.";
    } else {
        $_SESSION['error_message'] = "Failed to cancel order: " . mysqli_error($conn);
    }
    header("Location: orders.php");
    exit;
}

/* Fetch all orders */
$order_query = mysqli_query($conn, "SELECT * FROM orders ORDER BY created_at DESC");
$orders = [];
$error_msg = null;

if (!$order_query) {
    $error_msg = "Database query failed: " . mysqli_error($conn);
} else {
    $orders = mysqli_fetch_all($order_query, MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Manage Orders</title>
    <link rel="stylesheet" href="orders.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 2000; overflow-y: auto; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 24px; border-radius: 8px; width: 90%; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); margin: 20px auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h2 { margin: 0; font-size: 1.5rem; }
        .close-btn { background: none; border: none; font-size: 24px; cursor: pointer; color: #666; }
        .close-btn:hover { color: #000; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #333; }
        .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-family: 'Poppins', sans-serif; font-size: 14px; box-sizing: border-box; }
        .form-group .customer-info { padding: 10px; background: #f5f5f5; border-radius: 6px; color: #666; font-weight: 500; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s; font-size: 14px; }
        .btn-primary { background: #28a745; color: white; }
        .btn-primary:hover { background: #218838; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; animation: slideIn 0.3s; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-close { background: none; border: none; cursor: pointer; color: inherit; font-size: 18px; font-weight: bold; padding: 0; width: 24px; height: 24px; }
        @keyframes slideIn { from { transform: translateY(-10px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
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
        <li><a href="orders.php" style="font-weight:600;color:#3498db;">Orders</a></li>
        <li><a href="modify_users.php">Users</a></li>
    </ul>
</div>

<div class="main-content">
    <h1>📦 Orders Management</h1>

    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <span>✓ <?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';" aria-label="Close">×</button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error">
            <span>✕ <?php echo htmlspecialchars($_SESSION['error_message']); ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';" aria-label="Close">×</button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-error">
            <span><?php echo htmlspecialchars($error_msg); ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';" aria-label="Close">×</button>
        </div>
    <?php endif; ?>

    <div class="orders-table-container">
        <?php if (!empty($orders) && is_array($orders)): ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer Name</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Order Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): 
                        $order_id = isset($order['id']) ? (int)$order['id'] : 0;
                        $customer_name = isset($order['customer_name']) ? htmlspecialchars($order['customer_name']) : 'N/A';
                        $total_amount = isset($order['total_amount']) ? (float)$order['total_amount'] : 0;
                        $status = isset($order['status']) ? htmlspecialchars($order['status']) : 'Unknown';
                        $created_at = isset($order['created_at']) ? $order['created_at'] : date('Y-m-d');
                    ?>
                        <tr>
                            <td><strong>#<?php echo $order_id; ?></strong></td>
                            <td><?php echo $customer_name; ?></td>
                            <td><strong>₱<?php echo number_format($total_amount, 2); ?></strong></td>
                            <td>
                                <span class="status <?php echo strtolower(str_replace(' ', '-', $status)); ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(date('M d, Y', strtotime($created_at))); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <?php if ($status !== 'Canceled' && $status !== 'Delivered'): ?>
                                        <button class="arrange-button" type="button" onclick="openShippingModal(<?php echo $order_id; ?>, '<?php echo addslashes($customer_name); ?>', '<?php echo addslashes($status); ?>')">
                                            <i class="fas fa-truck"></i> Arrange Shipping
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($status !== 'Canceled' && $status !== 'Delivered'): ?>
                                        <a href="orders.php?cancel_id=<?php echo $order_id; ?>" 
                                           class="delete-button" 
                                           onclick="return confirm('Are you sure you want to cancel Order #<?php echo $order_id; ?>?');">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 60px 20px; color: #999;">
                <i class="fas fa-inbox" style="font-size: 4rem; margin-bottom: 16px; display: block; opacity: 0.5;"></i>
                <p style="font-size: 1.2rem; margin: 0; font-weight: 500;">No orders found.</p>
                <p style="font-size: 0.95rem; margin-top: 8px; color: #bbb;">All orders will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Arrange Shipping Modal -->
<div id="shippingModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-truck"></i> Arrange Shipping</h2>
            <button type="button" class="close-btn" onclick="closeShippingModal();" title="Close">&times;</button>
        </div>
        
        <form method="POST" action="orders.php" id="shippingForm">
            <input type="hidden" name="update_status" value="1">
            <input type="hidden" name="order_id" id="orderIdInput" value="0">
            
            <div class="form-group">
                <label>Customer Name</label>
                <div class="customer-info" id="customerNameDisplay">-</div>
            </div>

            <div class="form-group">
                <label>Current Status</label>
                <div class="customer-info" id="currentStatusDisplay">-</div>
            </div>

            <div class="form-group">
                <label for="statusSelect">Update Status to *</label>
                <select name="status" id="statusSelect" required>
                    <option value="">-- Select Status --</option>
                    <option value="Processing">⚙️ Processing</option>
                    <option value="Shipped">📦 Shipped</option>
                    <option value="Delivered">✓ Delivered</option>
                </select>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeShippingModal();">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Shipping Status
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openShippingModal(orderId, customerName, currentStatus) {
    if (!orderId || orderId <= 0) {
        alert('Invalid order ID');
        return;
    }
    document.getElementById('orderIdInput').value = orderId;
    document.getElementById('customerNameDisplay').textContent = decodeURIComponent(customerName) || 'Customer';
    document.getElementById('currentStatusDisplay').textContent = decodeURIComponent(currentStatus) || 'Unknown';
    document.getElementById('statusSelect').value = '';
    document.getElementById('shippingModal').classList.add('active');
}

function closeShippingModal() {
    document.getElementById('shippingModal').classList.remove('active');
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('shippingModal');
    if (event.target === modal) {
        closeShippingModal();
    }
});

// Close alert messages after 5 seconds
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.display = 'none';
    }, 5000);
});

// Keyboard support: ESC to close modal
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeShippingModal();
    }
});
</script>

</body>
</html>