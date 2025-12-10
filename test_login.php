<?php
// Debug login test
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "hospital_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Database Connection: OK</h2>";

// Test query
$result = $conn->query("SELECT * FROM users WHERE username='admin' AND password='1234'");

if ($result) {
    echo "<h2>Query Result: OK</h2>";
    echo "Rows found: " . $result->num_rows . "<br>";
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "<pre>";
        print_r($row);
        echo "</pre>";
        echo "<h3 style='color:green;'>LOGIN SHOULD WORK!</h3>";
    } else {
        echo "<h3 style='color:red;'>No matching user found</h3>";
    }
} else {
    echo "<h2>Query Error: " . $conn->error . "</h2>";
}

$conn->close();
?>
