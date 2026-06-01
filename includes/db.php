<?php
date_default_timezone_set('Asia/Amman');

// Resolve DB credentials in a platform-agnostic way (URL or individual vars).
require_once __DIR__ . '/db_config.php';
$cfg      = myp_db_config();
$host     = $cfg['host'];
$port     = $cfg['port'];
$username = $cfg['user'];
$password = $cfg['pass'];
$dbname   = $cfg['name'];

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
if (!@$conn->real_connect($host, $username, $password, '', $port)) {
    die("Connection failed: " . mysqli_connect_error());
}
if (!$conn->select_db($dbname)) {
    $conn->query("CREATE DATABASE IF NOT EXISTS `$dbname`");
    if (!$conn->select_db($dbname)) {
        die("Could not select database: $dbname — " . $conn->error);
    }
}

$conn->query("SET time_zone = '+03:00'");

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

$conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
    identifier   VARCHAR(255) NOT NULL,
    type         VARCHAR(20)  NOT NULL,
    fail_count   INT          DEFAULT 0,
    tier         INT          DEFAULT 0,
    locked_until DATETIME     NULL,
    PRIMARY KEY (identifier, type)
)");
?>