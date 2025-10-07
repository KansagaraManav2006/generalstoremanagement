<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Logout logic
    session_unset();
    session_destroy();
    $cookieParams = session_get_cookie_params();
    setcookie('session', '', time() - 3600, $cookieParams['path'], $cookieParams['domain'], isset($_SERVER['HTTPS']), true);
    echo json_encode(['success' => true, 'action' => 'logout']);
    exit;
} else {
    // Session check logic
    $authenticated = isset($_SESSION['user']) && !empty($_COOKIE['session']);
    $response = ['authenticated' => $authenticated];
    
    if ($authenticated) {
        $response['user'] = $_SESSION['user'];
        
        // Get role from database
        try {
            $stmt = $conn->prepare("SELECT role FROM users WHERE email = ?");
            $stmt->bind_param("s", $_SESSION['user']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $response['role'] = $user['role'];
            } else {
                $response['role'] = 'user';
            }
            $stmt->close();
        } catch (Exception $e) {
            $response['role'] = 'user';
        }
    }
    
    echo json_encode($response);
    exit;
}