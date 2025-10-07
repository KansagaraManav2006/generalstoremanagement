<?php
require 'db.php';
header('Content-Type: application/json');

// Create tables if they don't exist
$conn->query("CREATE TABLE IF NOT EXISTS store_events (id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(255),date DATE,description TEXT,discount VARCHAR(50),category VARCHAR(100),venue VARCHAR(150)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(100),
    product_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Helper function for safe value extraction & trimming
function val($k, $d = '') {
    return isset($_POST[$k]) ? trim($_POST[$k]) : $d;
}

// Detect if this is a categories request
$table = isset($_GET['table']) ? $_GET['table'] : (isset($_POST['table']) ? $_POST['table'] : 'events');

// Handle CATEGORIES CRUD
if ($table === 'categories') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mode = val('mode');
        
        if ($mode === '') {
            echo json_encode(['success' => false, 'error' => 'No mode specified']);
            exit;
        }
        
        // CREATE Category
        if ($mode === 'add') {
            $name = val('name');
            $description = val('description');
            $icon = val('icon');
            
            if ($name === '') {
                echo json_encode(['success' => false, 'error' => 'Category name required']);
                exit;
            }
            
            try {
                $stmt = $conn->prepare("INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $description, $icon);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => "Category '$name' added successfully!"]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to add category']);
                }
                $stmt->close();
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Category name already exists']);
            }
        }
        
        // UPDATE Category
        if ($mode === 'update') {
            $id = intval(val('id'));
            $name = val('name');
            $description = val('description');
            $icon = val('icon');
            
            if ($id <= 0 || $name === '') {
                echo json_encode(['success' => false, 'error' => 'Invalid category data']);
                exit;
            }
            
            try {
                $stmt = $conn->prepare("UPDATE categories SET name=?, description=?, icon=? WHERE id=?");
                $stmt->bind_param("sssi", $name, $description, $icon, $id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => "Category updated successfully!"]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to update category']);
                }
                $stmt->close();
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Category name already exists']);
            }
        }
        
        // DELETE Category
        if ($mode === 'delete') {
            $id = intval(val('id'));
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
                exit;
            }
            
            try {
                // Check if category is being used by products
                $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category = (SELECT name FROM categories WHERE id = ?)");
                $checkStmt->bind_param("i", $id);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                $row = $result->fetch_assoc();
                
                if ($row['count'] > 0) {
                    echo json_encode(['success' => false, 'error' => 'Cannot delete category: it is being used by ' . $row['count'] . ' products']);
                    $checkStmt->close();
                    exit;
                }
                $checkStmt->close();
                
                $stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Category deleted successfully!']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to delete category']);
                }
                $stmt->close();
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Error deleting category: ' . $e->getMessage()]);
            }
        }
    } else {
        // READ Categories
        try {
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
            
            $sql = "SELECT c.*, COUNT(p.id) as product_count 
                    FROM categories c 
                    LEFT JOIN products p ON c.name = p.category";
            
            if (!empty($search)) {
                $sql .= " WHERE c.name LIKE ? OR c.description LIKE ?";
            }
            
            $sql .= " GROUP BY c.id ORDER BY c.name ASC LIMIT ?";
            
            $stmt = $conn->prepare($sql);
            
            if (!empty($search)) {
                $searchParam = "%$search%";
                $stmt->bind_param("ssi", $searchParam, $searchParam, $limit);
            } else {
                $stmt->bind_param("i", $limit);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            $categories = [];
            while ($row = $result->fetch_assoc()) {
                $categories[] = [
                    'id' => intval($row['id']),
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'icon' => $row['icon'],
                    'product_count' => intval($row['product_count']),
                    'created_at' => $row['created_at']
                ];
            }
            
            echo json_encode([
                'success' => true,
                'categories' => $categories,
                'total' => count($categories)
            ]);
            
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Failed to fetch categories: ' . $e->getMessage()]);
        }
    }
    
    $conn->close();
    exit;
}

// Handle different operations based on request method and mode
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // POST requests handle CRUD operations (Create, Update, Delete)
    $mode = val('mode');
    
    if ($mode === '') {
        echo json_encode(['success' => false, 'error' => 'No mode specified']);
        exit;
    }
    
    // CREATE - Add new event
    if ($mode === 'add') {
        $title = val('title');
        $date = val('date');
        
        if ($title === '') {
            echo json_encode(['success' => false, 'error' => 'Title required']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO store_events (title,date,description,discount,category,venue) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $title, $date, val('description'), val('discount'), val('category'), val('venue'));
        $ok = $stmt->execute();
        $id = $conn->insert_id;
        $stmt->close();
        
        echo json_encode([
            'success' => $ok,
            'event_id' => $id,
            'event' => [
                'id' => $id,
                'title' => $title,
                'date' => $date,
                'description' => val('description'),
                'discount' => val('discount'),
                'category' => val('category'),
                'venue' => val('venue')
            ]
        ]);
        exit;
    }
    
    // UPDATE - Edit existing event
    if ($mode === 'update') {
        $id = (int)val('id', 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid event ID']);
            exit;
        }
        
        $title = val('title');
        $date = val('date');
        $desc = val('description');
        $disc = val('discount');
        $cat = val('category');
        $venue = val('venue');
        
        $stmt = $conn->prepare("UPDATE store_events SET title=?,date=?,description=?,discount=?,category=?,venue=? WHERE id=?");
        $stmt->bind_param('ssssssi', $title, $date, $desc, $disc, $cat, $venue, $id);
        $ok = $stmt->execute();
        $stmt->close();
        
        echo json_encode([
            'success' => $ok,
            'event' => [
                'id' => $id,
                'title' => $title,
                'date' => $date,
                'description' => $desc,
                'discount' => $disc,
                'category' => $cat,
                'venue' => $venue
            ]
        ]);
        exit;
    }
    
    // DELETE - Remove event
    if ($mode === 'delete') {
        $id = (int)val('id', 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid event ID']);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM store_events WHERE id=?");
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => $ok]);
        exit;
    }
    
    // Invalid mode
    echo json_encode(['success' => false, 'error' => 'Unsupported mode: ' . $mode]);
    exit;
    
} else {
    // GET requests handle READ operations (Fetch all events)
    $res = $conn->query("SELECT id,title,date,description,discount,category,venue FROM store_events ORDER BY date DESC");
    $rows = [];
    
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    
    echo json_encode(['events' => $rows]);
    exit;
}
?>