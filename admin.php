<?php
// admin.php - Admin Dashboard API endpoints
session_start();
require 'db.php';

// Check if user is authenticated
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

// Check if user is admin
try {
    $stmt = $conn->prepare("SELECT role FROM users WHERE email = ?");
    $stmt->bind_param("s", $_SESSION['user']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    $user = $result->fetch_assoc();
    if ($user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Admin privileges required']);
        exit;
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Authentication check failed']);
    exit;
}

header('Content-Type: application/json');

// Get the requested action
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'system-info':
        getSystemInfo();
        break;
    
    case 'dashboard_stats':
        getDashboardStats();
        break;
    
    case 'users':
        getUsers();
        break;
    
    case 'create_user':
        createUser();
        break;
    
    case 'delete_user':
        deleteUser();
        break;
    
    case 'user-activity':
        getUserActivity();
        break;
    
    case 'database-status':
        getDatabaseStatus();
        break;
    
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
        break;
}

function getSystemInfo() {
    global $conn;
    
    try {
        $info = [];
        
        // Get table counts
        $tables = ['products', 'categories', 'customers', 'sales', 'store_events', 'users'];
        
        foreach ($tables as $table) {
            $result = $conn->query("SELECT COUNT(*) as count FROM $table");
            if ($result) {
                $row = $result->fetch_assoc();
                $info[$table . '_count'] = intval($row['count']);
            } else {
                $info[$table . '_count'] = 0;
            }
        }
        
        // Get database size
        $dbName = 'general_store';
        $result = $conn->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS db_size 
                               FROM information_schema.tables 
                               WHERE table_schema = '$dbName'");
        
        if ($result && $row = $result->fetch_assoc()) {
            $info['database_size_mb'] = floatval($row['db_size']);
        } else {
            $info['database_size_mb'] = 0;
        }
        
        // Get server info
        $info['mysql_version'] = $conn->server_info;
        $info['php_version'] = PHP_VERSION;
        
        echo json_encode(['success' => true, 'data' => $info]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to get system info: ' . $e->getMessage()]);
    }
}

function getDashboardStats() {
    global $conn;
    
    try {
        // User statistics
        $result = $conn->query("SELECT 
            COUNT(*) as total_users,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
            COUNT(CASE WHEN role = 'admin' THEN 1 END) as admin_users,
            COUNT(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as recent_logins
        FROM users");
        
        if ($result && $row = $result->fetch_assoc()) {
            $stats = [
                'total_users' => intval($row['total_users']),
                'active_users' => intval($row['active_users']),
                'admin_users' => intval($row['admin_users']),
                'recent_logins' => intval($row['recent_logins'])
            ];
        } else {
            $stats = [
                'total_users' => 0,
                'active_users' => 0,
                'admin_users' => 0,
                'recent_logins' => 0
            ];
        }
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to get dashboard stats: ' . $e->getMessage()]);
    }
}

function getUserActivity() {
    global $conn;
    
    try {
        // Get recent user registrations
        $result = $conn->query("SELECT DATE(created_at) as date, COUNT(*) as registrations 
                               FROM users 
                               WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                               GROUP BY DATE(created_at) 
                               ORDER BY date DESC 
                               LIMIT 30");
        
        $activity = [];
        while ($result && $row = $result->fetch_assoc()) {
            $activity[] = [
                'date' => $row['date'],
                'registrations' => intval($row['registrations'])
            ];
        }
        
        // Get login activity
        $result = $conn->query("SELECT DATE(last_login) as date, COUNT(*) as logins 
                               FROM users 
                               WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                               GROUP BY DATE(last_login) 
                               ORDER BY date DESC 
                               LIMIT 30");
        
        $logins = [];
        while ($result && $row = $result->fetch_assoc()) {
            $logins[] = [
                'date' => $row['date'],
                'logins' => intval($row['logins'])
            ];
        }
        
        echo json_encode([
            'success' => true, 
            'data' => [
                'registrations' => $activity,
                'logins' => $logins
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to get user activity: ' . $e->getMessage()]);
    }
}

function getDatabaseStatus() {
    global $conn;
    
    try {
        $status = [];
        
        // Check database connection
        $status['connection'] = $conn->ping() ? 'Connected' : 'Disconnected';
        
        // Get database variables
        $result = $conn->query("SHOW STATUS LIKE 'Uptime'");
        if ($result && $row = $result->fetch_assoc()) {
            $uptime = intval($row['Value']);
            $status['uptime_hours'] = round($uptime / 3600, 2);
        }
        
        $result = $conn->query("SHOW STATUS LIKE 'Questions'");
        if ($result && $row = $result->fetch_assoc()) {
            $status['total_queries'] = intval($row['Value']);
        }
        
        $result = $conn->query("SHOW STATUS LIKE 'Threads_connected'");
        if ($result && $row = $result->fetch_assoc()) {
            $status['active_connections'] = intval($row['Value']);
        }
        
        echo json_encode(['success' => true, 'data' => $status]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to get database status: ' . $e->getMessage()]);
    }
}

// Get all users
function getUsers() {
    global $conn;
    
    try {
        $result = $conn->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC");
        $users = [];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = [
                    'id' => intval($row['id']),
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'role' => $row['role'],
                    'status' => $row['status'] ?? 'active',
                    'created_at' => $row['created_at']
                ];
            }
        }
        
        echo json_encode(['success' => true, 'users' => $users]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to get users: ' . $e->getMessage()]);
    }
}

// Create new user
function createUser() {
    global $conn;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Invalid request method']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $name = trim($input['name'] ?? '');
    $email = trim(strtolower($input['email'] ?? ''));
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? 'staff';
    $status = $input['status'] ?? 'active';
    
    // Ensure role is valid
    if (!in_array($role, ['staff', 'admin'])) {
        $role = 'staff';
    }
    
    if (!$name || !$email || !$password) {
        echo json_encode(['success' => false, 'error' => 'Name, email and password are required']);
        return;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
        return;
    }
    
    try {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'error' => 'Email already exists']);
            $stmt->close();
            return;
        }
        $stmt->close();
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $hashedPassword, $role, $status);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'User created successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to create user']);
        }
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to create user: ' . $e->getMessage()]);
    }
}

// Delete user
function deleteUser() {
    global $conn;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Invalid request method']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = intval($input['id'] ?? 0);
    
    if (!$userId) {
        echo json_encode(['success' => false, 'error' => 'User ID is required']);
        return;
    }
    
    // Don't allow deleting the current admin user
    if ($userId == ($_SESSION['user_id'] ?? 0)) {
        echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'User not found or could not be deleted']);
        }
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to delete user: ' . $e->getMessage()]);
    }
}
?>