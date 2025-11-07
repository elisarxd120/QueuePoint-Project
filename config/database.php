<?php
$host = 'localhost';
$dbname = 'cvsu_queue';
$username = 'root';
$password = '';

try {
    // Create PDO connection (preferred for security and features)
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Also create mysqli connection for backward compatibility
    $conn = new mysqli($host, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("mysqli connection failed: " . $conn->connect_error);
    }
} catch(Exception $e) {
    die("Connection failed: " . $e->getMessage());
}

function get_db_connection() {
    global $pdo;
    return $pdo;
}

?>
