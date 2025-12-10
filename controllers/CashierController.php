<?php
/**
 * Cashier Controller
 * Handles billing and payment operations
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Billing.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../includes/functions.php';

class CashierController {
    private $database;
    private $billing;
    private $patient;
    private $order;

    public function __construct() {
        $db = new Database();
        $this->database = $db->getConnection();
        $this->billing = new Billing($this->database);
        $this->patient = new Patient($this->database);
        $this->order = new Order($this->database);
    }

    /**
     * Create a new bill
     */
    public function createBill($patient_id, $order_id, $items, $tax_percentage = 5, $discount_amount = 0, $payment_method = 'cash') {
        // Validation
        if (empty($items) || !is_array($items)) {
            return ['success' => false, 'message' => 'Bill must contain at least one item'];
        }

        // Get patient
        $patient = $this->patient->getById($patient_id);
        if (!$patient) {
            return ['success' => false, 'message' => 'Patient not found'];
        }

        // Calculate subtotal
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['quantity'] * $item['unit_price'];
        }

        // Create bill
        $bill_data = [
            'patient_id' => $patient_id,
            'order_id' => $order_id ?: null,
            'billing_period_start' => date('Y-m-d'),
            'billing_period_end' => date('Y-m-d'),
            'subtotal' => $subtotal,
            'tax_percentage' => $tax_percentage,
            'discount_amount' => $discount_amount,
            'payment_method' => $payment_method,
            'created_by' => getCurrentUserId()
        ];

        $bill_result = $this->billing->createBill($bill_data);

        if (!$bill_result['success']) {
            return $bill_result;
        }

        $bill_id = $bill_result['bill_id'];

        // Add items to bill
        foreach ($items as $item) {
            $this->billing->addBillItem(
                $bill_id,
                $item['description'],
                $item['type'],
                $item['quantity'],
                $item['unit_price']
            );
        }

        return [
            'success' => true,
            'message' => 'Bill created successfully',
            'bill_id' => $bill_id,
            'total_amount' => $subtotal + ($subtotal * $tax_percentage / 100) - $discount_amount
        ];
    }

    /**
     * Get bill details
     */
    public function getBillDetails($bill_id) {
        return $this->billing->getBillById($bill_id);
    }

    /**
     * Record payment for a bill
     */
    public function recordPayment($bill_id, $amount, $payment_method, $reference_number = null, $notes = null) {
        // Validation
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Payment amount must be greater than 0'];
        }

        // Get bill
        $bill = $this->billing->getBillById($bill_id);
        if (!$bill) {
            return ['success' => false, 'message' => 'Bill not found'];
        }

        // Check if payment exceeds outstanding amount
        if ($amount > $bill['outstanding_amount']) {
            return [
                'success' => false,
                'message' => 'Payment amount exceeds outstanding balance. Outstanding: ' . $bill['outstanding_amount']
            ];
        }

        return $this->billing->recordPayment(
            $bill_id,
            $amount,
            $payment_method,
            getCurrentUserId(),
            $reference_number,
            $notes
        );
    }

    /**
     * Get unpaid bills
     */
    public function getUnpaidBills() {
        return $this->billing->getUnpaidBills();
    }

    /**
     * Get patient billing history
     */
    public function getPatientBillingHistory($patient_id) {
        return $this->billing->getBillsByPatientId($patient_id);
    }

    /**
     * Get patient statement
     */
    public function getPatientStatement($patient_id) {
        return $this->billing->getPatientStatement($patient_id);
    }

    /**
     * Generate financial report
     */
    public function generateFinancialReport($start_date, $end_date) {
        if (strtotime($start_date) > strtotime($end_date)) {
            return ['success' => false, 'message' => 'Start date must be before end date'];
        }

        $main_report = $this->billing->getFinancialReport($start_date, $end_date);
        $payment_methods = $this->billing->getRevenueByPaymentMethod($start_date, $end_date);

        return [
            'success' => true,
            'summary' => $main_report,
            'by_payment_method' => $payment_methods
        ];
    }

    /**
     * Get daily revenue
     */
    public function getDailyRevenue($date) {
        return $this->billing->getDailyRevenue($date);
    }

    /**
     * Search patient bills
     */
    public function searchPatientBills($search_term) {
        if (isEmpty($search_term)) {
            return [];
        }

        // First search for patient
        $patients = $this->patient->search($search_term);
        $bills = [];

        foreach ($patients as $patient) {
            $patient_bills = $this->billing->getBillsByPatientId($patient['patient_id']);
            $bills = array_merge($bills, $patient_bills);
        }

        return $bills;
    }

    /**
     * Get bills by status
     */
    public function getBillsByStatus($status) {
        $valid_statuses = ['unpaid', 'partial', 'paid', 'overdue'];
        
        if (!in_array($status, $valid_statuses)) {
            return ['success' => false, 'message' => 'Invalid status'];
        }

        // This would require a method in the Billing model
        // For now, we'll use unpaid bills as example
        if ($status === 'unpaid') {
            return $this->billing->getUnpaidBills();
        }

        return [];
    }

    /**
     * Generate receipt
     */
    public function generateReceipt($payment_id) {
        // This would retrieve payment details and format as receipt
        // Implementation depends on how payment data is stored
        return [
            'success' => true,
            'message' => 'Receipt generated successfully',
            'receipt_number' => 'RCP-' . $payment_id
        ];
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        $today = date('Y-m-d');
        $daily_revenue = $this->billing->getDailyRevenue($today);
        $unpaid_bills = $this->billing->getUnpaidBills();

        return [
            'today_revenue' => $daily_revenue,
            'unpaid_bills_count' => count($unpaid_bills),
            'total_outstanding' => array_sum(array_column($unpaid_bills, 'outstanding_amount'))
        ];
    }
}
