<?php
$host = "localhost";         // Your database server
$db   = "tharaphu";      // Your actual database name
$user = "root";              // Your database username (default for XAMPP)
$pass = "";                  // Your database password (blank by default in XAMPP)

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

//for porfit chart

$query = "SELECT MONTHNAME(date) AS month, SUM(income) AS income, SUM(profit) AS profit FROM sales GROUP BY MONTH(date)";

?>
