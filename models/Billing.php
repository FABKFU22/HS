<?php
/**
 * Billing Model
 * Handles all billing and payment operations
 */

class Billing {
    private $conn;
    private $table = 'billing';
    private $items_table = 'billing_items';
    private $payments_table = 'payments';

    public function __construct($database) {
        $this->conn = $database;
    }

    /**
     * Get connection
     */
    public function getConnection() {
        return $this->conn;
    }

    /**
     * Create a new bill
     */
    public function createBill($data) {
        $sql = "INSERT INTO {$this->table} 
                (patient_id, order_id, billing_period_start, billing_period_end, 
                 subtotal, tax_percentage, discount_amount, payment_status, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed'];
        }

        $stmt->bind_param("iissddssi",
            $data['patient_id'],
            $data['order_id'],
            $data['billing_period_start'],
            $data['billing_period_end'],
            $data['subtotal'],
            $data['tax_percentage'],
            $data['discount_amount'],
            $data['payment_status'],
            $data['created_by']
        );

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Bill created successfully', 'bill_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Add item to bill
     */
    public function addBillItem($bill_id, $item_description, $item_type, $quantity, $unit_price) {
        $sql = "INSERT INTO {$this->items_table} 
                (bill_id, item_description, item_type, quantity, unit_price) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("issid", $bill_id, $item_description, $item_type, $quantity, $unit_price);
        
        if ($stmt->execute()) {
            // Update bill subtotal
            $this->updateSubtotal($bill_id);
            return ['success' => true, 'message' => 'Item added to bill'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get bill by ID with items
     */
    public function getBillById($bill_id) {
        $sql = "SELECT b.*, p.mr_number, p.full_name, p.contact_number 
                FROM {$this->table} b
                JOIN patients p ON b.patient_id = p.patient_id
                WHERE b.bill_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $bill_id);
        $stmt->execute();
        
        $bill = $stmt->get_result()->fetch_assoc();
        
        if ($bill) {
            // Get bill items
            $items_sql = "SELECT * FROM {$this->items_table} WHERE bill_id = ?";
            $items_stmt = $this->conn->prepare($items_sql);
            $items_stmt->bind_param("i", $bill_id);
            $items_stmt->execute();
            
            $bill['items'] = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        
        return $bill;
    }

    /**
     * Get bills by patient ID
     */
    public function getBillsByPatientId($patient_id, $limit = 20) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE patient_id = ? 
                ORDER BY bill_date DESC 
                LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $patient_id, $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get all unpaid bills
     */
    public function getUnpaidBills($limit = 50) {
        $sql = "SELECT b.*, p.mr_number, p.full_name, 
                DATEDIFF(NOW(), b.bill_date) as days_outstanding 
                FROM {$this->table} b
                JOIN patients p ON b.patient_id = p.patient_id
                WHERE b.payment_status IN ('unpaid', 'partial', 'overdue')
                ORDER BY b.bill_date ASC
                LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Record payment
     */
    public function recordPayment($bill_id, $amount, $payment_method, $received_by, $reference_number = null, $notes = null) {
        $this->conn->begin_transaction();
        
        try {
            // Insert payment
            $receipt_number = 'RCP-' . date('YmdHis');
            $sql = "INSERT INTO {$this->payments_table} 
                    (bill_id, amount, payment_method, reference_number, received_by, notes, receipt_number) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("idsisss", $bill_id, $amount, $payment_method, $reference_number, $received_by, $notes, $receipt_number);
            $stmt->execute();
            
            // Update bill payment status
            $bill = $this->getBillById($bill_id);
            $new_paid_amount = $bill['paid_amount'] + $amount;
            
            $status = 'partial';
            if ($new_paid_amount >= $bill['total_amount']) {
                $status = 'paid';
            }
            
            $update_sql = "UPDATE {$this->table} 
                          SET paid_amount = ?, payment_status = ?, bill_status = 'paid' 
                          WHERE bill_id = ?";
            
            $update_stmt = $this->conn->prepare($update_sql);
            $update_stmt->bind_param("dsi", $new_paid_amount, $status, $bill_id);
            $update_stmt->execute();
            
            $this->conn->commit();
            
            return [
                'success' => true, 
                'message' => 'Payment recorded successfully',
                'receipt_number' => $receipt_number,
                'payment_id' => $this->conn->insert_id
            ];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Update bill subtotal
     */
    private function updateSubtotal($bill_id) {
        $sql = "UPDATE {$this->table} 
                SET subtotal = (SELECT SUM(total_price) FROM {$this->items_table} WHERE bill_id = ?) 
                WHERE bill_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $bill_id, $bill_id);
        $stmt->execute();
    }

    /**
     * Generate financial report
     */
    public function getFinancialReport($start_date, $end_date) {
        $sql = "SELECT 
                COUNT(DISTINCT b.bill_id) as total_bills,
                SUM(b.total_amount) as total_revenue,
                SUM(b.paid_amount) as total_collected,
                SUM(b.outstanding_amount) as total_outstanding,
                SUM(CASE WHEN b.payment_status = 'paid' THEN 1 ELSE 0 END) as paid_bills,
                SUM(CASE WHEN b.payment_status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_bills,
                SUM(CASE WHEN b.payment_status = 'partial' THEN 1 ELSE 0 END) as partial_bills
                FROM {$this->table} b
                WHERE DATE(b.bill_date) BETWEEN ? AND ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get revenue by payment method
     */
    public function getRevenueByPaymentMethod($start_date, $end_date) {
        $sql = "SELECT 
                p.payment_method,
                COUNT(p.payment_id) as payment_count,
                SUM(p.amount) as total_amount
                FROM {$this->payments_table} p
                WHERE DATE(p.payment_date) BETWEEN ? AND ?
                GROUP BY p.payment_method
                ORDER BY total_amount DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get daily revenue report
     */
    public function getDailyRevenue($date) {
        $sql = "SELECT 
                COUNT(DISTINCT b.bill_id) as bills,
                SUM(b.total_amount) as total_revenue,
                SUM(b.paid_amount) as collected,
                SUM(b.outstanding_amount) as outstanding
                FROM {$this->table} b
                WHERE DATE(b.bill_date) = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get patient account statement
     */
    public function getPatientStatement($patient_id, $limit = 20) {
        $sql = "SELECT b.*, 
                COUNT(bi.billing_item_id) as item_count
                FROM {$this->table} b
                LEFT JOIN {$this->items_table} bi ON b.bill_id = bi.bill_id
                WHERE b.patient_id = ?
                GROUP BY b.bill_id
                ORDER BY b.bill_date DESC
                LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $patient_id, $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
