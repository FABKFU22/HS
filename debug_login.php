<?php
session_start();

// --- DATABASE CONNECTION ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "hospital_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";

// Test if form was submitted
if (isset($_POST['login_btn'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    
    echo "<h3>DEBUG: Form Received</h3>";
    echo "Username: " . htmlspecialchars($user) . "<br>";
    echo "Password: " . htmlspecialchars($pass) . "<br>";

    // Query
    $sql = "SELECT user_id, username, password, role, full_name FROM users WHERE username=? AND password=?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ss", $user, $pass);
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo "Rows found: " . $result->num_rows . "<br>";

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['user'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['full_name'] = $row['full_name'];
            
            echo "<h3 style='color: green;'>LOGIN SUCCESSFUL!</h3>";
            echo "Session user: " . $_SESSION['user'] . "<br>";
            echo "Session role: " . $_SESSION['role'] . "<br>";
            echo "Redirecting in 2 seconds...";
            
            header("Refresh: 2; url=index.php");
        } else {
            $message = "Invalid Username or Password!";
            echo "<h3 style='color: red;'>LOGIN FAILED</h3>";
        }
        $stmt->close();
    } else {
        $message = "Database error: " . $conn->error;
        echo "<h3 style='color: red;'>PREPARE ERROR: " . $conn->error . "</h3>";
    }
} else {
    // Show login form
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Hospital - Test Login</title>
        <style>
            body { font-family: Arial; background: #f0f0f0; }
            .container { max-width: 400px; margin: 100px auto; background: white; padding: 30px; border-radius: 8px; }
            input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; }
            button { width: 100%; padding: 10px; background: #4CAF50; color: white; border: none; cursor: pointer; }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>Hospital Test Login</h2>
            <form method="POST">
                <label>Username:</label>
                <input type="text" name="username" value="admin" required>
                
                <label>Password:</label>
                <input type="password" name="password" value="1234" required>
                
                <button type="submit" name="login_btn">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}

$conn->close();
?>
