<?php
require 'db.php';
header('Content-Type: application/json');

// Create sales table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255),
    product VARCHAR(255) NOT NULL,
    product_id INT,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    sale_date DATE NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'cash',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Session check for CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_start();
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'error' => 'Authentication required']);
        exit;
    }
}

// Handle SALES CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? '';
    
    // Helper function for safe value extraction
    function postParam($key, $default = '') {
        return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
    }
    
    // CREATE Sale
    if ($mode === 'add') {
        $customer_name = postParam('customer_name');
        $customer_email = postParam('customer_email');
        $product = postParam('product');
        $product_id = intval(postParam('product_id', 0));
        $quantity = intval(postParam('quantity', 0));
        $unit_price = floatval(postParam('unit_price', 0));
        $total = floatval(postParam('total', 0));
        $sale_date = postParam('sale_date', date('Y-m-d'));
        $payment_method = postParam('payment_method', 'cash');
        $notes = postParam('notes');
        
        if (empty($customer_name) || empty($product) || $quantity <= 0 || $unit_price <= 0) {
            echo json_encode(['success' => false, 'error' => 'Required fields missing or invalid']);
            exit;
        }
        
        // Calculate total if not provided
        if ($total <= 0) {
            $total = $quantity * $unit_price;
        }
        
        try {
            $stmt = $conn->prepare("INSERT INTO sales (customer_name, customer_email, product, product_id, quantity, unit_price, total, sale_date, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiiddsss", $customer_name, $customer_email, $product, $product_id, $quantity, $unit_price, $total, $sale_date, $payment_method, $notes);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Sale recorded successfully!', 'sale_id' => $conn->insert_id]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to record sale']);
            }
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error recording sale: ' . $e->getMessage()]);
        }
    }
    
    // UPDATE Sale
    if ($mode === 'update') {
        $id = intval(postParam('id', 0));
        $customer_name = postParam('customer_name');
        $customer_email = postParam('customer_email');
        $product = postParam('product');
        $quantity = intval(postParam('quantity', 0));
        $unit_price = floatval(postParam('unit_price', 0));
        $total = floatval(postParam('total', 0));
        $sale_date = postParam('sale_date');
        $payment_method = postParam('payment_method', 'cash');
        $notes = postParam('notes');
        
        if ($id <= 0 || empty($customer_name) || empty($product) || $quantity <= 0 || $unit_price <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid sale data']);
            exit;
        }
        
        // Calculate total if not provided
        if ($total <= 0) {
            $total = $quantity * $unit_price;
        }
        
        try {
            $stmt = $conn->prepare("UPDATE sales SET customer_name=?, customer_email=?, product=?, quantity=?, unit_price=?, total=?, sale_date=?, payment_method=?, notes=? WHERE id=?");
            $stmt->bind_param("sssiiddssi", $customer_name, $customer_email, $product, $quantity, $unit_price, $total, $sale_date, $payment_method, $notes, $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Sale updated successfully!']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to update sale']);
            }
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error updating sale: ' . $e->getMessage()]);
        }
    }
    
    // DELETE Sale
    if ($mode === 'delete') {
        $id = intval(postParam('id', 0));
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid sale ID']);
            exit;
        }
        
        try {
            $stmt = $conn->prepare("DELETE FROM sales WHERE id=?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Sale deleted successfully!']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to delete sale']);
            }
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error deleting sale: ' . $e->getMessage()]);
        }
    }
    
    $conn->close();
    exit;
}

// Helper function for safe value extraction (GET requests)
function getParam($key, $default = '') {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}

try {
    // Get filter parameters
    $startDate = getParam('start_date');
    $endDate = getParam('end_date');
    $customer = getParam('customer');
    $sortOrder = getParam('sort', 'date_desc');
    
    // Build the query
    $whereConditions = [];
    $params = [];
    $paramTypes = '';
    
    // Date filters
    if ($startDate) {
        $whereConditions[] = "sale_date >= ?";
        $params[] = $startDate;
        $paramTypes .= 's';
    }
    
    if ($endDate) {
        $whereConditions[] = "sale_date <= ?";
        $params[] = $endDate;
        $paramTypes .= 's';
    }
    
    // Customer filter
    if ($customer) {
        $whereConditions[] = "customer_name LIKE ?";
        $params[] = "%$customer%";
        $paramTypes .= 's';
    }
    
    // Build WHERE clause
    $whereClause = '';
    if (!empty($whereConditions)) {
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    }
    
    // Determine ORDER BY clause
    $orderByClause = match($sortOrder) {
        'date_asc' => 'ORDER BY sale_date ASC, id ASC',
        'date_desc' => 'ORDER BY sale_date DESC, id DESC',
        'amount_asc' => 'ORDER BY total ASC',
        'amount_desc' => 'ORDER BY total DESC',
        default => 'ORDER BY sale_date DESC, id DESC'
    };
    
    // Get transaction data
    $sql = "SELECT id, customer_name, product, quantity, total, sale_date, created_at 
            FROM sales $whereClause $orderByClause";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $transactions = [];
    $totalAmount = 0;
    $totalQuantity = 0;
    
    while ($row = $result->fetch_assoc()) {
        $transactions[] = [
            'id' => intval($row['id']),
            'customer_name' => $row['customer_name'],
            'product' => $row['product'],
            'quantity' => intval($row['quantity']),
            'total' => floatval($row['total']),
            'sale_date' => $row['sale_date'],
            'created_at' => $row['created_at']
        ];
        
        $totalAmount += floatval($row['total']);
        $totalQuantity += intval($row['quantity']);
    }
    
    // Get statistics
    $statsQuery = "SELECT 
        COUNT(*) as total_transactions,
        SUM(total) as total_revenue,
        SUM(quantity) as total_items_sold,
        AVG(total) as average_transaction
        FROM sales $whereClause";
    
    if (!empty($params)) {
        $statsStmt = $conn->prepare($statsQuery);
        $statsStmt->bind_param($paramTypes, ...$params);
        $statsStmt->execute();
        $statsResult = $statsStmt->get_result();
    } else {
        $statsResult = $conn->query($statsQuery);
    }
    
    $stats = $statsResult->fetch_assoc();
    
    // Close statements if they exist
    if (isset($stmt)) $stmt->close();
    if (isset($statsStmt)) $statsStmt->close();
    
    echo json_encode([
        'success' => true,
        'transactions' => $transactions,
        'statistics' => [
            'total_transactions' => intval($stats['total_transactions'] ?? 0),
            'total_revenue' => floatval($stats['total_revenue'] ?? 0),
            'total_items_sold' => intval($stats['total_items_sold'] ?? 0),
            'average_transaction' => floatval($stats['average_transaction'] ?? 0)
        ],
        'filters' => [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'customer' => $customer,
            'sort_order' => $sortOrder
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load transaction history: ' . $e->getMessage()
    ]);
}
?>