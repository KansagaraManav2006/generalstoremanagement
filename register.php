<?php
// register.php - Registration form with MySQL database storage + file backup + USER CRUD
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

// Create users table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Handle USER CRUD operations via AJAX/API
if (isset($_GET['api']) && $_GET['api'] === 'users') {
    session_start();
    
    // Check if user is authenticated and is admin
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'error' => 'Authentication required']);
        exit;
    }
    
    // Check if user has admin privileges
    $userRole = $_SESSION['role'] ?? 'user';
    if ($userRole !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Admin privileges required']);
        exit;
    }
    
    header('Content-Type: application/json');
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mode = $_POST['mode'] ?? '';
        
        // CREATE USER (Admin function)
        if ($mode === 'add') {
            $name = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'user';
            
            if (empty($name) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'error' => 'All fields required']);
                exit;
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'error' => 'Invalid email format']);
                exit;
            }
            
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            try {
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => "User '$name' created successfully!"]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to create user']);
                }
                $stmt->close();
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    echo json_encode(['success' => false, 'error' => 'Email already exists']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Error creating user']);
                }
            }
        }
        
        // UPDATE USER
        if ($mode === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            $role = $_POST['role'] ?? 'user';
            $status = $_POST['status'] ?? 'active';
            
            if ($id <= 0 || empty($name) || empty($email)) {
                echo json_encode(['success' => false, 'error' => 'Invalid user data']);
                exit;
            }
            
            try {
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, status=? WHERE id=?");
                $stmt->bind_param("ssssi", $name, $email, $role, $status, $id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => "User updated successfully!"]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to update user']);
                }
                $stmt->close();
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    echo json_encode(['success' => false, 'error' => 'Email already exists']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Error updating user']);
                }
            }
        }
        
        // DELETE USER
        if ($mode === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
                exit;
            }
            
            // Don't allow deleting self
            if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $id) {
                echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']);
                exit;
            }
            
            try {
                $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'User deleted successfully!']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to delete user']);
                }
                $stmt->close();
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Error deleting user: ' . $e->getMessage()]);
            }
        }
        
        // RESET PASSWORD
        if ($mode === 'reset_password') {
            $id = intval($_POST['id'] ?? 0);
            $new_password = $_POST['new_password'] ?? '';
            
            if ($id <= 0 || empty($new_password)) {
                echo json_encode(['success' => false, 'error' => 'Invalid data']);
                exit;
            }
            
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            
            try {
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $hashedPassword, $id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Password reset successfully!']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to reset password']);
                }
                $stmt->close();
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Error resetting password']);
            }
        }
    } else {
        // READ USERS
        try {
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
            
            $sql = "SELECT id, name, email, role, status, last_login, created_at FROM users";
            
            if (!empty($search)) {
                $sql .= " WHERE name LIKE ? OR email LIKE ?";
            }
            
            $sql .= " ORDER BY created_at DESC LIMIT ?";
            
            $stmt = $conn->prepare($sql);
            
            if (!empty($search)) {
                $searchParam = "%$search%";
                $stmt->bind_param("ssi", $searchParam, $searchParam, $limit);
            } else {
                $stmt->bind_param("i", $limit);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $users[] = [
                    'id' => intval($row['id']),
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'role' => $row['role'],
                    'status' => $row['status'],
                    'last_login' => $row['last_login'],
                    'created_at' => $row['created_at']
                ];
            }
            
            echo json_encode([
                'success' => true,
                'users' => $users,
                'total' => count($users)
            ]);
            
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Failed to fetch users: ' . $e->getMessage()]);
        }
    }
    
    $conn->close();
    exit;
}

// ===== EXISTING REGISTRATION CODE BELOW =====

// ===== New flat-file storage (JSON Lines) =====
// Each registration will also be appended as a single JSON line to users.txt
// This replaces the previous approach of appending to this PHP file after __halt_compiler().
define('USER_DATA_FILE', __DIR__ . DIRECTORY_SEPARATOR . 'users.txt');

// Sanitize input data
function sanitizeInput($data) {
    return htmlspecialchars(trim(stripslashes($data)), ENT_QUOTES, 'UTF-8');
}

// Validate email format
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate password strength
function validatePassword($password) {
    return strlen($password) >= 8;
}

// (Legacy) Loader for historical data appended after __halt_compiler().
// We keep it so duplicates are still prevented for earlier stored users.
function loadUsersFromThisFile() {
    $users = [];
    $file_content = @file_get_contents(__FILE__);
    if ($file_content === false) return $users;
    $halt_pos = strpos($file_content, '__halt_compiler();');
    if ($halt_pos === false) return $users;
    $data_section = substr($file_content, $halt_pos);
    $php_close_pos = strpos($data_section, '?>');
    if ($php_close_pos !== false) {
        $data_section = substr($data_section, $php_close_pos + 2);
    }
    $lines = preg_split('/\r?\n/', trim($data_section));
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $decoded = json_decode($line, true);
        if (is_array($decoded) && isset($decoded['email'])) $users[] = $decoded;
    }
    return $users;
}

// New: Load users from users.txt JSONL file.
function loadUsersFromDataFile() {
    $users = [];
    if (!file_exists(USER_DATA_FILE)) return $users;
    $fh = fopen(USER_DATA_FILE, 'r');
    if (!$fh) return $users;
    while (($line = fgets($fh)) !== false) {
        $line = trim($line);
        if ($line === '') continue;
        $decoded = json_decode($line, true);
        if (is_array($decoded) && isset($decoded['email'])) $users[] = $decoded;
    }
    fclose($fh);
    return $users;
}

// New: Save user to users.txt JSONL file.
function saveUserToDataFile(array $user) {
    $dir = dirname(USER_DATA_FILE);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $fh = fopen(USER_DATA_FILE, 'a');
    if (!$fh) return false;
    if (flock($fh, LOCK_EX)) {
        fwrite($fh, json_encode($user) . PHP_EOL);
        flock($fh, LOCK_UN);
        fclose($fh);
        return true;
    }
    fclose($fh);
    return false;
}

// Check if email already exists in MySQL
function userExistsInDB($conn, $email) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

// Check if email already exists in file
function userExists($users, $email) {
    $email = strtolower(trim($email));
    foreach ($users as $user) {
        if (isset($user['email']) && strtolower(trim($user['email'])) === $email) {
            return true;
        }
    }
    return false;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        header('Location: register.html?error=missing_fields');
        exit();
    } elseif (!validateEmail($email)) {
        header('Location: register.html?error=invalid_email');
        exit();
    } elseif (!validatePassword($password)) {
        header('Location: register.html?error=weak_password');
        exit();
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        header('Location: register.html?error=invalid_name');
        exit();
    } else {
        // Aggregate users from legacy embedded data & new flat file
        $legacyUsers = loadUsersFromThisFile();
        $fileUsers   = loadUsersFromDataFile();
        $combined    = array_merge($legacyUsers, $fileUsers);

        if (userExistsInDB($conn, $email) || userExists($combined, $email)) {
            header('Location: register.html?error=user_exists');
            exit();
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $new_user = [
                'name' => $name,
                'email' => strtolower($email),
                'password' => $hashed_password,
                'date' => date('Y-m-d H:i:s')
            ];

            // Save to MySQL database (if available)
            $mysql_saved = false;
            try {
                $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, strtolower($email), $hashed_password);
                if ($stmt->execute()) {
                    $mysql_saved = true;
                }
                $stmt->close();
            } catch (Exception $e) {
                // MySQL database not set up yet, will use file storage
                $mysql_saved = false;
            }

            // Save to flat text file (JSON line) as backup
            $file_saved = saveUserToDataFile($new_user);

            if ($mysql_saved || $file_saved) {
                header('Location: Index.html?registered=1');
                exit();
            } else {
                header('Location: register.html?error=save_failed');
                exit();
            }
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Form</title>
    <link rel="stylesheet" href="Index.css">
</head>
<body>
    <header>General Store Registration</header>

    <div class="form-container">
        <h2 class="form-title">Create Account</h2>
        <p class="form-subtitle">Join our General Store Management System</p>
        
        <!-- Messages will be handled by JavaScript in register.html -->
        <div id="successMessage" class="message-box success-message">
        </div>
        <div id="errorMessage" class="message-box error-message">
        </div>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="name">Full Name</label>
                <div class="input-box">
                    <span class="input-icon">👤</span>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-box">
                    <span class="input-icon">📧</span>
                    <input type="email" id="email" name="email" placeholder="Enter your email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-box">
                    <span class="input-icon">🔒</span>
                    <input type="password" id="password" name="password" placeholder="Password (min 8 chars)" required minlength="8">
                </div>
            </div>

            <button type="submit" class="form-button">
                <span>✨</span>
                Create Account
            </button>
        </form>

        <div class="form-link">
            Already have an account? <a href="Index.html">Login here</a>
        </div>
    </div>

    <script>
        // Handle error messages from URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');
        const success = urlParams.get('success');
        const errorDiv = document.getElementById('errorMessage');
        const successDiv = document.getElementById('successMessage');
        
        if (success === '1') {
            successDiv.textContent = 'Registration successful! You can now login.';
            successDiv.style.display = 'block';
            
            // Custom styling for success message
            successDiv.style.backgroundColor = '#e8f5e8';
            successDiv.style.color = '#2e7d2e';
            successDiv.style.borderColor = '#a3d9a3';
            successDiv.style.fontWeight = 'bold';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                successDiv.style.display = 'none';
                // Clean URL
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 5000);
        }
        
        if (error) {
            let errorMessage = '';
            switch(error) {
                case 'missing_fields':
                    errorMessage = 'All fields are required.';
                    break;
                case 'invalid_email':
                    errorMessage = 'Please enter a valid email address.';
                    break;
                case 'weak_password':
                    errorMessage = 'Password must be at least 8 characters long.';
                    break;
                case 'invalid_name':
                    errorMessage = 'Name must be between 2 and 100 characters.';
                    break;
                case 'user_exists':
                    errorMessage = 'An account with this email already exists.';
                    break;
                case 'save_failed':
                    errorMessage = 'Failed to save registration. Please try again.';
                    break;
                default:
                    errorMessage = 'Registration failed. Please try again.';
            }
            
            errorDiv.textContent = errorMessage;
            errorDiv.style.display = 'block';
            
            // Special styling for existing email error
            if (error === 'user_exists') {
                errorDiv.style.backgroundColor = '#fff3cd';
                errorDiv.style.color = '#856404';
                errorDiv.style.borderColor = '#ffeaa7';
            } else {
                // Reset to default error styling
                errorDiv.style.backgroundColor = '#f8d7da';
                errorDiv.style.color = '#721c24';
                errorDiv.style.borderColor = '#f5c6cb';
            }
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                errorDiv.style.display = 'none';
                // Clean URL
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 5000);
        }
    </script>
</body>
</html>
<?php __halt_compiler(); ?>
{"name":"Manav","email":"24dcs038@charusat.edu.in","password":"$2y$10$aiNZFyr6ePDAKlTKf81pTOX3Yz7DjPHUTRvu0pDyKzuENUAiQdfIi","date":"2025-09-21 11:56:33"}
