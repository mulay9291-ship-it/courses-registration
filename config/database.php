<?php
// ======================================
// COURSE REGISTRATION MANAGEMENT SYSTEM
// Database Connection
// ======================================

// Database configuration
$host = "localhost";
$dbname = "course_registration_db";
$username = "root";
$password = "";

try {

    // Create database connection using PDO
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Set PDO error mode
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Fetch database records as associative arrays
    $conn->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    // Display connection error
    die("Database connection failed: " . $e->getMessage());

}
?>