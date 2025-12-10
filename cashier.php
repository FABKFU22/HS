<?php
session_start();
require_once 'config/Database.php';
require_once 'models/Billing.php';
require_once 'models/Patient.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

if ($_SESSION['role'] !== 'cashier' && $_SESSION['role'] !== 'admin') {
    die("Unauthorized access");
}

$db = new Database();
$conn = $db->getConnection();
$billing = new Billing($conn);
$patient = new Patient($conn);

$message = "";
$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard';

// Handle bill creation
if (isset($_POST['create_bill'])) {
    $patient_id = $_POST['patient_id'];
    $item_description = $_POST['item_description'];
    $item_type = $_POST['item_type'];
    $quantity = $_POST['quantity'];
    $unit_price = $_POST['unit_price'];
    $tax_percentage = isset($_POST['tax_percentage']) ? $_POST['tax_percentage'] : 0;
    
    $subtotal = $quantity * $unit_price;
    $tax_amount = ($subtotal * $tax_percentage) / 100;
    $total_amount = $subtotal + $tax_amount;
    
    // Create bill
    $bill_data = [
        'patient_id' => $patient_id,
        'order_id' => NULL,
        'billing_period_start' => date('Y-m-d'),
        'billing_period_end' => date('Y-m-d'),
        'subtotal' => $subtotal,
        'tax_percentage' => $tax_percentage,
        'discount_amount' => 0,
        'payment_status' => 'unpaid',
        'created_by' => $_SESSION['user_id']
    ];
    
    $bill_result = $billing->createBill($bill_data);
    
    if ($bill_result['success']) {
        $bill_id = $bill_result['bill_id'];
        
        // Add item to bill
        $item_result = $billing->addBillItem($bill_id, $item_description, $item_type, $quantity, $unit_price);
        
        if ($item_result['success']) {
            // Update bill total_amount
            $update_sql = "UPDATE billing SET total_amount = ? WHERE bill_id = ?";
            $update_stmt = $billing->getConnection()->prepare($update_sql);
            $update_stmt->bind_param("di", $total_amount, $bill_id);
            $update_stmt->execute();
            
            $message = "Bill created successfully! Bill ID: " . $bill_id;
            $action = 'pending_bills';
        } else {
            $message = "Bill created but error adding item: " . $item_result['message'];
        }
    } else {
        $message = "Error creating bill: " . $bill_result['message'];
    }
}

// Handle payment recording
if (isset($_POST['record_payment'])) {
    $bill_id = $_POST['bill_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    
    $result = $billing->recordPayment($bill_id, $amount, $payment_method, $_SESSION['user_id']);
    $message = $result['success'] ? "Payment recorded! Receipt: " . $result['receipt_number'] : $result['message'];
}

// Get data
$unpaid_bills = $billing->getUnpaidBills();
$all_patients = $patient->getAll(100, 0);

// Generate reports
$today = date('Y-m-d');
$daily_revenue = $billing->getDailyRevenue($today);

$start_month = date('Y-m-01');
$end_month = date('Y-m-t');
$monthly_report = $billing->getFinancialReport($start_month, $end_month);
$payment_by_method = $billing->getRevenueByPaymentMethod($start_month, $end_month);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier - Hospital Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        .header {
            background: #e67e22;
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
            background: #d35400;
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
            background: #ba4a00;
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
            background: #e67e22;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        button:hover {
            background: #d35400;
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
            color: #e67e22;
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
        
        .status-paid {
            background: #d4edda;
            color: #155724;
        }
        
        .status-unpaid {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-partial {
            background: #fff3cd;
            color: #856404;
        }
        
        .bill-summary {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        .bill-row {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .bill-row.total {
            font-weight: bold;
            font-size: 16px;
            border-bottom: 2px solid #333;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>💳 Hospital System - Cashier/Billing</h1>
    <div class="user-info" style="color: white;">
       
        <a href="index.php?logout=true" class="logout-btn">Logout</a>
    </div>
</div>

<div class="sidebar">
    <a href="?action=dashboard" class="<?php echo $action === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="?action=create_bill" class="<?php echo $action === 'create_bill' ? 'active' : ''; ?>">Create Bill</a>
    <a href="?action=pending_bills" class="<?php echo $action === 'pending_bills' ? 'active' : ''; ?>">Pending Bills</a>
    <a href="?action=patient_statement" class="<?php echo $action === 'patient_statement' ? 'active' : ''; ?>">Patient Statement</a>
    <a href="?action=reports" class="<?php echo $action === 'reports' ? 'active' : ''; ?>">Financial Reports</a>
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
                <h3>Today's Revenue</h3>
                <div class="number">Rs. <?php echo number_format(isset($daily_revenue['total_revenue']) ? $daily_revenue['total_revenue'] : 0, 0); ?></div>
                <p style="font-size: 12px; color: #666; margin-top: 10px;"><?php echo isset($daily_revenue['bills']) ? $daily_revenue['bills'] : 0; ?> bills</p>
            </div>
            <div class="card">
                <h3>Unpaid Bills</h3>
                <div class="number" style="color: #e74c3c;"><?php echo count($unpaid_bills); ?></div>
                <p style="font-size: 12px; color: #666; margin-top: 10px;">Rs. <?php echo number_format(array_sum(array_column($unpaid_bills, 'outstanding_amount')), 0); ?></p>
            </div>
            <div class="card">
                <h3>Month Revenue</h3>
                <div class="number">Rs. <?php echo number_format(isset($monthly_report['total_revenue']) ? $monthly_report['total_revenue'] : 0, 0); ?></div>
                <p style="font-size: 12px; color: #666; margin-top: 10px;"><?php echo isset($monthly_report['total_bills']) ? $monthly_report['total_bills'] : 0; ?> bills</p>
            </div>
            <div class="card">
                <h3>Collections Rate</h3>
                <div class="number"><?php 
                    $collected = isset($monthly_report['total_collected']) ? $monthly_report['total_collected'] : 0;
                    $total = isset($monthly_report['total_revenue']) ? $monthly_report['total_revenue'] : 1;
                    echo round(($collected / $total) * 100, 1) . '%';
                ?></div>
                <p style="font-size: 12px; color: #666; margin-top: 10px;">Rs. <?php echo number_format($collected, 0); ?></p>
            </div>
        </div>

        <div class="container">
            <h2>Outstanding Bills Requiring Payment</h2>
            <table>
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Patient Name</th>
                        <th>Total Amount</th>
                        <th>Paid</th>
                        <th>Outstanding</th>
                        <th>Days Pending</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($unpaid_bills, 0, 10) as $bill): ?>
                    <tr>
                        <td><?php echo $bill['bill_id']; ?></td>
                        <td><?php echo $bill['full_name']; ?></td>
                        <td>Rs. <?php echo number_format($bill['total_amount'], 2); ?></td>
                        <td>Rs. <?php echo number_format($bill['paid_amount'], 2); ?></td>
                        <td style="color: #e74c3c;"><strong>Rs. <?php echo number_format($bill['outstanding_amount'], 2); ?></strong></td>
                        <td><?php echo isset($bill['days_outstanding']) ? $bill['days_outstanding'] : 0; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($bill['payment_status']); ?>"><?php echo ucfirst($bill['payment_status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- CREATE BILL -->
    <?php elseif ($action === 'create_bill'): ?>
        <div class="container">
            <h2>Create New Bill</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Select Patient *</label>
                        <select name="patient_id" required>
                            <option>-- Select Patient --</option>
                            <?php foreach ($all_patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo $p['mr_number'] . ' - ' . $p['full_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Item Description *</label>
                        <input type="text" name="item_description" required placeholder="e.g., Medication, Lab Test">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Item Type *</label>
                        <select name="item_type" required>
                            <option>medication</option>
                            <option>test</option>
                            <option>procedure</option>
                            <option>bed_charge</option>
                            <option>consultation</option>
                            <option>other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" value="1" min="1">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Unit Price *</label>
                        <input type="number" name="unit_price" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Tax % </label>
                        <input type="number" name="tax_percentage" step="0.01" value="5">
                    </div>
                </div>

                <button type="submit" name="create_bill">Create Bill</button>
            </form>
        </div>

    <!-- PENDING BILLS -->
    <?php elseif ($action === 'pending_bills'): ?>
        <div class="container">
            <h2>Pending Payments</h2>
            <table>
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Patient</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Outstanding</th>
                        <th>Payment Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($unpaid_bills as $bill): ?>
                    <tr>
                        <td><?php echo $bill['bill_id']; ?></td>
                        <td><?php echo $bill['full_name']; ?></td>
                        <td>Rs. <?php echo number_format($bill['total_amount'], 2); ?></td>
                        <td>Rs. <?php echo number_format($bill['paid_amount'], 2); ?></td>
                        <td><strong>Rs. <?php echo number_format($bill['outstanding_amount'], 2); ?></strong></td>
                        <td><span class="status-badge status-<?php echo strtolower($bill['payment_status']); ?>"><?php echo ucfirst($bill['payment_status']); ?></span></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="bill_id" value="<?php echo $bill['bill_id']; ?>">
                                <input type="number" name="amount" placeholder="Amount" step="0.01" max="<?php echo $bill['outstanding_amount']; ?>" style="width: 100px; padding: 5px;" required>
                                <select name="payment_method" style="width: 100px; padding: 5px;" required>
                                    <option>cash</option>
                                    <option>card</option>
                                    <option>check</option>
                                    <option>transfer</option>
                                </select>
                                <button type="submit" name="record_payment" style="padding: 5px 10px;">Pay</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- PATIENT STATEMENT -->
    <?php elseif ($action === 'patient_statement'): ?>
        <div class="container">
            <h2>Patient Account Statement</h2>
            <form method="POST" style="margin-bottom: 20px;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Select Patient *</label>
                        <select name="patient_id" required>
                            <option>-- Select Patient --</option>
                            <?php foreach ($all_patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo $p['mr_number'] . ' - ' . $p['full_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>&nbsp;</label>
                        <button type="submit" style="margin-top: 0;">View Statement</button>
                    </div>
                </div>
            </form>

            <?php if (isset($_POST) && !empty($_POST)): 
                $patient_id = isset($_POST['patient_id']) ? $_POST['patient_id'] : null;
                if ($patient_id) {
                    $patient_bills = $billing->getBillsByPatientId($patient_id);
                    $patient_data = $patient->getById($patient_id);
            ?>
            <div style="margin-top: 30px;">
                <h3>Patient: <?php echo $patient_data['full_name']; ?> (<?php echo $patient_data['mr_number']; ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Bill ID</th>
                            <th>Bill Date</th>
                            <th>Total Amount</th>
                            <th>Paid Amount</th>
                            <th>Outstanding</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_billed = 0;
                        $total_paid = 0;
                        foreach ($patient_bills as $bill): 
                            $total_billed += $bill['total_amount'];
                            $total_paid += $bill['paid_amount'];
                        ?>
                        <tr>
                            <td><?php echo $bill['bill_id']; ?></td>
                            <td><?php echo date('d-m-Y', strtotime($bill['bill_date'])); ?></td>
                            <td>Rs. <?php echo number_format($bill['total_amount'], 2); ?></td>
                            <td>Rs. <?php echo number_format($bill['paid_amount'], 2); ?></td>
                            <td>Rs. <?php echo number_format($bill['outstanding_amount'], 2); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($bill['payment_status']); ?>"><?php echo ucfirst($bill['payment_status']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="bill-summary">
                    <div class="bill-row">
                        <span>Total Billed:</span>
                        <span>Rs. <?php echo number_format($total_billed, 2); ?></span>
                    </div>
                    <div class="bill-row">
                        <span>Total Paid:</span>
                        <span>Rs. <?php echo number_format($total_paid, 2); ?></span>
                    </div>
                    <div class="bill-row total">
                        <span>Total Outstanding:</span>
                        <span>Rs. <?php echo number_format($total_billed - $total_paid, 2); ?></span>
                    </div>
                </div>
            </div>
            <?php } endif; ?>
        </div>

    <!-- FINANCIAL REPORTS -->
    <?php elseif ($action === 'reports'): ?>
        <div class="container">
            <h2>Financial Reports - Current Month</h2>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                <div class="bill-summary">
                    <h3>Monthly Summary</h3>
                    <div class="bill-row">
                        <span>Total Bills:</span>
                        <span><?php echo isset($monthly_report['total_bills']) ? $monthly_report['total_bills'] : 0; ?></span>
                    </div>
                    <div class="bill-row">
                        <span>Total Revenue:</span>
                        <span>Rs. <?php echo number_format(isset($monthly_report['total_revenue']) ? $monthly_report['total_revenue'] : 0, 2); ?></span>
                    </div>
                    <div class="bill-row">
                        <span>Total Collected:</span>
                        <span>Rs. <?php echo number_format(isset($monthly_report['total_collected']) ? $monthly_report['total_collected'] : 0, 2); ?></span>
                    </div>
                    <div class="bill-row total">
                        <span>Outstanding:</span>
                        <span>Rs. <?php echo number_format(isset($monthly_report['total_outstanding']) ? $monthly_report['total_outstanding'] : 0, 2); ?></span>
                    </div>
                </div>

                <div class="bill-summary">
                    <h3>Payment Status</h3>
                    <div class="bill-row">
                        <span>Paid Bills:</span>
                        <span><?php echo isset($monthly_report['paid_bills']) ? $monthly_report['paid_bills'] : 0; ?></span>
                    </div>
                    <div class="bill-row">
                        <span>Partial Bills:</span>
                        <span><?php echo isset($monthly_report['partial_bills']) ? $monthly_report['partial_bills'] : 0; ?></span>
                    </div>
                    <div class="bill-row total">
                        <span>Unpaid Bills:</span>
                        <span><?php echo isset($monthly_report['unpaid_bills']) ? $monthly_report['unpaid_bills'] : 0; ?></span>
                    </div>
                </div>
            </div>

            <h3>Revenue by Payment Method</h3>
            <table>
                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th>Count</th>
                        <th>Total Amount</th>
                        <th>% of Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_all = array_sum(array_column($payment_by_method, 'total_amount'));
                    foreach ($payment_by_method as $method): 
                    ?>
                    <tr>
                        <td><?php echo ucfirst($method['payment_method']); ?></td>
                        <td><?php echo $method['payment_count']; ?></td>
                        <td>Rs. <?php echo number_format($method['total_amount'], 2); ?></td>
                        <td><?php echo round(($method['total_amount'] / $total_all) * 100, 1); ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
