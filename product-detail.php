<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$product_id = $_GET['id'];
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $product_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: products.php");
    exit;
}

$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Get related products
$query = "SELECT * FROM products WHERE category_id = :category_id AND id != :id LIMIT 4";
$stmt = $db->prepare($query);
$stmt->bindParam(':category_id', $product['category_id']);
$stmt->bindParam(':id', $product_id);
$stmt->execute();
$related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 3rem;">
            <div>
                <img src="uploads/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $product['name']; ?>" style="width: 100%; border-radius: 8px;">
            </div>
            <div>
                <p style="color: #6c757d; margin-bottom: 0.5rem;"><?php echo $product['category_name']; ?></p>
                <h1><?php echo $product['name']; ?></h1>
                <p class="price" style="font-size: 1.5rem; margin: 1rem 0;">$<?php echo $product['price']; ?></p>
                
                <p style="margin-bottom: 1.5rem;"><?php echo $product['description']; ?></p>
                
                <div style="margin-bottom: 1.5rem;">
                    <p><strong>Availability:</strong> <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?></p>
                    <?php if ($product['stock'] > 0): ?>
                        <p><strong>Quantity:</strong> <?php echo $product['stock']; ?> available</p>
                    <?php endif; ?>
                </div>
                
                <?php if ($product['stock'] > 0): ?>
                    <form method="post" action="cart.php">
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="quantity">Quantity:</label>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" style="width: 80px; padding: 0.5rem;">
                        </div>
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button class="btn" disabled>Out of Stock</button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (count($related_products) > 0): ?>
            <section class="related-products">
                <h2>Related Products</h2>
                <div class="products-grid">
                    <?php foreach ($related_products as $related_product): ?>
                    <div class="product-card">
                        <img src="uploads/<?php echo $related_product['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $related_product['name']; ?>">
                        <h3><?php echo $related_product['name']; ?></h3>
                        <p class="price">$<?php echo $related_product['price']; ?></p>
                        <a href="product-detail.php?id=<?php echo $related_product['id']; ?>" class="btn">View Details</a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>