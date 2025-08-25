<?php
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not logged in
redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Add new product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $category_id = $_POST['category_id'];
    $stock = $_POST['stock'];
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp',"avif"];
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_extensions)) {
            $image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
        } else {
            $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
    }
    
    if (empty($error)) {
        $query = "INSERT INTO products (name, description, price, image, category_id, stock) 
                  VALUES (:name, :description, :price, :image, :category_id, :stock)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':image', $image);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':stock', $stock);
        
        if ($stmt->execute()) {
            $message = "Product added successfully!";
        } else {
            $error = "Error adding product. Please try again.";
        }
    }
}

// Update product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $category_id = $_POST['category_id'];
    $stock = $_POST['stock'];
    
    // Handle image upload if a new image is provided
    $image = $_POST['current_image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_extensions)) {
            // Delete old image if it exists
            if (!empty($image) && file_exists('../uploads/' . $image)) {
                unlink('../uploads/' . $image);
            }
            
            $image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
        } else {
            $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
    }
    
    if (empty($error)) {
        $query = "UPDATE products SET name = :name, description = :description, price = :price, 
                  image = :image, category_id = :category_id, stock = :stock WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':image', $image);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':stock', $stock);
        
        if ($stmt->execute()) {
            $message = "Product updated successfully!";
        } else {
            $error = "Error updating product. Please try again.";
        }
    }
}

// Delete product
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Get product image to delete it from server
    $query = "SELECT image FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete product image if it exists
    if (!empty($product['image']) && file_exists('../uploads/' . $product['image'])) {
        unlink('../uploads/' . $product['image']);
    }
    
    // Delete product from database
    $query = "DELETE FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        $message = "Product deleted successfully!";
    } else {
        $error = "Error deleting product. Please try again.";
    }
}

// Get all products
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for dropdown
$query = "SELECT * FROM categories ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_product = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin - <?php echo SITE_NAME; ?></title>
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
            margin: 10% auto;
            padding: 2rem;
            border-radius: 8px;
            width: 80%;
            max-width: 600px;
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
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .btn-danger {
            background-color: #dc3545;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
        }
        
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .btn-warning:hover {
            background-color: #e0a800;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h2 style="padding: 0 1.5rem; margin-bottom: 1rem;">Admin Panel</h2>
            <a href="index.php">Dashboard</a>
            <a href="products.php" style="background-color: #007bff; color: white;">Products</a>
            <a href="orders.php">Orders</a>
            <a href="../index.php">Back to Store</a>
        </div>
        
        <div class="admin-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h1>Manage Products</h1>
                <button class="btn" onclick="openAddModal()">Add New Product</button>
            </div>
            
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
                            <th style="padding: 0.75rem; text-align: left;">ID</th>
                            <th style="padding: 0.75rem; text-align: left;">Image</th>
                            <th style="padding: 0.75rem; text-align: left;">Name</th>
                            <th style="padding: 0.75rem; text-align: left;">Category</th>
                            <th style="padding: 0.75rem; text-align: left;">Price</th>
                            <th style="padding: 0.75rem; text-align: left;">Stock</th>
                            <th style="padding: 0.75rem; text-align: left;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($products) > 0): ?>
                            <?php foreach ($products as $product): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 0.75rem;"><?php echo $product['id']; ?></td>
                                <td style="padding: 0.75rem;">
                                    <img src="../uploads/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" alt="<?php echo $product['name']; ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                </td>
                                <td style="padding: 0.75rem;"><?php echo $product['name']; ?></td>
                                <td style="padding: 0.75rem;"><?php echo $product['category_name'] ?? 'Uncategorized'; ?></td>
                                <td style="padding: 0.75rem;">$<?php echo $product['price']; ?></td>
                                <td style="padding: 0.75rem;"><?php echo $product['stock']; ?></td>
                                <td style="padding: 0.75rem;">
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="padding: 1rem; text-align: center;">No products found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Add Product Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2>Add New Product</h2>
            <form method="post" action="products.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="price">Price *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="stock">Stock *</label>
                    <input type="number" id="stock" name="stock" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="image">Product Image</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
                
                <button type="submit" name="add_product" class="btn">Add Product</button>
            </form>
        </div>
    </div>
    
    <!-- Edit Product Modal -->
    <?php if ($edit_product): ?>
    <div id="editModal" class="modal" style="display: block;">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Product</h2>
            <form method="post" action="products.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                <input type="hidden" name="current_image" value="<?php echo $edit_product['image']; ?>">
                
                <div class="form-group">
                    <label for="edit_name">Product Name *</label>
                    <input type="text" id="edit_name" name="name" value="<?php echo htmlspecialchars($edit_product['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" rows="4"><?php echo htmlspecialchars($edit_product['description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_price">Price *</label>
                    <input type="number" id="edit_price" name="price" step="0.01" min="0" value="<?php echo $edit_product['price']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_category_id">Category</label>
                    <select id="edit_category_id" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php if ($category['id'] == $edit_product['category_id']) echo 'selected'; ?>>
                                <?php echo $category['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_stock">Stock *</label>
                    <input type="number" id="edit_stock" name="stock" min="0" value="<?php echo $edit_product['stock']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_image">Product Image</label>
                    <?php if (!empty($edit_product['image'])): ?>
                        <div style="margin-bottom: 0.5rem;">
                            <img src="../uploads/<?php echo $edit_product['image']; ?>" alt="Current image" style="width: 100px; height: 100px; object-fit: cover;">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="edit_image" name="image" accept="image/*">
                </div>
                
                <button type="submit" name="update_product" class="btn">Update Product</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }
        
        function closeEditModal() {
            window.location.href = 'products.php';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var addModal = document.getElementById('addModal');
            var editModal = document.getElementById('editModal');
            
            if (event.target == addModal) {
                closeAddModal();
            }
            
            if (event.target == editModal) {
                closeEditModal();
            }
        }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>