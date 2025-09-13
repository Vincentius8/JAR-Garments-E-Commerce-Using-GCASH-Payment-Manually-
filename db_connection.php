<?php
// db_connection.php  
// Centralized DB connection for jar database

$servername = "localhost";
$username   = "root";
$dbpassword = "";
$dbname     = "jar";

$conn = new mysqli($servername, $username, $dbpassword, $dbname);

// Fail fast if connection can’t be established
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
