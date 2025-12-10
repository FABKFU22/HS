<?php
session_start();

// --- DATABASE CONNECTION ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "hospital_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- LOGIC: HANDLE FORM SUBMISSIONS ---
$message = "";

// 1. LOGIN LOGIC
if (isset($_POST['login_btn'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    // Secure query with prepared statement
    $sql = "SELECT user_id, username, password, role, full_name FROM users WHERE username=? AND password=?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ss", $user, $pass);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['user'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['full_name'] = $row['full_name'];
            
            // Route to role-specific dashboard
            switch ($row['role']) {
                case 'receptionist':
                    header("Location: reception.php");
                    break;
                case 'pharmacist':
                    header("Location: pharmacy.php");
                    break;
                case 'cashier':
                    header("Location: cashier.php");
                    break;
                case 'admin':
                    header("Location: reception.php");
                    break;
                default:
                    header("Location: index.php");
            }
            exit();
        } else {
            $message = "Invalid Username or Password!";
        }
        $stmt->close();
    } else {
        $message = "Database error: " . $conn->error;
    }
}

// 2. LOGOUT LOGIC
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management System - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .login-container {
            background: white;
            padding: 50px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 100%;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 5px;
        }
        
        .logo p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.2);
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .alert {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .demo-credentials {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-top: 25px;
            border-radius: 4px;
        }
        
        .demo-credentials h3 {
            color: #1976D2;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .demo-credentials p {
            color: #555;
            font-size: 13px;
            margin: 5px 0;
            line-height: 1.6;
        }
        
        .role {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
        }
        
        .role-name {
            font-weight: 600;
            color: #1976D2;
        }
        
        .credentials {
            color: #666;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="logo">
        <h1>🏥 Hospital System</h1>
        
    </div>

    <?php if ($message): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Enter your username" required autofocus>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>

        <button type="submit" name="login_btn">Login to System</button>
    </form>

    <div class="demo-credentials">
        <h3>📋 Demo Login Credentials</h3>
        
        <div class="role">
            <span class="role-name">Receptionist:</span>
            <span class="credentials">admin / 1234</span>
        </div>
        
        <div class="role">
            <span class="role-name">Pharmacist:</span>
            <span class="credentials">pharma / 1234</span>
        </div>
        
        <div class="role">
            <span class="role-name">Cashier:</span>
            <span class="credentials">cashier1 / 1234</span>
        </div>
        
        
    </div>
</div>

</body>
</html>