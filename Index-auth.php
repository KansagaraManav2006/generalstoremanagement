<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

session_start();
require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$email = isset($input['email']) ? trim(strtolower($input['email'])) : '';
$password = isset($input['password']) ? $input['password'] : '';

if (!$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Email and password required.']);
    exit;
}

// Try MySQL authentication first
try {
    $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user['email'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['login_time'] = time();
            
            $customSessionId = 'sess_' . bin2hex(random_bytes(16));
            setcookie('session', $customSessionId, [
                'expires' => time() + 3600,
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
            
            $_SESSION['custom_session_id'] = $customSessionId;
            
            echo json_encode([
                'success' => true, 
                'user' => $user['name'], 
                'session_id' => $customSessionId
            ]);
            $stmt->close();
            $conn->close();
            exit;
        }
    }
    $stmt->close();
} catch (Exception $e) {
    // MySQL failed, continue to file authentication
}

// Fallback to file-based authentication
$registerFile = __DIR__ . '/register.php';
if (!file_exists($registerFile)) {
    echo json_encode(['success' => false, 'message' => 'System error. Please try again.']);
    exit;
}

$data = file_get_contents($registerFile);
$haltPos = strpos($data, '__halt_compiler();');
if ($haltPos === false) {
    echo json_encode(['success' => false, 'message' => 'User data not found.']);
    exit;
}

$userData = substr($data, $haltPos + strlen('__halt_compiler();'));
$lines = array_filter(array_map('trim', explode("\n", $userData)));

$found = false;
$userName = '';

foreach ($lines as $line) {
    if (empty($line) || $line === '?>') continue;
    
    $user = json_decode($line, true);
    if ($user && isset($user['email'])) {
        $userEmail = trim(strtolower($user['email']));
        
        if ($userEmail === $email) {
            if (isset($user['password']) && password_verify($password, $user['password'])) {
                $found = true;
                $userName = $user['name'] ?? 'User';
                
                $_SESSION['user'] = $userEmail;
                $_SESSION['user_name'] = $userName;
                $_SESSION['login_time'] = time();
                break;
            }
        }
    }
}

if ($found) {
    $customSessionId = 'sess_' . bin2hex(random_bytes(16));
    setcookie('session', $customSessionId, [
        'expires' => time() + 3600,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    
    $_SESSION['custom_session_id'] = $customSessionId;
    
    echo json_encode(['success' => true, 'user' => $userName, 'session_id' => $customSessionId]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
}

if (isset($conn)) {
    $conn->close();
}
?>
