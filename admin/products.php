<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

// Check admin authentication
check_admin_login();

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'add':
            $name = trim($_POST['name']);
            $category_id = $_POST['category_id'];
            $description = trim($_POST['description']);
            $price = floatval($_POST['price']);
            $stock = intval($_POST['stock']);
            
            if (!empty($name) && $price > 0 && $stock >= 0) {
                // Handle image upload
                $image_url = '';
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $target_dir = "./uploads/products/";
                    $target_dir = "../uploads/products/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    
                    $second_target_dir = "../../uploads/products/";
                    if (!file_exists($second_target_dir)) {
                        mkdir($second_target_dir, 0777, true);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
                    $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
                    
                    if (in_array($file_extension, $allowed_types)) {
                        $image_url = $target_dir . uniqid() . '.' . $file_extension;
                        $second_image_url = $second_target_dir . uniqid() . '.' . $file_extension;
                        if (move_uploaded_file($_FILES["image"]["tmp_name"], $image_url) && copy($image_url, $second_image_url)) {
                            $_SESSION['success_msg'] = "Product added successfully with image!";
                        } else {
                            $_SESSION['error_msg'] = "Failed to upload image. Product added without image.";
                        }
                    } else {
                        $_SESSION['error_msg'] = "Invalid image type. Only JPG, JPEG, PNG & GIF allowed.";
                    }
                }
                
                $sql = "INSERT INTO products (name, category_id, description, price, stock, image_url) 
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sisdis", $name, $category_id, $description, $price, $stock, $image_url);
                $stmt->execute();
                
                if (!isset($_SESSION['error_msg'])) {
                    $_SESSION['success_msg'] = "Product added successfully!";
                }
            } else {
                $_SESSION['error_msg'] = "Please fill all required fields with valid values.";
            }
            break;
            
        case 'edit':
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $category_id = $_POST['category_id'];
            $description = trim($_POST['description']);
            $price = floatval($_POST['price']);
            $stock = intval($_POST['stock']);
            
            if (!empty($name) && $price > 0 && $stock >= 0) {
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $target_dir = "../uploads/products/";
                    $target_dir = "../uploads/products/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
                    $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
                    
                    if (in_array($file_extension, $allowed_types)) {
                        // Get old image to delete
                        $old_image_query = "SELECT image_url FROM products WHERE id = ?";
                        $stmt = $conn->prepare($old_image_query);
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $old_image = $stmt->get_result()->fetch_assoc();
                        
                        // Delete old image if exists
                        if (!empty($old_image['image_url']) && file_exists($old_image['image_url'])) {
                            unlink($old_image['image_url']);
                        }
                        
                        $image_url = $target_dir . uniqid() . '.' . $file_extension;
                        if (move_uploaded_file($_FILES["image"]["tmp_name"], $image_url)) {
                            $sql = "UPDATE products SET name=?, category_id=?, description=?, price=?, stock=?, image_url=? WHERE id=?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("sisdisi", $name, $category_id, $description, $price, $stock, $image_url, $id);
                            $_SESSION['success_msg'] = "Product updated successfully with new image!";
                        } else {
                            $_SESSION['error_msg'] = "Failed to upload new image. Product updated without changing image.";
                            $sql = "UPDATE products SET name=?, category_id=?, description=?, price=?, stock=? WHERE id=?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("sisdii", $name, $category_id, $description, $price, $stock, $id);
                        }
                    } else {
                        $_SESSION['error_msg'] = "Invalid image type. Only JPG, JPEG, PNG & GIF allowed.";
                        $sql = "UPDATE products SET name=?, category_id=?, description=?, price=?, stock=? WHERE id=?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("sisdii", $name, $category_id, $description, $price, $stock, $id);
                    }
                } else {
                    $sql = "UPDATE products SET name=?, category_id=?, description=?, price=?, stock=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sisdii", $name, $category_id, $description, $price, $stock, $id);
                }
                $stmt->execute();
                
                if (!isset($_SESSION['error_msg'])) {
                    $_SESSION['success_msg'] = "Product updated successfully!";
                }
            } else {
                $_SESSION['error_msg'] = "Please fill all required fields with valid values.";
            }
            break;
            
        case 'delete':
            $id = $_POST['id'];
            
            try {
                // Start transaction
                $conn->begin_transaction();
                
                // Check if product has any order items
                $check_query = "SELECT COUNT(*) as count FROM order_items WHERE product_id = ?";
                $stmt = $conn->prepare($check_query);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                
                if ($result['count'] > 0) {
                    throw new Exception("Cannot delete product as it has associated orders. Please archive the product instead.");
                }
                
                // Get image URL before deleting product
                $image_query = "SELECT image_url FROM products WHERE id = ?";
                $stmt = $conn->prepare($image_query);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $image = $stmt->get_result()->fetch_assoc();
                
                // Delete the product
                $sql = "DELETE FROM products WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                // Delete image file if exists
                if (!empty($image['image_url']) && file_exists($image['image_url'])) {
                    unlink($image['image_url']);
                }
                
                // Commit transaction
                $conn->commit();
                $_SESSION['success_msg'] = "Product deleted successfully!";
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $_SESSION['error_msg'] = $e->getMessage();
            }
            break;
    }
    
    // Redirect to prevent form resubmission
    header('Location: products.php');
    exit();
}

// Get all products with categories
$products = $conn->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
");

// Get categories for dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMart Admin - Products</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <!-- Include admin sidebar -->
        <?php include 'includes/admin_sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-gray-800">Manage Products</h1>
                    <button onclick="showAddForm()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center">
                        <i class="fas fa-plus mr-2"></i> Add New Product
                    </button>
                </div>

                <?php if (isset($_SESSION['success_msg'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                        <?php 
                        echo $_SESSION['success_msg'];
                        unset($_SESSION['success_msg']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_msg'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
                        <?php 
                        echo $_SESSION['error_msg'];
                        unset($_SESSION['error_msg']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <!-- Add/Edit Product Form -->
                <div id="productForm" class="hidden bg-white rounded-lg shadow-md p-6 mb-6">
                    <h2 id="formTitle" class="text-xl font-semibold mb-4">Add New Product</h2>
                    <form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="productId">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Product Name</label>
                                <input type="text" name="name" id="productName" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                                <select name="category_id" id="categoryId" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                                    <?php while($category = $categories->fetch_assoc()): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Price ($)</label>
                                <input type="number" name="price" id="productPrice" step="0.01" min="0" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Stock</label>
                                <input type="number" name="stock" id="productStock" min="0" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" id="productDescription" rows="4" required
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Product Image</label>
                            <input type="file" name="image" accept="image/*" id="productImage"
                                   class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 
                                          file:rounded-full file:border-0 file:text-sm file:font-semibold
                                          file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="mt-1 text-sm text-gray-500">Allowed formats: JPG, JPEG, PNG, GIF</p>
                        </div>
                        
                        <div class="flex space-x-3">
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                Save Product
                            </button>
                            <button type="button" onclick="hideForm()" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Products Table -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while($product = $products->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($product['image_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                 class="h-12 w-12 object-cover rounded">
                                        <?php else: ?>
                                            <div class="h-12 w-12 bg-gray-200 rounded flex items-center justify-center">
                                                <i class="fas fa-image text-gray-400"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        $<?php echo number_format($product['price'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs rounded-full 
                                                     <?php echo $product['stock'] <= 5 ? 'bg-red-100 text-red-800' : 
                                                           ($product['stock'] <= 10 ? 'bg-yellow-100 text-yellow-800' : 
                                                           'bg-green-100 text-green-800'); ?>">
                                            <?php echo $product['stock']; ?> in stock
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <button onclick='editProduct(<?php echo json_encode($product); ?>)'
                                                    class="inline-flex items-center px-3 py-1.5 text-blue-600 hover:text-blue-900 hover:bg-blue-50 rounded-md transition-colors duration-200">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </button>
                                            <button onclick='deleteProduct(<?php echo $product["id"]; ?>)'
                                                    class="inline-flex items-center px-3 py-1.5 text-red-600 hover:text-red-900 hover:bg-red-50 rounded-md transition-colors duration-200">
                                                <i class="fas fa-trash mr-1"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showAddForm() {
            document.getElementById('formTitle').textContent = 'Add New Product';
            document.getElementById('formAction').value = 'add';
            document.getElementById('productForm').classList.remove('hidden');
            document.getElementById('productId').value = '';
            document.getElementById('productName').value = '';
            document.getElementById('productDescription').value = '';
            document.getElementById('productPrice').value = '';
            document.getElementById('productStock').value = '';
            document.getElementById('productImage').value = '';
        }
        
        function hideForm() {
            document.getElementById('productForm').classList.add('hidden');
        }
        
        function editProduct(product) {
            document.getElementById('formTitle').textContent = 'Edit Product';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('productId').value = product.id;
            document.getElementById('productName').value = product.name;
            document.getElementById('categoryId').value = product.category_id;
            document.getElementById('productDescription').value = product.description;
            document.getElementById('productPrice').value = product.price;
            document.getElementById('productStock').value = product.stock;
            document.getElementById('productForm').classList.remove('hidden');
            
            // Scroll to form
            document.getElementById('productForm').scrollIntoView({ behavior: 'smooth' });
        }
        
        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'products.php';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
                form.remove();
            }
        }
    </script>
</body>
</html>
