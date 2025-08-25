<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();
$user_id = getUserID();

// Get cart items
$query = "SELECT c.*, p.name, p.price, p.stock 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if cart is empty
if (count($cart_items) == 0) {
    header("Location: cart.php");
    exit;
}

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Process checkout
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate stock
    $out_of_stock = false;
    foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock']) {
            $out_of_stock = true;
            $error = "Sorry, '{$item['name']}' doesn't have enough stock. Only {$item['stock']} available.";
            break;
        }
    }
    
    if (!$out_of_stock) {
        try {
            $db->beginTransaction();
            
            // Create order
            $query = "INSERT INTO orders (user_id, total_amount) VALUES (:user_id, :total_amount)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':total_amount', $total);
            $stmt->execute();
            $order_id = $db->lastInsertId();
            
            // Add order items and update stock
            foreach ($cart_items as $item) {
                $query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                          VALUES (:order_id, :product_id, :quantity, :price)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':order_id', $order_id);
                $stmt->bindParam(':product_id', $item['product_id']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':price', $item['price']);
                $stmt->execute();
                
                // Update product stock
                $query = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':product_id', $item['product_id']);
                $stmt->execute();
            }
            
            // Clear cart
            $query = "DELETE FROM cart WHERE user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $db->commit();
            
            header("Location: profile.php?order_success=1");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = "An error occurred during checkout. Please try again.";
        }
    }
}

// Get user details
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Checkout</h1>
        
        <?php if (!empty($error)): ?>
            <div style="color: red; padding: 1rem; margin-bottom: 1rem; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h2>Order Summary</h2>
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem;">
                    <thead>
                        <tr style="background-color: #f8f9fa;">
                            <th style="padding: 0.75rem; text-align: left;">Product</th>
                            <th style="padding: 0.75rem; text-align: left;">Quantity</th>
                            <th style="padding: 0.75rem; text-align: left;">Price</th>
                            <th style="padding: 0.75rem; text-align: left;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 0.75rem;"><?php echo $item['name']; ?></td>
                            <td style="padding: 0.75rem;"><?php echo $item['quantity']; ?></td>
                            <td style="padding: 0.75rem;">$<?php echo $item['price']; ?></td>
                            <td style="padding: 0.75rem;">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="padding: 0.75rem; text-align: right; font-weight: bold;">Total:</td>
                            <td style="padding: 0.75rem; font-weight: bold;">$<?php echo number_format($total, 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div>
                <h2>Shipping Information</h2>
                <form method="post" action="checkout.php">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Shipping Address *</label>
                        <textarea id="address" name="address" rows="4" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <h3>Payment Method</h3>
                    <div style="border: 1px solid #ddd; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem;">
                        <p>For demonstration purposes, no real payment processing is implemented.</p>
                        <p>In a real application, you would integrate with a payment gateway like Stripe or PayPal.</p>
                    </div>
                    
                    <button type="submit" class="btn" style="width: 100%; padding: 1rem; font-size: 1.1rem;">Complete Order</button>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>