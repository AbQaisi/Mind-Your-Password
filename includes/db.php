<?php
// Database config — reads environment variables (Railway / managed hosts),
// falling back to the local Docker Compose defaults.
$host     = getenv('DB_HOST')     ?: getenv('MYSQLHOST')     ?: 'db';
$port     = (int)(getenv('DB_PORT') ?: getenv('MYSQLPORT')   ?: 3306);
$username = getenv('DB_USER')     ?: getenv('MYSQLUSER')     ?: 'user';
$password = getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: 'password';
$dbname   = getenv('DB_NAME')     ?: getenv('MYSQLDATABASE') ?: 'myapp';

// Connect without selecting a database first (so we can create it locally if needed)
$conn = new mysqli($host, $username, $password, '', $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create the database if we have privileges (local dev). On managed hosts like
// Railway the database already exists, so this is suppressed if it fails.
@$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbname);

// Create tables if they don't exist
$conn->query("CREATE TABLE IF NOT EXISTS users (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) UNIQUE NOT NULL,
    Email VARCHAR(100) NOT NULL,
    Password VARCHAR(64) NOT NULL,
    Plain_Password VARCHAR(255),
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS password_tests (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    User_ID INT NOT NULL,
    Password_Entered VARCHAR(255) NOT NULL,
    Strength_Level VARCHAR(50) NOT NULL,
    Feedback TEXT,
    Test_Date_Time DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (User_ID) REFERENCES users(ID) ON DELETE CASCADE
)");

$conn->query("CREATE TABLE IF NOT EXISTS log (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    User_ID INT NOT NULL,
    Action VARCHAR(255) NOT NULL,
    Date_Time DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (User_ID) REFERENCES users(ID) ON DELETE CASCADE
)");

$conn->query("CREATE TABLE IF NOT EXISTS tickets (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NOT NULL,
    Category VARCHAR(100) NOT NULL,
    Question TEXT NOT NULL,
    Status ENUM('open','closed') DEFAULT 'open',
    Submitted_At DATETIME DEFAULT CURRENT_TIMESTAMP
)");
?>