<?php
session_start();
require_once 'config/Database.php';
require_once 'models/Patient.php';
require_once 'models/Order.php';
require_once 'includes/functions.php';

// Check if logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// Check if receptionist or admin
if ($_SESSION['role'] !== 'receptionist' && $_SESSION['role'] !== 'admin') {
    die("Unauthorized access");
}

$db = new Database();
$conn = $db->getConnection();
$patient = new Patient($conn);
$order = new Order($conn);
// Reminder feature removed per request

$message = "";
$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard';

// Handle update patient POST
if (isset($_POST['update_patient'])) {
    $patient_id = (int)$_POST['patient_id'];
    $data = [
        'mr_number' => isset($_POST['mr_number']) ? $_POST['mr_number'] : '',
        'full_name' => isset($_POST['full_name']) ? $_POST['full_name'] : '',
        'date_of_birth' => isset($_POST['date_of_birth']) ? $_POST['date_of_birth'] : '',
        'gender' => isset($_POST['gender']) ? $_POST['gender'] : '',
        'contact_number' => isset($_POST['contact_number']) ? $_POST['contact_number'] : '',
        'email' => isset($_POST['email']) ? $_POST['email'] : '',
        'address' => isset($_POST['address']) ? $_POST['address'] : '',
        'city' => isset($_POST['city']) ? $_POST['city'] : '',
        'state' => isset($_POST['state']) ? $_POST['state'] : '',
        'zip_code' => isset($_POST['zip_code']) ? $_POST['zip_code'] : '',
        'emergency_contact' => isset($_POST['emergency_contact']) ? $_POST['emergency_contact'] : '',
        'emergency_phone' => isset($_POST['emergency_phone']) ? $_POST['emergency_phone'] : '',
        'insurance_provider' => isset($_POST['insurance_provider']) ? $_POST['insurance_provider'] : '',
        'insurance_number' => isset($_POST['insurance_number']) ? $_POST['insurance_number'] : '',
        'blood_group' => isset($_POST['blood_group']) ? $_POST['blood_group'] : '',
        'allergies' => isset($_POST['allergies']) ? $_POST['allergies'] : '',
        'chronic_conditions' => isset($_POST['chronic_conditions']) ? $_POST['chronic_conditions'] : '',
    ];

    $result = $patient->update($patient_id, $data);
    $message = $result['success'] ? 'Patient updated successfully!' : $result['message'];
    $action = 'patients';
}

// Handle delete patient via GET
if ($action === 'delete_patient' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    $result = $patient->delete($delete_id);
    $message = $result['success'] ? $result['message'] : $result['message'];
    $action = 'patients';
}

// Handle patient registration
if (isset($_POST['register_patient'])) {
    $data = [
        'mr_number' => $_POST['mr_number'],
        'full_name' => $_POST['full_name'],
        'date_of_birth' => $_POST['date_of_birth'],
        'gender' => $_POST['gender'],
        'contact_number' => $_POST['contact_number'],
        'email' => isset($_POST['email']) ? $_POST['email'] : '',
        'address' => isset($_POST['address']) ? $_POST['address'] : '',
        'city' => isset($_POST['city']) ? $_POST['city'] : '',
        'state' => isset($_POST['state']) ? $_POST['state'] : '',
        'zip_code' => isset($_POST['zip_code']) ? $_POST['zip_code'] : '',
        'emergency_contact' => isset($_POST['emergency_contact']) ? $_POST['emergency_contact'] : '',
        'emergency_phone' => isset($_POST['emergency_phone']) ? $_POST['emergency_phone'] : '',
        'insurance_provider' => isset($_POST['insurance_provider']) ? $_POST['insurance_provider'] : '',
        'insurance_number' => isset($_POST['insurance_number']) ? $_POST['insurance_number'] : '',
        'blood_group' => isset($_POST['blood_group']) ? $_POST['blood_group'] : '',
        'allergies' => isset($_POST['allergies']) ? $_POST['allergies'] : '',
        'chronic_conditions' => isset($_POST['chronic_conditions']) ? $_POST['chronic_conditions'] : '',
        'registered_by' => $_SESSION['user_id']
    ];
    
    $result = $patient->create($data);
    $message = $result['success'] ? "Patient registered successfully!" : $result['message'];
    if ($result['success']) {
        $action = 'patients';
    }
}

// Handle order creation
if (isset($_POST['create_order'])) {
    $data = [
        'patient_id' => $_POST['patient_id'],
        'order_type' => $_POST['order_type'],
        'order_description' => $_POST['order_description'],
        'ordered_by' => $_SESSION['user_id'],
        'scheduled_date' => isset($_POST['scheduled_date']) ? $_POST['scheduled_date'] : NULL,
        'status' => 'pending',
        'priority' => isset($_POST['priority']) ? $_POST['priority'] : 'normal',
        'notes' => isset($_POST['notes']) ? $_POST['notes'] : ''
    ];
    
    $result = $order->create($data);
    $message = $result['success'] ? "Order created successfully!" : $result['message'];
}

// Reminder feature removed per request (handlers removed)

// Handle patient search
$search_results = [];
if (isset($_POST['search_patient'])) {
    $search_results = $patient->search($_POST['search_term']);
}

// Get all patients
$all_patients = $patient->getAll(50, 0);
$pending_orders = $order->getPendingOrders();
// Reminder feature removed
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reception - Hospital Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .header h1 { font-size: 24px; }
        .user-info { font-size: 14px; }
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
            background: #34495e;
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
            background: #2c3e50;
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
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="date"],
        input[type="password"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        textarea { resize: vertical; min-height: 80px; }
        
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
            font-size: 14px;
            transition: background 0.3s;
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
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
        
        .action-btn {
            padding: 6px 12px;
            margin-right: 5px;
            font-size: 12px;
            text-decoration: none;
            color: white;
            background: #3498db;
            border-radius: 3px;
            display: inline-block;
        }
        
        .action-btn:hover {
            background: #2980b9;
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
            color: #2c3e50;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>🏥 Hospital System - Reception</h1>
    <div class="user-info">
        Logged in as: <strong><?php echo $_SESSION['full_name']; ?></strong>
        <a href="index.php?logout=true" class="logout-btn">Logout</a>
    </div>
</div>

<div class="sidebar">
    <a href="?action=dashboard" class="<?php echo $action === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="?action=register" class="<?php echo $action === 'register' ? 'active' : ''; ?>">Register Patient</a>
    <a href="?action=patients" class="<?php echo $action === 'patients' ? 'active' : ''; ?>">View Patients</a>
    <a href="?action=search" class="<?php echo $action === 'search' ? 'active' : ''; ?>">Search Patient</a>
    <a href="?action=orders" class="<?php echo $action === 'orders' ? 'active' : ''; ?>">Create Order</a>
    <a href="?action=pending" class="<?php echo $action === 'pending' ? 'active' : ''; ?>">Pending Orders</a>
    <!-- Reminders link removed -->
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
                <h3>Total Patients</h3>
                <div class="number"><?php echo $patient->getTotalCount(); ?></div>
            </div>
            <div class="card">
                <h3>Pending Orders</h3>
                <div class="number"><?php echo count($pending_orders); ?></div>
            </div>
            <div class="card">
                <h3>Total Orders</h3>
                <div class="number"><?php echo $order->getStatistics()['total']; ?></div>
            </div>
        </div>

        <div class="container">
            <h2>Recent Orders</h2>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($pending_orders, 0, 10) as $o): ?>
                    <tr>
                        <td><?php echo $o['order_id']; ?></td>
                        <td><?php echo $o['full_name']; ?></td>
                        <td><?php echo ucfirst($o['order_type']); ?></td>
                        <td><?php echo ucfirst($o['status']); ?></td>
                        <td><strong><?php echo strtoupper($o['priority']); ?></strong></td>
                        <td><?php echo date('d-m-Y', strtotime($o['order_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- REGISTER PATIENT -->
    <?php elseif ($action === 'register'): ?>
        <div class="container">
            <h2>Register New Patient</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>MR Number *</label>
                        <input type="text" name="mr_number" required placeholder="MR-2024-XXX">
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Birth *</label>
                        <input type="date" name="date_of_birth" required>
                    </div>
                    <div class="form-group">
                        <label>Gender *</label>
                        <select name="gender" required>
                            <option>Male</option>
                            <option>Female</option>
                            <option>Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="contact_number" placeholder="0300-XXXXXXX">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Blood Group</label>
                        <select name="blood_group">
                            <option>O+</option>
                            <option>O-</option>
                            <option>A+</option>
                            <option>A-</option>
                            <option>B+</option>
                            <option>B-</option>
                            <option>AB+</option>
                            <option>AB-</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address"></textarea>
                </div>

                <div class="form-group">
                    <label>Allergies</label>
                    <textarea name="allergies"></textarea>
                </div>

                <div class="form-group">
                    <label>Emergency Contact</label>
                    <input type="text" name="emergency_contact">
                </div>

                <button type="submit" name="register_patient">Register Patient</button>
            </form>
        </div>

    <!-- VIEW PATIENTS -->
    <?php elseif ($action === 'patients'): ?>
        <div class="container">
            <h2>All Patients</h2>
            <table>
                <thead>
                    <tr>
                        <th>MR Number</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>City</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_patients as $p): ?>
                    <tr>
                        <td><?php echo $p['mr_number']; ?></td>
                        <td><?php echo $p['full_name']; ?></td>
                        <td><?php echo $p['contact_number']; ?></td>
                        <td><?php echo $p['city']; ?></td>
                        <td><?php echo date('d-m-Y', strtotime($p['registered_at'])); ?></td>
                        <td>
                            <a href="?action=patient_detail&id=<?php echo $p['patient_id']; ?>" class="action-btn">View</a>
                            <a href="?action=edit_patient&id=<?php echo $p['patient_id']; ?>" class="action-btn">Edit</a>
                            <a href="?action=delete_patient&id=<?php echo $p['patient_id']; ?>" class="action-btn" style="background:#e74c3c;">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- SEARCH PATIENT -->
    <?php elseif ($action === 'search'): ?>
        <div class="container">
            <h2>Search Patient</h2>
            <form method="POST" style="margin-bottom: 20px;">
                <div class="form-row">
                    <input type="text" name="search_term" placeholder="Enter name or MR number" required>
                    <button type="submit" name="search_patient">Search</button>
                </div>
            </form>

            <?php if (!empty($search_results)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>MR Number</th>
                            <th>Name</th>
                            <th>Age</th>
                            <th>Contact</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($search_results as $p): ?>
                        <tr>
                            <td><?php echo $p['mr_number']; ?></td>
                            <td><?php echo $p['full_name']; ?></td>
                            <td><?php echo calculateAge($p['date_of_birth']); ?></td>
                            <td><?php echo $p['contact_number']; ?></td>
                            <td>
                                <a href="?action=patient_detail&id=<?php echo $p['patient_id']; ?>" class="action-btn">View Details</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    <!-- CREATE ORDER -->
    <?php elseif ($action === 'orders'): ?>
        <div class="container">
            <h2>Create Medical Order</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Select Patient *</label>
                    <select name="patient_id" required>
                        <option>-- Select Patient --</option>
                        <?php foreach ($all_patients as $p): ?>
                        <option value="<?php echo $p['patient_id']; ?>"><?php echo $p['mr_number'] . ' - ' . $p['full_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Order Type *</label>
                        <select name="order_type" required>
                            <option>medication</option>
                            <option>test</option>
                            <option>procedure</option>
                            <option>investigation</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority">
                            <option>normal</option>
                            <option>high</option>
                            <option>urgent</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="order_description" required></textarea>
                </div>

                <div class="form-group">
                    <label>Scheduled Date</label>
                    <input type="date" name="scheduled_date">
                </div>

                <button type="submit" name="create_order">Create Order</button>
            </form>
        </div>

    <!-- PENDING ORDERS -->
    <?php elseif ($action === 'pending'): ?>
        <div class="container">
            <h2>Pending Orders</h2>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Priority</th>
                        <th>Days Pending</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_orders as $o): ?>
                    <tr>
                        <td><?php echo $o['order_id']; ?></td>
                        <td><?php echo $o['full_name']; ?></td>
                        <td><?php echo ucfirst($o['order_type']); ?></td>
                        <td><?php echo substr($o['order_description'], 0, 50); ?>...</td>
                        <td><strong><?php echo strtoupper($o['priority']); ?></strong></td>
                        <td><?php echo isset($o['days_pending']) ? $o['days_pending'] : 0; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- Reminders UI removed -->
    <?php endif; ?>

    <!-- EDIT PATIENT -->
    <?php if ($action === 'edit_patient' && isset($_GET['id'])): ?>
        <?php $edit_id = (int)$_GET['id']; $pinfo = $patient->getById($edit_id); ?>
        <div class="container">
            <h2>Edit Patient</h2>
            <?php if ($pinfo): ?>
                <form method="POST">
                    <input type="hidden" name="patient_id" value="<?php echo $pinfo['patient_id']; ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>MR Number</label>
                            <input type="text" name="mr_number" value="<?php echo $pinfo['mr_number']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" value="<?php echo $pinfo['full_name']; ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="date_of_birth" value="<?php echo $pinfo['date_of_birth']; ?>">
                        </div>
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender">
                                <option <?php echo $pinfo['gender']==='Male' ? 'selected' : ''; ?>>Male</option>
                                <option <?php echo $pinfo['gender']==='Female' ? 'selected' : ''; ?>>Female</option>
                                <option <?php echo $pinfo['gender']==='Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="text" name="contact_number" value="<?php echo $pinfo['contact_number']; ?>">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?php echo $pinfo['email']; ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address"><?php echo $pinfo['address']; ?></textarea>
                    </div>
                    <button type="submit" name="update_patient">Update Patient</button>
                </form>
            <?php else: ?>
                <div class="alert alert-error">Patient not found.</div>
            <?php endif; ?>
        </div>

</div>

</body>
</html>
        ?>
        <div class="container">
            <h2>Patient: <?php echo $pinfo ? $pinfo['full_name'] : 'Not found'; ?></h2>
            <?php if ($pinfo): ?>
                <p><strong>MR:</strong> <?php echo $pinfo['mr_number']; ?> &nbsp; <strong>Contact:</strong> <?php echo $pinfo['contact_number']; ?></p>

                <h3>Orders</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($porders as $po): ?>
                        <tr>
                            <td><?php echo $po['order_id']; ?></td>
                            <td><?php echo ucfirst($po['order_type']); ?></td>
                            <td><?php echo substr($po['order_description'],0,60); ?>...</td>
                            <td><?php echo strtoupper($po['priority']); ?></td>
                            <td><?php echo ucfirst($po['status']); ?></td>
                            <td>
                                <a href="?action=edit_order&id=<?php echo $po['order_id']; ?>" class="action-btn">Edit</a>
                                <a href="?action=cancel_order&id=<?php echo $po['order_id']; ?>" class="action-btn" style="background:#e74c3c;">Cancel</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <h3 style="margin-top:20px;">Create Order for <?php echo $pinfo['full_name']; ?></h3>
                <form method="POST">
                    <input type="hidden" name="patient_id" value="<?php echo $pinfo['patient_id']; ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Order Type *</label>
                            <select name="order_type" required>
                                <option>medication</option>
                                <option>test</option>
                                <option>procedure</option>
                                <option>investigation</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Priority</label>
                            <select name="priority">
                                <option>normal</option>
                                <option>high</option>
                                <option>urgent</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="order_description" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Scheduled Date</label>
                        <input type="date" name="scheduled_date">
                    </div>
                    <button type="submit" name="create_order">Create Order</button>
                </form>
            <?php else: ?>
                <div class="alert alert-error">Patient not found.</div>
            <?php endif; ?>
        </div>

    <!-- EDIT ORDER -->
    <?php elseif ($action === 'edit_order' && isset($_GET['id'])): ?>
        <?php $eid = (int)$_GET['id']; $eorder = $order->getById($eid); ?>
        <div class="container">
            <h2>Edit Order #<?php echo $eid; ?></h2>
            <?php if ($eorder): ?>
                <form method="POST">
                    <input type="hidden" name="order_id" value="<?php echo $eorder['order_id']; ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Order Type *</label>
                            <select name="order_type" required>
                                <option <?php echo $eorder['order_type']==='medication' ? 'selected' : ''; ?>>medication</option>
                                <option <?php echo $eorder['order_type']==='test' ? 'selected' : ''; ?>>test</option>
                                <option <?php echo $eorder['order_type']==='procedure' ? 'selected' : ''; ?>>procedure</option>
                                <option <?php echo $eorder['order_type']==='investigation' ? 'selected' : ''; ?>>investigation</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Priority</label>
                            <select name="priority">
                                <option <?php echo $eorder['priority']==='normal' ? 'selected' : ''; ?>>normal</option>
                                <option <?php echo $eorder['priority']==='high' ? 'selected' : ''; ?>>high</option>
                                <option <?php echo $eorder['priority']==='urgent' ? 'selected' : ''; ?>>urgent</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="order_description" required><?php echo htmlspecialchars($eorder['order_description']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Scheduled Date</label>
                        <input type="date" name="scheduled_date" value="<?php echo $eorder['scheduled_date'] ? date('Y-m-d', strtotime($eorder['scheduled_date'])) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes"><?php echo htmlspecialchars($eorder['notes']); ?></textarea>
                    </div>
                    <button type="submit" name="update_order">Update Order</button>
                </form>
            <?php else: ?>
                <div class="alert alert-error">Order not found.</div>
            <?php endif; ?>
        </div>

    <!-- Reminders UI removed -->
    <?php endif; ?>

</div>

</body>
</html>
