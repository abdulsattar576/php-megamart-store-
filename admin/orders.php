<?php
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not logged in
redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Update order status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    $query = "UPDATE orders SET status = :status WHERE id = :order_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':order_id', $order_id);
    
    if ($stmt->execute()) {
        $message = "Order status updated successfully!";
    } else {
        $error = "Error updating order status. Please try again.";
    }
}

// Get all orders
$query = "SELECT o.*, u.username, u.email 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          ORDER BY o.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get order details for view
$order_details = null;
if (isset($_GET['view'])) {
    $order_id = $_GET['view'];
    
    // Get order info
    $query = "SELECT o.*, u.username, u.email, u.full_name, u.address 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE o.id = :order_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();
    $order_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get order items
    $query = "SELECT oi.*, p.name, p.image 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = :order_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $order_details = [
        'info' => $order_info,
        'items' => $order_items
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 8px;
            width: 80%;
            max-width: 800px;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status-shipped {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .order-items {
            margin: 1.5rem 0;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            margin-right: 1rem;
        }
        
        .order-item-details {
            flex: 1;
        }
        
        .order-summary {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h2 style="padding: 0 1.5rem; margin-bottom: 1rem;">Admin Panel</h2>
            <a href="index.php">Dashboard</a>
            <a href="products.php">Products</a>
            <a href="orders.php" style="background-color: #007bff; color: white;">Orders</a>
            <a href="../index.php">Back to Store</a>
        </div>
        
        <div class="admin-content">
            <h1>Manage Orders</h1>
            
            <?php if (!empty($message)): ?>
                <div style="color: green; padding: 1rem; margin-bottom: 1rem; background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div style="color: red; padding: 1rem; margin-bottom: 1rem; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background-color: #f8f9fa;">
                            <th style="padding: 0.75rem; text-align: left;">Order #</th>
                            <th style="padding: 0.75rem; text-align: left;">Customer</th>
                            <th style="padding: 0.75rem; text-align: left;">Date</th>
                            <th style="padding: 0.75rem; text-align: left;">Total</th>
                            <th style="padding: 0.75rem; text-align: left;">Status</th>
                            <th style="padding: 0.75rem; text-align: left;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $order): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 0.75rem;"><?php echo $order['id']; ?></td>
                                <td style="padding: 0.75rem;">
                                    <div><?php echo $order['username']; ?></div>
                                    <div style="font-size: 0.8rem; color: #6c757d;"><?php echo $order['email']; ?></div>
                                </td>
                                <td style="padding: 0.75rem;"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                                <td style="padding: 0.75rem;">$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td style="padding: 0.75rem;">
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="?view=<?php echo $order['id']; ?>" class="btn btn-sm">View</a>
                                        <form method="post" action="orders.php" style="display: inline;">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" style="padding: 0.25rem; font-size: 0.875rem;">
                                                <option value="pending" <?php if ($order['status'] == 'pending') echo 'selected'; ?>>Pending</option>
                                                <option value="processing" <?php if ($order['status'] == 'processing') echo 'selected'; ?>>Processing</option>
                                                <option value="shipped" <?php if ($order['status'] == 'shipped') echo 'selected'; ?>>Shipped</option>
                                                <option value="delivered" <?php if ($order['status'] == 'delivered') echo 'selected'; ?>>Delivered</option>
                                            </select>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="padding: 1rem; text-align: center;">No orders found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Order Details Modal -->
    <?php if ($order_details): ?>
    <div id="orderModal" class="modal" style="display: block;">
        <div class="modal-content">
            <span class="close" onclick="closeOrderModal()">&times;</span>
            <h2>Order #<?php echo $order_details['info']['id']; ?></h2>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 1.5rem;">
                <div>
                    <h3>Customer Information</h3>
                    <p><strong>Name:</strong> <?php echo $order_details['info']['full_name'] ?? 'Not provided'; ?></p>
                    <p><strong>Email:</strong> <?php echo $order_details['info']['email']; ?></p>
                    <p><strong>Username:</strong> <?php echo $order_details['info']['username']; ?></p>
                </div>
                
                <div>
                    <h3>Order Information</h3>
                    <p><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order_details['info']['created_at'])); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="status-badge status-<?php echo $order_details['info']['status']; ?>">
                            <?php echo ucfirst($order_details['info']['status']); ?>
                        </span>
                    </p>
                    <p><strong>Total Amount:</strong> $<?php echo number_format($order_details['info']['total_amount'], 2); ?></p>
                </div>
            </div>
            
            <?php if (!empty($order_details['info']['address'])): ?>
            <div style="margin-bottom: 1.5rem;">
                <h3>Shipping Address</h3>
                <p><?php echo nl2br(htmlspecialchars($order_details['info']['address'])); ?></p>
            </div>
            <?php endif; ?>
            
            <h3>Order Items</h3>
            <div class="order-items">
                <?php foreach ($order_details['items'] as $item): ?>
                <div class="order-item">
                    <img src="../uploads/<?php echo $item['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $item['name']; ?>">
                    <div class="order-item-details">
                        <h4><?php echo $item['name']; ?></h4>
                        <p>Quantity: <?php echo $item['quantity']; ?></p>
                    </div>
                    <div style="font-weight: bold;">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-summary">
                <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.1rem;">
                    <span>Order Total:</span>
                    <span>$<?php echo number_format($order_details['info']['total_amount'], 2); ?></span>
                </div>
            </div>
            
            <div style="margin-top: 1.5rem;">
                <form method="post" action="orders.php">
                    <input type="hidden" name="order_id" value="<?php echo $order_details['info']['id']; ?>">
                    <label for="status"><strong>Update Status:</strong></label>
                    <select id="status" name="status" style="padding: 0.5rem; margin: 0 0.5rem;">
                        <option value="pending" <?php if ($order_details['info']['status'] == 'pending') echo 'selected'; ?>>Pending</option>
                        <option value="processing" <?php if ($order_details['info']['status'] == 'processing') echo 'selected'; ?>>Processing</option>
                        <option value="shipped" <?php if ($order_details['info']['status'] == 'shipped') echo 'selected'; ?>>Shipped</option>
                        <option value="delivered" <?php if ($order_details['info']['status'] == 'delivered') echo 'selected'; ?>>Delivered</option>
                    </select>
                    <button type="submit" name="update_status" class="btn">Update</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        function closeOrderModal() {
            window.location.href = 'orders.php';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var orderModal = document.getElementById('orderModal');
            if (event.target == orderModal) {
                closeOrderModal();
            }
        }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>