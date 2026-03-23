<?php
// Start session for user login
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'autoconnect_db';
$username = 'root';
$password = ''; // Leave empty for XAMPP

// Site URL (change if your folder name is different)
define('SITE_URL', 'http://localhost/autoconnect/');

try {
    // Create database connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Set error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // If connection fails, show error and stop
    die("Connection failed: " . $e->getMessage());
}
?>