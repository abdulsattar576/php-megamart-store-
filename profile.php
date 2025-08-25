<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();
$user_id = getUserID();

// Get user details
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Update profile
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    
    if (!empty($full_name) && !empty($email)) {
        // Check if email is already taken by another user
        $query = "SELECT id FROM users WHERE email = :email AND id != :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Email already taken by another account.";
        } else {
            // Update user
            $query = "UPDATE users SET full_name = :full_name, email = :email, address = :address WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                $success = "Profile updated successfully.";
                // Refresh user data
                $query = "SELECT * FROM users WHERE id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = "Error updating profile. Please try again.";
            }
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Get user orders
$query = "SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>My Profile</h1>
        
        <?php if (isset($_GET['order_success'])): ?>
            <div style="color: green; padding: 1rem; margin-bottom: 1rem; background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px;">
                Your order has been placed successfully! Thank you for your purchase.
            </div>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h2>Account Information</h2>
                
                <?php if (!empty($error)): ?>
                    <div style="color: red; margin-bottom: 1rem;"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div style="color: green; margin-bottom: 1rem;"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="post" action="profile.php">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        <p style="font-size: 0.9rem; color: #6c757d; margin-top: 0.25rem;">Username cannot be changed</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="4"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn">Update Profile</button>
                </form>
            </div>
            
            <div>
                <h2>Order History</h2>
                
                <?php if (count($orders) > 0): ?>
                    <div style="border: 1px solid #ddd; border-radius: 4px; overflow: hidden;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background-color: #f8f9fa;">
                                    <th style="padding: 0.75rem; text-align: left;">Order #</th>
                                    <th style="padding: 0.75rem; text-align: left;">Date</th>
                                    <th style="padding: 0.75rem; text-align: left;">Total</th>
                                    <th style="padding: 0.75rem; text-align: left;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 0.75rem;"><?php echo $order['id']; ?></td>
                                    <td style="padding: 0.75rem;"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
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
                    </div>
                <?php else: ?>
                    <p>You haven't placed any orders yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>