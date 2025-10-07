<?php
require 'db.php';
header('Content-Type: application/json');

// Create customers table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS customers (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(255),phone VARCHAR(20),email VARCHAR(255),address TEXT,total_purchases DECIMAL(10,2) DEFAULT 0,member_since DATE DEFAULT CURRENT_DATE,loyalty_points INT DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Helper function for safe value extraction & trimming
function field($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

// Handle different operations based on request method and mode
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // POST requests handle CRUD operations (Create, Update, Delete)
    $mode = field('mode');
    
    if ($mode === '') {
        echo json_encode(['success' => false, 'error' => 'No mode specified']);
        exit;
    }
    
    // CREATE - Add new customer
    if ($mode === 'add') {
        $name = field('name');
        $phone = field('phone');
        $email = field('email');
        $address = field('address');
        $total = (int) field('total_purchases', 0);
        $memberSince = field('member_since', date('Y-m-d'));
        $points = (int) field('loyalty_points', 0);

        if ($name === '') {
            echo json_encode(['success' => false, 'error' => 'Name required']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO customers (name,phone,email,address,total_purchases,member_since,loyalty_points) VALUES (?,?,?,?,?,?,?)");
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => $conn->error]);
            exit;
        }
        
        $stmt->bind_param("ssssisi", $name, $phone, $email, $address, $total, $memberSince, $points);
        $ok = $stmt->execute();
        $id = $conn->insert_id;
        $stmt->close();
        
        if ($ok) {
            echo json_encode([
                'success' => true,
                'customer_id' => $id,
                'customer' => [
                    'id' => $id,
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $address,
                    'totalPurchases' => $total,
                    'memberSince' => $memberSince,
                    'loyaltyPoints' => $points
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to add customer']);
        }
        exit;
    }
    
    // UPDATE - Edit existing customer
    if ($mode === 'update') {
        $id = (int) field('id', 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid customer ID']);
            exit;
        }
        
        $name = field('name');
        $phone = field('phone');
        $email = field('email');
        $address = field('address');
        $total = (int) field('total_purchases', 0);
        $points = (int) field('loyalty_points', 0);

        $stmt = $conn->prepare("UPDATE customers SET name=?, phone=?, email=?, address=?, total_purchases=?, loyalty_points=? WHERE id=?");
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => $conn->error]);
            exit;
        }
        
        $stmt->bind_param("ssssiii", $name, $phone, $email, $address, $total, $points, $id);
        $ok = $stmt->execute();
        $stmt->close();
        
        if ($ok) {
            echo json_encode([
                'success' => true,
                'customer' => [
                    'id' => $id,
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $address,
                    'totalPurchases' => $total,
                    'loyaltyPoints' => $points
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update customer']);
        }
        exit;
    }
    
    // DELETE - Remove customer
    if ($mode === 'delete') {
        $id = (int) field('id', 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid customer ID']);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM customers WHERE id=?");
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => $conn->error]);
            exit;
        }
        
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => $ok]);
        exit;
    }
    
    // Invalid mode
    echo json_encode(['success' => false, 'error' => 'Unsupported mode: ' . $mode]);
    exit;
    
} else {
    // GET requests handle READ operations (Fetch all customers)
    $result = $conn->query("SELECT id,name,phone,email,address,total_purchases AS totalPurchases,member_since AS memberSince,loyalty_points AS loyaltyPoints FROM customers ORDER BY id ASC");
    $rows = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    
    echo json_encode(['customers' => $rows]);
    exit;
}
?>