<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();

// Get categories for filter
$category_query = "SELECT * FROM categories";
$category_stmt = $db->prepare($category_query);
$category_stmt->execute();
$categories = $category_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build product query with filters
$where = [];
$params = [];

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $where[] = "category_id = :category_id";
    $params[':category_id'] = $_GET['category'];
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where[] = "(name LIKE :search OR description LIKE :search)";
    $params[':search'] = '%' . $_GET['search'] . '%';
}

$where_clause = '';
if (!empty($where)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where);
}

$query = "SELECT * FROM products $where_clause ORDER BY created_at DESC";
$stmt = $db->prepare($query);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Our Products</h1>
        
        <div class="filters">
            <form method="get" action="products.php">
                <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
                    <div class="form-group" style="flex: 1;">
                        <input type="text" name="search" placeholder="Search products..." value="<?php echo $_GET['search'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php if (isset($_GET['category']) && $_GET['category'] == $category['id']) echo 'selected'; ?>>
                                    <?php echo $category['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Filter</button>
                    <a href="products.php" class="btn btn-secondary">Clear</a>
                </div>
            </form>
        </div>
        
        <div class="products-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="uploads/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $product['name']; ?>">
                    <h3><?php echo $product['name']; ?></h3>
                    <p class="price">$<?php echo $product['price']; ?></p>
                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn">View Details</a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No products found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>