<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();

// Fetch featured products
$query = "SELECT * FROM products ORDER BY created_at DESC LIMIT 6";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <section class="hero">
            <h1>Welcome to Our Store</h1>
            <p>Discover amazing products at great prices</p>
            <a href="products.php" class="btn">Shop Now</a>
        </section>
        
        <section class="featured-products">
            <h2>Featured Products</h2>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="uploads/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $product['name']; ?>">
                    <h3><?php echo $product['name']; ?></h3>
                    <p class="price">$<?php echo $product['price']; ?></p>
                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn">View Details</a>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>