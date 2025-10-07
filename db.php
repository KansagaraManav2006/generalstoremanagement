<?php
// Database connection configuration for General Store Management System
// Make sure XAMPP is running and MySQL service is started

$servername = "localhost";
$username = "root";           // Default XAMPP MySQL username
$password = "";               // Default XAMPP MySQL password (empty)
$dbname = "general_store";    // Database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // If database doesn't exist, try to create it
    $conn_temp = new mysqli($servername, $username, $password);
    
    if ($conn_temp->connect_error) {
        die("Connection failed: " . $conn_temp->connect_error);
    }
    
    // Create database
    $sql_create_db = "CREATE DATABASE IF NOT EXISTS general_store";
    if ($conn_temp->query($sql_create_db) === TRUE) {
        echo "Database 'general_store' created successfully or already exists.<br>";
        $conn_temp->close();
        
        // Reconnect to the new database
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("Connection failed after database creation: " . $conn->connect_error);
        }
    } else {
        die("Error creating database: " . $conn_temp->error);
    }
}

// Set charset to utf8mb4 for better character support
$conn->set_charset("utf8mb4");

// Success message (comment out in production)
// echo "Connected to MySQL database 'general_store' successfully!<br>";
?>