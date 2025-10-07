<?php
session_start();
require 'db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['product_id']) || !isset($input['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$product_id = intval($input['product_id']);
$quantity = intval($input['quantity']);

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be greater than zero']);
    exit();
}

try {
    // Get product details and current stock
    $stmt = $conn->prepare("SELECT quantity, name, price FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    $product = $result->fetch_assoc();
    $current_stock = intval($product['quantity']);
    $price = floatval($product['price']);
    
    // Check if enough stock available
    if ($current_stock < $quantity) {
        echo json_encode([
            'success' => false, 
            'message' => "Insufficient stock. Only {$current_stock} items available"
        ]);
        exit();
    }
    
    $new_stock = $current_stock - $quantity;
    $total_cost = $price * $quantity;
    
    // Update stock
    $update_stmt = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
    $update_stmt->bind_param("ii", $new_stock, $product_id);
    
    if ($update_stmt->execute()) {
        // Log the purchase
        $log_stmt = $conn->prepare("INSERT INTO stock_logs (product_id, product_name, change_amount, new_quantity, change_type, timestamp) VALUES (?, ?, ?, ?, 'purchase', NOW())");
        $negative_quantity = -$quantity; // Store as negative for purchase
        $log_stmt->bind_param("isii", $product_id, $product['name'], $negative_quantity, $new_stock);
        $log_stmt->execute();
        
        // Record the sale (you can expand this to a full sales table)
        $sale_stmt = $conn->prepare("INSERT INTO sales (product_id, product_name, quantity, unit_price, total_amount, sale_date) VALUES (?, ?, ?, ?, ?, NOW())");
        $sale_stmt->bind_param("isidd", $product_id, $product['name'], $quantity, $price, $total_cost);
        $sale_stmt->execute();
        
        echo json_encode([
            'success' => true,
            'new_quantity' => $new_stock,
            'total_cost' => $total_cost,
            'quantity_bought' => $quantity,
            'message' => 'Purchase completed successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to process purchase']);
    }
    
} catch (Exception $e) {
    error_log("Purchase error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>