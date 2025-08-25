<?php
// Get cart count if user is logged in
$cart_count = 0;
if (isLoggedIn()) {
    require_once 'database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    $user_id = getUserID();
    $query = "SELECT SUM(quantity) as count FROM cart WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $cart_count = $result['count'] ?? 0;
}
?>

<header>
    <div class="container">
        <div class="header-content">
            <a href="index.php" class="logo"><?php echo SITE_NAME; ?></a>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php">Products</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="cart.php">Cart <span class="cart-count"><?php echo $cart_count; ?></span></a></li>
                        <li><a href="profile.php">Profile</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</header>