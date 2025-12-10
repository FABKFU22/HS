<?php
// Simple smoke tests for ERMS basic flows
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Patient.php';
require_once __DIR__ . '/models/Order.php';
require_once __DIR__ . '/models/Billing.php';

$db = new Database();
$conn = $db->getConnection();
$patient = new Patient($conn);
$order = new Order($conn);
$billing = new Billing($conn);

echo "Starting smoke tests...\n";

// 1) Create patient
$mr = 'SMOKE-' . time();
$patientData = [
    'mr_number' => $mr,
    'full_name' => 'Smoke Test Patient',
    'date_of_birth' => '1990-01-01',
    'gender' => 'Other',
    'contact_number' => '0000000000',
    'email' => 'smoke@example.test',
    'address' => 'Test Lane',
    'city' => 'Testville',
    'state' => '',
    'zip_code' => '',
    'emergency_contact' => '',
    'emergency_phone' => '',
    'insurance_provider' => '',
    'insurance_number' => '',
    'blood_group' => '',
    'allergies' => '',
    'chronic_conditions' => '',
    'registered_by' => 1
];
$r1 = $patient->create($patientData);
if (!$r1['success']) {
    echo "Patient creation failed: " . $r1['message'] . "\n";
    exit(1);
}
$pid = $r1['patient_id'];
echo "Patient created: ID={$pid}, MR={$mr}\n";

// 2) Create order
$orderData = [
    'patient_id' => $pid,
    'order_type' => 'test',
    'order_description' => 'Blood test - CBC',
    'ordered_by' => 1,
    'scheduled_date' => date('Y-m-d'),
    'status' => 'pending',
    'priority' => 'normal',
    'notes' => 'Smoke test'
];
$r2 = $order->create($orderData);
if (!$r2['success']) {
    echo "Order creation failed: " . $r2['message'] . "\n";
    exit(1);
}
$oid = $r2['order_id'];
echo "Order created: ID={$oid}\n";

// 3) Create bill
$billData = [
    'patient_id' => $pid,
    'order_id' => $oid,
    'billing_period_start' => date('Y-m-d'),
    'billing_period_end' => date('Y-m-d'),
    'subtotal' => 0,
    'tax_percentage' => 5,
    'discount_amount' => 0,
    'payment_status' => 'unpaid',
    'created_by' => 1
];
$r3 = $billing->createBill($billData);
if (!$r3['success']) {
    echo "Bill creation failed: " . $r3['message'] . "\n";
    exit(1);
}
$bill_id = $r3['bill_id'];
echo "Bill created: ID={$bill_id}\n";

// Add an item
$itemRes = $billing->addBillItem($bill_id, 'CBC Test', 'test', 1, 500.00);
if (!$itemRes['success']) {
    echo "Add bill item failed: " . $itemRes['message'] . "\n";
    exit(1);
}

// Update total amount manually (simple)
$total_amount = 500.00 + (500.00 * 5 / 100);
$update = $conn->prepare("UPDATE billing SET total_amount = ?, paid_amount = 0, outstanding_amount = ? WHERE bill_id = ?");
$update->bind_param('ddi', $total_amount, $total_amount, $bill_id);
$update->execute();

echo "Bill item added and totals updated: Total={$total_amount}\n";

// 4) Record payment
$payRes = $billing->recordPayment($bill_id, $total_amount, 'cash', 1, null, 'Smoke payment');
if (!$payRes['success']) {
    echo "Payment recording failed: " . $payRes['message'] . "\n";
    exit(1);
}

echo "Payment recorded: Receipt=" . $payRes['receipt_number'] . "\n";

echo "Smoke tests completed successfully.\n";
