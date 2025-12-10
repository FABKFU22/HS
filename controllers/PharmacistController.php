<?php
/**
 * Pharmacist Controller
 * Handles pharmacy operations (inventory, dispensing, temperature monitoring)
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Inventory.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../includes/functions.php';

class PharmacistController {
    private $database;
    private $inventory;
    private $order;
    private $patient;

    public function __construct() {
        $db = new Database();
        $this->database = $db->getConnection();
        $this->inventory = new Inventory($this->database);
        $this->order = new Order($this->database);
        $this->patient = new Patient($this->database);
    }

    /**
     * Dispense medication
     */
    public function dispenseMedication($order_id, $inventory_id, $quantity, $notes = null) {
        // Validation
        if ($quantity <= 0) {
            return ['success' => false, 'message' => 'Quantity must be greater than 0'];
        }

        // Get order
        $order = $this->order->getById($order_id);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        // Get inventory item
        $item = $this->inventory->getById($inventory_id);
        if (!$item) {
            return ['success' => false, 'message' => 'Medication not found'];
        }

        // Check if enough stock
        if ($item['stock_level'] < $quantity) {
            return ['success' => false, 'message' => 'Insufficient stock. Available: ' . $item['stock_level']];
        }

        // Check if item is expired
        if (isExpired($item['expiry_date'])) {
            return ['success' => false, 'message' => 'Item is expired and cannot be dispensed'];
        }

        // Start transaction
        $this->database->begin_transaction();

        try {
            // Reduce stock
            $this->inventory->reduceStock($inventory_id, $quantity);

            // Record dispensed medication
            $sql = "INSERT INTO dispensed_medications 
                    (order_id, patient_id, inventory_id, quantity_dispensed, unit_price, 
                     dispensed_by, expiry_date_of_item, batch_number, notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->database->prepare($sql);
            $stmt->bind_param("iiiiissis",
                $order_id,
                $order['patient_id'],
                $inventory_id,
                $quantity,
                $item['unit_cost'],
                getCurrentUserId(),
                $item['expiry_date'],
                $item['batch_number'],
                $notes
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to record dispensed medication");
            }

            // Update order status
            $this->order->updateStatus($order_id, 'completed');

            $this->database->commit();

            return [
                'success' => true,
                'message' => 'Medication dispensed successfully',
                'dispensed_id' => $this->database->lastInsertId(),
                'cost' => $item['unit_cost'] * $quantity
            ];

        } catch (Exception $e) {
            $this->database->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Search inventory items
     */
    public function searchInventory($search_term) {
        if (isEmpty($search_term)) {
            return [];
        }
        return $this->inventory->search($search_term);
    }

    /**
     * Get inventory item details
     */
    public function getInventoryItem($inventory_id) {
        return $this->inventory->getById($inventory_id);
    }

    /**
     * Get all inventory items
     */
    public function getAllInventory($limit = 100, $offset = 0) {
        return $this->inventory->getAll($limit, $offset);
    }

    /**
     * Get low stock items
     */
    public function getLowStockItems() {
        return $this->inventory->getLowStockItems();
    }

    /**
     * Get expired items
     */
    public function getExpiredItems() {
        return $this->inventory->getExpiredItems();
    }

    /**
     * Add item to inventory
     */
    public function addInventoryItem($data) {
        // Validation
        if (isEmpty($data['item_code']) || isEmpty($data['item_name']) || isEmpty($data['expiry_date'])) {
            return ['success' => false, 'message' => 'Required fields are missing'];
        }

        $data['added_by'] = getCurrentUserId();
        
        return $this->inventory->create($data);
    }

    /**
     * Update inventory item
     */
    public function updateInventoryItem($inventory_id, $data) {
        return $this->inventory->update($inventory_id, $data);
    }

    /**
     * Log temperature reading
     */
    public function logTemperature($check_type, $temperature, $location = null, $notes = null) {
        // Validation
        if (!in_array($check_type, ['Room', 'Refrigerator', 'Freezer', 'Incubator'])) {
            return ['success' => false, 'message' => 'Invalid check type'];
        }

        if ($temperature < -50 || $temperature > 60) {
            return ['success' => false, 'message' => 'Invalid temperature reading'];
        }

        // Determine status based on type
        $status = 'normal';
        
        if ($check_type === 'Refrigerator' && ($temperature < 2 || $temperature > 8)) {
            $status = 'warning';
        } elseif ($check_type === 'Freezer' && ($temperature > -18)) {
            $status = 'warning';
        }

        $sql = "INSERT INTO temperature_logs 
                (check_type, temperature, logged_by, location, status, notes) 
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->database->prepare($sql);
        $stmt->bind_param("sdisss",
            $check_type,
            $temperature,
            getCurrentUserId(),
            $location,
            $status,
            $notes
        );

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Temperature logged successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get recent temperature logs
     */
    public function getRecentTemperatureLogs($limit = 20) {
        $sql = "SELECT * FROM temperature_logs 
                ORDER BY logged_at DESC 
                LIMIT ?";

        $stmt = $this->database->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get temperature logs by type
     */
    public function getTemperatureLogsByType($check_type, $limit = 50) {
        $sql = "SELECT * FROM temperature_logs 
                WHERE check_type = ? 
                ORDER BY logged_at DESC 
                LIMIT ?";

        $stmt = $this->database->prepare($sql);
        $stmt->bind_param("si", $check_type, $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get inventory statistics
     */
    public function getInventoryStats() {
        return $this->inventory->getStatistics();
    }

    /**
     * Get medication dispensing report
     */
    public function getDispensingReport($start_date, $end_date) {
        $sql = "SELECT 
                COUNT(dm.dispensed_id) as total_dispensed,
                SUM(dm.quantity_dispensed) as total_quantity,
                SUM(dm.total_cost) as total_cost,
                COUNT(DISTINCT dm.patient_id) as unique_patients
                FROM dispensed_medications dm
                WHERE DATE(dm.dispensed_at) BETWEEN ? AND ?";

        $stmt = $this->database->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get items by category
     */
    public function getItemsByCategory($category) {
        return $this->inventory->getByCategory($category);
    }
}
