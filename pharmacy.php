<?php
session_start();
require_once 'config/Database.php';
require_once 'models/Inventory.php';
require_once 'models/Order.php';
require_once 'models/Patient.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

if ($_SESSION['role'] !== 'pharmacist' && $_SESSION['role'] !== 'admin') {
    die("Unauthorized access");
}

$db = new Database();
$conn = $db->getConnection();
$inventory = new Inventory($conn);
$order = new Order($conn);
$patient = new Patient($conn);

$message = "";
$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard';

// Handle dispensing
if (isset($_POST['dispense_medication'])) {
    $result = $inventory->reduceStock($_POST['inventory_id'], $_POST['quantity']);
    if ($result['success']) {
        $message = "Medication dispensed successfully!";
    } else {
        $message = "Error: " . $result['message'];
    }
}

// Handle temperature logging
if (isset($_POST['log_temperature'])) {
    $sql = "INSERT INTO temperature_logs (check_type, temperature, logged_by, location, status, notes) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    $check_type = $_POST['check_type'];
    $temperature = $_POST['temperature'];
    $logged_by = $_SESSION['user_id'];
    $location = $_POST['location'];
    $notes = $_POST['notes'];
    
    $status = 'normal';
    if ($check_type === 'Refrigerator' && ($temperature < 2 || $temperature > 8)) {
        $status = 'warning';
    }
    
    $stmt->bind_param("sdisss", $check_type, $temperature, $logged_by, $location, $status, $notes);
    
    if ($stmt->execute()) {
        $message = "Temperature logged successfully!";
    } else {
        $message = "Error logging temperature";
    }
    $stmt->close();
}

// Get data
$all_inventory = $inventory->getAll(100, 0);
$low_stock = $inventory->getLowStockItems();
$expired = $inventory->getExpiredItems();

$sql = "SELECT * FROM temperature_logs ORDER BY logged_at DESC LIMIT 20";
$temp_logs = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$stats = $inventory->getStatistics();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy - Hospital Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        .header {
            background: #27ae60;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .header h1 { font-size: 24px; }
        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 60px;
            width: 220px;
            height: calc(100vh - 60px);
            background: #229954;
            padding: 20px;
            overflow-y: auto;
        }
        
        .sidebar a {
            display: block;
            padding: 12px;
            color: white;
            text-decoration: none;
            margin: 5px 0;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            background: #1e8449;
        }
        
        .content {
            margin-left: 220px;
            padding: 30px;
            margin-top: 0;
        }
        
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        button {
            background: #27ae60;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        button:hover {
            background: #229954;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .card h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .card .number {
            font-size: 32px;
            font-weight: bold;
            color: #27ae60;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #ddd;
        }
        
        table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        
        table tr:hover {
            background: #f9f9f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-in-stock {
            background: #d4edda;
            color: #155724;
        }
        
        .status-low-stock {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-expired {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>💊 Hospital System - Pharmacy</h1>
    <div class="user-info" style="color: white;">
        
        <a href="index.php?logout=true" class="logout-btn">Logout</a>
    </div>
</div>

<div class="sidebar">
    <a href="?action=dashboard" class="<?php echo $action === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="?action=dispense" class="<?php echo $action === 'dispense' ? 'active' : ''; ?>">Dispense Medication</a>
    <a href="?action=inventory" class="<?php echo $action === 'inventory' ? 'active' : ''; ?>">View Inventory</a>
    <a href="?action=low_stock" class="<?php echo $action === 'low_stock' ? 'active' : ''; ?>">Low Stock</a>
    <a href="?action=expired" class="<?php echo $action === 'expired' ? 'active' : ''; ?>">Expired Items</a>
    <a href="?action=temperature" class="<?php echo $action === 'temperature' ? 'active' : ''; ?>">Temperature Logs</a>
</div>

<div class="content">
    <?php if ($message): ?>
        <div class="alert <?php echo strpos($message, 'successfully') !== false ? 'alert-success' : 'alert-error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- DASHBOARD -->
    <?php if ($action === 'dashboard'): ?>
        <div class="dashboard-cards">
            <div class="card">
                <h3>Total Items</h3>
                <div class="number"><?php echo $stats['total_items']; ?></div>
            </div>
            <div class="card">
                <h3>Low Stock</h3>
                <div class="number" style="color: #f39c12;"><?php echo $stats['low_stock_count']; ?></div>
            </div>
            <div class="card">
                <h3>Expired Items</h3>
                <div class="number" style="color: #e74c3c;"><?php echo $stats['expired_count']; ?></div>
            </div>
            <div class="card">
                <h3>Inventory Value</h3>
                <div class="number" style="font-size: 20px;">Rs. <?php echo number_format($stats['total_value'], 0); ?></div>
            </div>
        </div>

        <div class="container">
            <h2>Recent Temperature Logs</h2>
            <table>
                <thead>
                    <tr>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Temperature (°C)</th>
                        <th>Status</th>
                        <th>Logged At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($temp_logs, 0, 10) as $log): ?>
                    <tr>
                        <td><?php echo $log['location']; ?></td>
                        <td><?php echo $log['check_type']; ?></td>
                        <td><?php echo $log['temperature']; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($log['status']); ?>"><?php echo ucfirst($log['status']); ?></span></td>
                        <td><?php echo date('d-m-Y H:i', strtotime($log['logged_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- DISPENSE MEDICATION -->
    <?php elseif ($action === 'dispense'): ?>
        <div class="container">
            <h2>Dispense Medication</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Select Item to Dispense *</label>
                        <select name="inventory_id" required>
                            <option>-- Select Item --</option>
                            <?php foreach ($all_inventory as $item): ?>
                            <option value="<?php echo $item['inventory_id']; ?>" 
                                    data-stock="<?php echo $item['stock_level']; ?>"
                                    data-name="<?php echo $item['item_name']; ?>">
                                <?php echo $item['item_name']; ?> (Stock: <?php echo $item['stock_level']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity to Dispense *</label>
                        <input type="number" name="quantity" min="1" required>
                    </div>
                </div>

                <button type="submit" name="dispense_medication">Dispense</button>
            </form>
        </div>

    <!-- VIEW INVENTORY -->
    <?php elseif ($action === 'inventory'): ?>
        <div class="container">
            <h2>Current Inventory</h2>
            <table>
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Stock Level</th>
                        <th>Unit Cost</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_inventory as $item): ?>
                    <tr>
                        <td><?php echo $item['item_code']; ?></td>
                        <td><?php echo $item['item_name']; ?></td>
                        <td><?php echo $item['category']; ?></td>
                        <td><strong><?php echo $item['stock_level']; ?></strong></td>
                        <td>Rs. <?php echo number_format($item['unit_cost'], 2); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($item['expiry_date'])); ?></td>
                        <td><span class="status-badge status-<?php echo str_replace('-', '_', strtolower($item['status'])); ?>"><?php echo ucfirst($item['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- LOW STOCK ITEMS -->
    <?php elseif ($action === 'low_stock'): ?>
        <div class="container">
            <h2>Low Stock Items</h2>
            <?php if (!empty($low_stock)): ?>
            <div class="alert alert-warning">
                ⚠️ <?php echo count($low_stock); ?> items are below minimum stock level
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Current Stock</th>
                        <th>Minimum Level</th>
                        <th>Shortage</th>
                        <th>Expiry Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock as $item): ?>
                    <tr>
                        <td><strong><?php echo $item['item_name']; ?></strong></td>
                        <td><?php echo $item['stock_level']; ?></td>
                        <td><?php echo $item['minimum_stock']; ?></td>
                        <td style="color: #e74c3c;"><strong><?php echo $item['minimum_stock'] - $item['stock_level']; ?></strong></td>
                        <td><?php echo date('d-m-Y', strtotime($item['expiry_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="alert alert-success">
                ✅ All items are adequately stocked
            </div>
            <?php endif; ?>
        </div>

    <!-- EXPIRED ITEMS -->
    <?php elseif ($action === 'expired'): ?>
        <div class="container">
            <h2>Expired Items</h2>
            <?php if (!empty($expired)): ?>
            <div class="alert alert-error">
                ⚠️ <?php echo count($expired); ?> items have expired
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Stock</th>
                        <th>Expiry Date</th>
                        <th>Days Expired</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expired as $item): ?>
                    <tr>
                        <td><?php echo $item['item_code']; ?></td>
                        <td><strong><?php echo $item['item_name']; ?></strong></td>
                        <td><?php echo $item['stock_level']; ?></td>
                        <td><?php echo date('d-m-Y', strtotime($item['expiry_date'])); ?></td>
                        <td style="color: #e74c3c;"><strong><?php echo ceil((time() - strtotime($item['expiry_date'])) / 86400); ?> days</strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="alert alert-success">
                ✅ No expired items in inventory
            </div>
            <?php endif; ?>
        </div>

    <!-- TEMPERATURE LOGS -->
    <?php elseif ($action === 'temperature'): ?>
        <div class="container">
            <h2>Temperature Monitoring</h2>
            <form method="POST" style="margin-bottom: 30px; background: #f9f9f9; padding: 20px; border-radius: 5px;">
                <h3>Log New Temperature Reading</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Check Type *</label>
                        <select name="check_type" required>
                            <option>Room</option>
                            <option>Refrigerator</option>
                            <option>Freezer</option>
                            <option>Incubator</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Temperature (°C) *</label>
                        <input type="number" name="temperature" step="0.1" required placeholder="24.5">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" placeholder="e.g., Pharmacy A">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <input type="text" name="notes">
                    </div>
                </div>
                <button type="submit" name="log_temperature">Log Temperature</button>
            </form>

            <h3>Temperature History</h3>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Temperature (°C)</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Logged At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($temp_logs as $log): ?>
                    <tr>
                        <td><?php echo $log['check_type']; ?></td>
                        <td><strong><?php echo $log['temperature']; ?>°C</strong></td>
                        <td><?php echo $log['location']; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($log['status']); ?>"><?php echo ucfirst($log['status']); ?></span></td>
                        <td><?php echo date('d-m-Y H:i', strtotime($log['logged_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
