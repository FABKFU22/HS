<?php
/**
 * Order Model
 * Handles all medical order operations
 */

class Order {
    private $conn;
    private $table = 'orders';

    public function __construct($database) {
        $this->conn = $database;
    }

    /**
     * Create a new order
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (patient_id, order_type, order_description, ordered_by, scheduled_date, status, priority, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed'];
        }

        $stmt->bind_param("isssssss",
            $data['patient_id'],
            $data['order_type'],
            $data['order_description'],
            $data['ordered_by'],
            $data['scheduled_date'],
            $data['status'],
            $data['priority'],
            $data['notes']
        );

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Order created successfully', 'order_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get order by ID
     */
    public function getById($order_id) {
        $sql = "SELECT o.*, p.mr_number, p.full_name, p.contact_number 
                FROM {$this->table} o
                JOIN patients p ON o.patient_id = p.patient_id
                WHERE o.order_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get orders by patient ID
     */
    public function getByPatientId($patient_id) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE patient_id = ? 
                ORDER BY order_date DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get pending orders
     */
    public function getPendingOrders($limit = 50) {
        $sql = "SELECT o.*, p.mr_number, p.full_name 
                FROM {$this->table} o
                JOIN patients p ON o.patient_id = p.patient_id
                WHERE o.status IN ('pending', 'in-progress')
                ORDER BY o.priority DESC, o.order_date ASC
                LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get completed orders
     */
    public function getCompletedOrders($patient_id = null, $limit = 50) {
        $sql = "SELECT o.*, p.mr_number, p.full_name 
                FROM {$this->table} o
                JOIN patients p ON o.patient_id = p.patient_id
                WHERE o.status = 'completed'";
        
        if ($patient_id) {
            $sql .= " AND o.patient_id = ?";
        }
        
        $sql .= " ORDER BY o.order_date DESC LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        
        if ($patient_id) {
            $stmt->bind_param("ii", $patient_id, $limit);
        } else {
            $stmt->bind_param("i", $limit);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Update order status
     */
    public function updateStatus($order_id, $status) {
        $completed_date = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        
        $sql = "UPDATE {$this->table} 
                SET status = ?, completed_date = ? 
                WHERE order_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $completed_date, $order_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Order status updated'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Update order
     */
    public function update($order_id, $data) {
        $fields = [];
        $values = [];
        $types = "";

        foreach ($data as $key => $value) {
            if ($key !== 'order_id') {
                $fields[] = "$key = ?";
                $values[] = $value;
                $types .= "s";
            }
        }

        if (empty($fields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }

        $sql = "UPDATE {$this->table} SET " . implode(", ", $fields) . " WHERE order_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $values[] = $order_id;
        $types .= "i";
        
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Order updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Delete order
     */
    public function delete($order_id) {
        $sql = "UPDATE {$this->table} SET status = 'cancelled' WHERE order_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Order cancelled successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total orders
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table}");
        $stats['total'] = $result->fetch_assoc()['count'];
        
        // Pending orders
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table} WHERE status = 'pending'");
        $stats['pending'] = $result->fetch_assoc()['count'];
        
        // Completed orders
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table} WHERE status = 'completed'");
        $stats['completed'] = $result->fetch_assoc()['count'];
        
        // Urgent orders
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table} WHERE priority = 'urgent' AND status != 'completed'");
        $stats['urgent'] = $result->fetch_assoc()['count'];
        
        return $stats;
    }
}
