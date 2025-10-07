<?php
header('Content-Type: application/json');
require 'db.php';

// Session check
session_start();
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to access this feature']);
    exit;
}

// Create products table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    weight VARCHAR(50) DEFAULT NULL,
    supplier VARCHAR(255) DEFAULT '',
    description TEXT,
    expiry_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Add weight column if it doesn't exist (for existing databases)
$conn->query("ALTER TABLE products ADD COLUMN IF NOT EXISTS weight VARCHAR(50) DEFAULT NULL AFTER quantity");

// Helper function for safe value extraction
function getParam($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

// Function to auto-manage categories
function ensureCategoryExists($conn, $categoryName) {
    if (empty($categoryName)) {
        return false;
    }
    
    // Check if category exists
    $checkStmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
    $checkStmt->bind_param("s", $categoryName);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        // Category doesn't exist, create it
        $insertStmt = $conn->prepare("INSERT INTO categories (name, description, created_at) VALUES (?, ?, NOW())");
        $description = "Auto-created category for " . $categoryName;
        $insertStmt->bind_param("ss", $categoryName, $description);
        
        if ($insertStmt->execute()) {
            $checkStmt->close();
            $insertStmt->close();
            return true;
        }
        $insertStmt->close();
    }
    
    $checkStmt->close();
    return true;
}

// Function to update category statistics
function updateCategoryStats($conn, $categoryName) {
    if (empty($categoryName)) {
        return;
    }
    
    $updateStmt = $conn->prepare("
        UPDATE categories SET 
            products_count = (SELECT COUNT(*) FROM products WHERE category = ?),
            min_price = (SELECT MIN(price) FROM products WHERE category = ?),
            average_price = (SELECT AVG(price) FROM products WHERE category = ?)
        WHERE name = ?
    ");
    $updateStmt->bind_param("ssss", $categoryName, $categoryName, $categoryName, $categoryName);
    $updateStmt->execute();
    $updateStmt->close();
}

// Handle different operations based on request method and mode
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = getParam('mode');
    
    if ($mode === '') {
        echo json_encode(['success' => false, 'message' => 'Mode parameter is required']);
        exit;
    }
    
    // CREATE - Add new product
    if ($mode === 'add') {
        try {
            $name = getParam('name');
            $category = getParam('category');
            $price = floatval(getParam('price', 0));
            $quantity = intval(getParam('quantity', 0));
            $weight = getParam('weight');
            $supplier = getParam('supplier');
            $description = getParam('description');
            $expiry_date = getParam('expiry_date') ?: null;

            // Validate required fields
            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'Product name is required']);
                exit;
            }

            if (empty($category)) {
                echo json_encode(['success' => false, 'message' => 'Category is required']);
                exit;
            }

            if ($price <= 0) {
                echo json_encode(['success' => false, 'message' => 'Price must be greater than 0']);
                exit;
            }

            // Ensure category exists in categories table
            if (!ensureCategoryExists($conn, $category)) {
                echo json_encode(['success' => false, 'message' => 'Failed to create category']);
                exit;
            }

            // Check for duplicate product names
            $checkStmt = $conn->prepare("SELECT id FROM products WHERE name = ?");
            $checkStmt->bind_param("s", $name);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Product with this name already exists']);
                $checkStmt->close();
                exit;
            }
            $checkStmt->close();

            // Insert new product
            $stmt = $conn->prepare("INSERT INTO products (name, category, price, quantity, weight, supplier, description, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdissss", $name, $category, $price, $quantity, $weight, $supplier, $description, $expiry_date);
            
            if ($stmt->execute()) {
                $product_id = $conn->insert_id;
                
                // Log stock transaction for new product
                if ($quantity > 0) {
                    $log_stock = $conn->prepare("INSERT INTO stock_transactions (product_id, product_name, action, quantity_change, old_stock, new_stock, transaction_date, notes) VALUES (?, ?, 'RESTOCK', ?, 0, ?, NOW(), ?)");
                    $transaction_note = "Initial stock added for new product";
                    $log_stock->bind_param("issis", $product_id, $name, $quantity, $quantity, $transaction_note);
                    $log_stock->execute();
                    $log_stock->close();
                }
                
                // Update category statistics
                updateCategoryStats($conn, $category);
                echo json_encode(['success' => true, 'message' => "Product '$name' added successfully!", 'product_id' => $product_id]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add product']);
            }
            $stmt->close();

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error adding product: ' . $e->getMessage()]);
        }
    }
    
    // UPDATE - Edit existing product
    if ($mode === 'update') {
        try {
            $id = intval(getParam('id'));
            $name = getParam('name');
            $category = getParam('category');
            $price = floatval(getParam('price', 0));
            $quantity = intval(getParam('quantity', 0));
            $weight = getParam('weight');
            $supplier = getParam('supplier');
            $description = getParam('description');
            $expiry_date = getParam('expiry_date') ?: null;

            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
                exit;
            }

            // Validate required fields
            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'Product name is required']);
                exit;
            }

            if (empty($category)) {
                echo json_encode(['success' => false, 'message' => 'Category is required']);
                exit;
            }

            if ($price <= 0) {
                echo json_encode(['success' => false, 'message' => 'Price must be greater than 0']);
                exit;
            }

            // Check if product exists and get old data
            $checkStmt = $conn->prepare("SELECT name, category, quantity FROM products WHERE id = ?");
            $checkStmt->bind_param("i", $id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            if ($result->num_rows === 0) {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                $checkStmt->close();
                exit;
            }
            $oldProduct = $result->fetch_assoc();
            $oldCategory = $oldProduct['category'];
            $oldQuantity = intval($oldProduct['quantity']);
            $checkStmt->close();

            // Ensure new category exists in categories table
            if (!ensureCategoryExists($conn, $category)) {
                echo json_encode(['success' => false, 'message' => 'Failed to create category']);
                exit;
            }

            // Check for duplicate names (excluding current product)
            $dupStmt = $conn->prepare("SELECT id FROM products WHERE name = ? AND id != ?");
            $dupStmt->bind_param("si", $name, $id);
            $dupStmt->execute();
            if ($dupStmt->get_result()->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Another product with this name already exists']);
                $dupStmt->close();
                exit;
            }
            $dupStmt->close();

            // Update product
            $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, quantity=?, weight=?, supplier=?, description=?, expiry_date=? WHERE id=?");
            $stmt->bind_param("ssdissssi", $name, $category, $price, $quantity, $weight, $supplier, $description, $expiry_date, $id);
            
            if ($stmt->execute()) {
                // Log stock change if quantity was modified
                if ($oldQuantity !== $quantity) {
                    $quantity_change = abs($quantity - $oldQuantity);
                    $action = ($quantity > $oldQuantity) ? 'RESTOCK' : 'ADJUSTMENT';
                    $transaction_note = ($quantity > $oldQuantity) ? 
                        "Stock increased during product update" : 
                        "Stock adjusted during product update";
                    
                    $log_stock = $conn->prepare("INSERT INTO stock_transactions (product_id, product_name, action, quantity_change, old_stock, new_stock, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
                    $log_stock->bind_param("issiiss", $id, $name, $action, $quantity_change, $oldQuantity, $quantity, $transaction_note);
                    $log_stock->execute();
                    $log_stock->close();
                }
                
                // Update statistics for both old and new categories
                if ($oldCategory !== $category) {
                    updateCategoryStats($conn, $oldCategory); // Update old category
                }
                updateCategoryStats($conn, $category); // Update new category
                
                echo json_encode(['success' => true, 'message' => "Product '$name' updated successfully!"]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update product']);
            }
            $stmt->close();

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error updating product: ' . $e->getMessage()]);
        }
    }
    
    // DELETE - Remove product
    if ($mode === 'delete') {
        try {
            $id = intval(getParam('id'));

            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
                exit;
            }

            // Check if product exists and get name and category
            $checkStmt = $conn->prepare("SELECT name, category FROM products WHERE id = ?");
            $checkStmt->bind_param("i", $id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            if ($result->num_rows === 0) {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                $checkStmt->close();
                exit;
            }
            $productData = $result->fetch_assoc();
            $productName = $productData['name'];
            $productCategory = $productData['category'];
            $checkStmt->close();

            // Delete product
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                // Update category statistics
                updateCategoryStats($conn, $productCategory);
                echo json_encode(['success' => true, 'message' => "Product '$productName' deleted successfully!"]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete product']);
            }
            $stmt->close();

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error deleting product: ' . $e->getMessage()]);
        }
    }
    
    // Invalid mode
    echo json_encode(['success' => false, 'error' => 'Unsupported mode: ' . $mode]);
    exit;
    
} else {
    // GET request - READ operation (list all products)
    try {
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
        $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

        // Build query with filters
        $whereConditions = [];
        $params = [];
        $types = '';

        if (!empty($search)) {
            $whereConditions[] = "(name LIKE ? OR description LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'ss';
        }

        if (!empty($category)) {
            $whereConditions[] = "category = ?";
            $params[] = $category;
            $types .= 's';
        }

        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        $sql = "SELECT id, name, category, price, quantity, weight, supplier, description, expiry_date, created_at FROM products $whereClause ORDER BY name ASC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';

        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'category' => $row['category'],
                'price' => floatval($row['price']),
                'quantity' => intval($row['quantity']),
                'weight' => $row['weight'],
                'supplier' => $row['supplier'],
                'description' => $row['description'],
                'expiry_date' => $row['expiry_date'],
                'created_at' => $row['created_at']
            ];
        }

        // Get total count for pagination
        $countSql = "SELECT COUNT(*) as total FROM products $whereClause";
        $countStmt = $conn->prepare($countSql);
        if (!empty($whereConditions)) {
            $countTypes = substr($types, 0, -2); // Remove limit/offset types
            $countParams = array_slice($params, 0, -2); // Remove limit/offset params
            if (!empty($countParams)) {
                $countStmt->bind_param($countTypes, ...$countParams);
            }
        }
        $countStmt->execute();
        $totalCount = $countStmt->get_result()->fetch_assoc()['total'];

        echo json_encode([
            'success' => true,
            'products' => $products,
            'total' => intval($totalCount),
            'limit' => $limit,
            'offset' => $offset
        ]);

        $stmt->close();
        $countStmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to fetch products: ' . $e->getMessage()]);
    }
}

// STOCK MANAGEMENT - Update stock levels
if ($_SERVER['REQUEST_METHOD'] === 'POST' && getParam('mode') === 'update_stock') {
    try {
        $product_id = intval(getParam('product_id'));
        $quantity_change = intval(getParam('quantity_change'));
        $operation = getParam('operation'); // 'restock' or 'adjustment'
        $notes = getParam('notes', '');
        
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
            exit;
        }
        
        if ($quantity_change == 0) {
            echo json_encode(['success' => false, 'message' => 'Quantity change must be non-zero']);
            exit;
        }
        
        if (!in_array($operation, ['restock', 'adjustment'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid operation type']);
            exit;
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        // Get current product info
        $stmt = $conn->prepare("SELECT name, quantity FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Product not found');
        }
        
        $product = $result->fetch_assoc();
        $product_name = $product['name'];
        $old_stock = intval($product['quantity']);
        $new_stock = $old_stock + $quantity_change;
        
        if ($new_stock < 0) {
            throw new Exception('Cannot reduce stock below zero');
        }
        
        // Update stock
        $update_stmt = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $new_stock, $product_id);
        $update_stmt->execute();
        
        // Log transaction
        $action = strtoupper($operation);
        $log_stmt = $conn->prepare("INSERT INTO stock_transactions (product_id, product_name, action, quantity_change, old_stock, new_stock, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
        $abs_change = abs($quantity_change);
        $log_stmt->bind_param("issiiis", $product_id, $product_name, $action, $abs_change, $old_stock, $new_stock, $notes);
        $log_stmt->execute();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Stock updated successfully',
            'product_name' => $product_name,
            'old_stock' => $old_stock,
            'new_stock' => $new_stock,
            'change' => $quantity_change
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

$conn->close();
?>
