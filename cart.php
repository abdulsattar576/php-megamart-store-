<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();
$user_id = getUserID();

// Add to cart functionality
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    // Check if product already in cart
    $query = "SELECT * FROM cart WHERE user_id = :user_id AND product_id = :product_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        // Update quantity
        $query = "UPDATE cart SET quantity = quantity + :quantity WHERE user_id = :user_id AND product_id = :product_id";
    } else {
        // Insert new item
        $query = "INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
    }
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->bindParam(':quantity', $quantity);
    $stmt->execute();
    
    header("Location: cart.php");
    exit;
}

// Update cart quantity
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantities'] as $cart_id => $quantity) {
        if ($quantity <= 0) {
            // Remove item if quantity is 0 or less
            $query = "DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':cart_id', $cart_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
        } else {
            // Update quantity
            $query = "UPDATE cart SET quantity = :quantity WHERE id = :cart_id AND user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->bindParam(':cart_id', $cart_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
        }
    }
    
    header("Location: cart.php");
    exit;
}

// Remove item from cart
if (isset($_GET['remove'])) {
    $cart_id = $_GET['remove'];
    $query = "DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    header("Location: cart.php");
    exit;
}

// Get cart items
$query = "SELECT c.*, p.name, p.price, p.image, p.stock 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Shopping Cart</h1>
        
        <?php if (count($cart_items) > 0): ?>
            <form method="post" action="cart.php">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 2rem;">
                    <thead>
                        <tr style="background-color: #f8f9fa;">
                            <th style="padding: 1rem; text-align: left;">Product</th>
                            <th style="padding: 1rem; text-align: left;">Price</th>
                            <th style="padding: 1rem; text-align: left;">Quantity</th>
                            <th style="padding: 1rem; text-align: left;">Total</th>
                            <th style="padding: 1rem; text-align: left;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 1rem;">
                                <div style="display: flex; align-items: center;">
                                    <img src="uploads/<?php echo $item['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $item['name']; ?>" style="width: 80px; height: 80px; object-fit: cover; margin-right: 1rem;">
                                    <div>
                                        <h3><?php echo $item['name']; ?></h3>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 1rem;">$<?php echo $item['price']; ?></td>
                            <td style="padding: 1rem;">
                                <input type="number" name="quantities[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" style="width: 60px; padding: 0.5rem;">
                            </td>
                            <td style="padding: 1rem;">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            <td style="padding: 1rem;">
                                <a href="cart.php?remove=<?php echo $item['id']; ?>" style="color: #dc3545; text-decoration: none;">Remove</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="padding: 1rem; text-align: right; font-weight: bold;">Total:</td>
                            <td style="padding: 1rem; font-weight: bold;">$<?php echo number_format($total, 2); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                
                <div style="display: flex; justify-content: space-between;">
                    <a href="products.php" class="btn btn-secondary">Continue Shopping</a>
                    <div>
                        <button type="submit" name="update_cart" class="btn">Update Cart</button>
                        <a href="checkout.php" class="btn">Proceed to Checkout</a>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div style="text-align: center; padding: 3rem;">
                <h2>Your cart is empty</h2>
                <p>Browse our products and add items to your cart.</p>
                <a href="products.php" class="btn">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>