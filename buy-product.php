<?php
session_start();
require 'db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Get categories from database
    $categoriesResult = $conn->query("SELECT DISTINCT name FROM categories WHERE name IS NOT NULL AND name != '' ORDER BY name ASC");
    $categories = [];
    if ($categoriesResult) {
        while ($row = $categoriesResult->fetch_assoc()) {
            $categories[] = ['name' => trim($row['name'])];
        }
    }

    // Get products from database
    $result = $conn->query("SELECT id, name, price, quantity, category, supplier, created_at FROM products ORDER BY name ASC");
    $products = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => intval($row['id']),
                'name' => trim($row['name']),
                'price' => floatval($row['price']),
                'quantity' => intval($row['quantity']),
                'category' => trim($row['category']) ?: 'General',
                'supplier' => trim($row['supplier']) ?: 'N/A',
                'created_at' => $row['created_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'categories' => $categories
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>