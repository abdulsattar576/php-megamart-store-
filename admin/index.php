<?php
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not admin (you would need to implement admin check)
// For simplicity, we'll just check if user is logged in
redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Get stats for dashboard
$queries = [
    'total_products' => "SELECT COUNT(*) as count FROM products",
    'total_orders' => "SELECT COUNT(*) as count FROM orders",
    'total_users' => "SELECT COUNT(*) as count FROM users",
    'revenue' => "SELECT SUM(total_amount) as total FROM orders WHERE status != 'pending'"
];

$stats = [];
foreach ($queries as $key => $query) {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats[$key] = $result['count'] ?? $result['total'] ?? 0;
}

// Get recent orders
$query = "SELECT o.*, u.username 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          ORDER BY o.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-container {
            display: flex;
            min-height: calc(100vh - 150px);
        }
        
        .admin-sidebar {
            width: 250px;
            background-color: #343a40;
            color: white;
            padding: 1rem 0;
        }
        
        .admin-sidebar a {
            display: block;
            color: #ddd;
            padding: 0.75rem 1.5rem;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .admin-sidebar a:hover {
            background-color: #495057;
            color: white;
        }
        
        .admin-content {
            flex: 1;
            padding: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            margin: 0;
            font-size: 2rem;
            color: #007bff;
        }
        
        .stat-card p {
            margin: 0.5rem 0 0 0;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h2 style="padding: 0 1.5rem; margin-bottom: 1rem;">Admin Panel</h2>
            <a href="index.php" style="background-color: #007bff; color: white;">Dashboard</a>
            <a href="products.php">Products</a>
            <a href="orders.php">Orders</a>
            <a href="../index.php">Back to Store</a>
        </div>
        
        <div class="admin-content">
            <h1>Admin Dashboard</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $stats['total_products']; ?></h3>
                    <p>Total Products</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php echo $stats['total_orders']; ?></h3>
                    <p>Total Orders</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Total Users</p>
                </div>
                
                <div class="stat-card">
                    <h3>$<?php echo number_format($stats['revenue'], 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            
            <h2>Recent Orders</h2>
            <?php if (count($recent_orders) > 0): ?>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background-color: #f8f9fa;">
                            <th style="padding: 0.75rem; text-align: left;">Order #</th>
                            <th style="padding: 0.75rem; text-align: left;">Customer</th>
                            <th style="padding: 0.75rem; text-align: left;">Date</th>
                            <th style="padding: 0.75rem; text-align: left;">Total</th>
                            <th style="padding: 0.75rem; text-align: left;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 0.75rem;"><?php echo $order['id']; ?></td>
                            <td style="padding: 0.75rem;"><?php echo $order['username']; ?></td>
                            <td style="padding: 0.75rem;"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                            <td style="padding: 0.75rem;">$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td style="padding: 0.75rem;">
                                <span style="padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; 
                                    background-color: <?php 
                                        if ($order['status'] == 'pending') echo '#fff3cd';
                                        elseif ($order['status'] == 'processing') echo '#cce5ff';
                                        elseif ($order['status'] == 'shipped') echo '#d4edda';
                                        else echo '#f8d7da';
                                    ?>; 
                                    color: <?php 
                                        if ($order['status'] == 'pending') echo '#856404';
                                        elseif ($order['status'] == 'processing') echo '#004085';
                                        elseif ($order['status'] == 'shipped') echo '#155724';
                                        else echo '#721c24';
                                    ?>;">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No orders found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>