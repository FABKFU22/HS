<?php
/**
 * Inventory Model
 * Handles all pharmacy inventory operations
 */

class Inventory {
    private $conn;
    private $table = 'inventory';

    public function __construct($database) {
        $this->conn = $database;
    }

    /**
     * Create a new inventory item
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (item_code, item_name, item_type, category, unit_of_measure, stock_level, 
                 minimum_stock, maximum_stock, unit_cost, supplier_id, manufacturer, 
                 batch_number, manufacturing_date, expiry_date, storage_location, added_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed'];
        }

        $stmt->bind_param("sssssiiiidssssi",
            $data['item_code'],
            $data['item_name'],
            $data['item_type'],
            $data['category'],
            $data['unit_of_measure'],
            $data['stock_level'],
            $data['minimum_stock'],
            $data['maximum_stock'],
            $data['unit_cost'],
            $data['supplier_id'],
            $data['manufacturer'],
            $data['batch_number'],
            $data['manufacturing_date'],
            $data['expiry_date'],
            $data['storage_location'],
            $data['added_by']
        );

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Item added to inventory', 'inventory_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get inventory item by ID
     */
    public function getById($inventory_id) {
        $sql = "SELECT * FROM {$this->table} WHERE inventory_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get inventory item by code
     */
    public function getByCode($item_code) {
        $sql = "SELECT * FROM {$this->table} WHERE item_code = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $item_code);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get all inventory items
     */
    public function getAll($limit = 100, $offset = 0) {
        $sql = "SELECT * FROM {$this->table} 
                ORDER BY item_name ASC
                LIMIT ? OFFSET ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Search inventory
     */
    public function search($search_term, $limit = 50) {
        $search = "%{$search_term}%";
        $sql = "SELECT * FROM {$this->table} 
                WHERE item_name LIKE ? OR item_code LIKE ? OR category LIKE ?
                LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssi", $search, $search, $search, $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get low stock items
     */
    public function getLowStockItems() {
        $sql = "SELECT * FROM {$this->table} 
                WHERE stock_level <= minimum_stock 
                AND status != 'expired'
                ORDER BY (minimum_stock - stock_level) DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get expired items
     */
    public function getExpiredItems() {
        $sql = "SELECT * FROM {$this->table} 
                WHERE expiry_date < CURDATE()
                ORDER BY expiry_date ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get items by category
     */
    public function getByCategory($category) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE category = ? AND status != 'expired'
                ORDER BY item_name ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $category);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Update stock level
     */
    public function updateStock($inventory_id, $new_quantity) {
        $sql = "UPDATE {$this->table} SET stock_level = ? WHERE inventory_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $new_quantity, $inventory_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Stock updated'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Reduce stock (for dispensing)
     */
    public function reduceStock($inventory_id, $quantity) {
        $this->conn->begin_transaction();
        
        try {
            // Get current stock
            $item = $this->getById($inventory_id);
            
            if ($item['stock_level'] < $quantity) {
                throw new Exception("Insufficient stock. Available: " . $item['stock_level']);
            }
            
            $new_stock = $item['stock_level'] - $quantity;
            
            // Update stock
            $sql = "UPDATE {$this->table} SET stock_level = ? WHERE inventory_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $new_stock, $inventory_id);
            $stmt->execute();
            
            // Log stock movement
            $movement_type = "outbound";
            $sql2 = "INSERT INTO stock_movements (inventory_id, movement_type, quantity, recorded_by) 
                    VALUES (?, ?, ?, ?)";
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->bind_param("isii", $inventory_id, $movement_type, $quantity, $_SESSION['user_id']);
            $stmt2->execute();
            
            $this->conn->commit();
            
            return ['success' => true, 'message' => 'Stock reduced successfully'];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Update inventory item
     */
    public function update($inventory_id, $data) {
        $fields = [];
        $values = [];
        $types = "";

        foreach ($data as $key => $value) {
            if ($key !== 'inventory_id') {
                $fields[] = "$key = ?";
                $values[] = $value;
                $types .= "s";
            }
        }

        if (empty($fields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }

        $sql = "UPDATE {$this->table} SET " . implode(", ", $fields) . " WHERE inventory_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $values[] = $inventory_id;
        $types .= "i";
        
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Item updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get inventory statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total items
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table}");
        $stats['total_items'] = $result->fetch_assoc()['count'];
        
        // Total value
        $result = $this->conn->query("SELECT SUM(stock_level * unit_cost) as value FROM {$this->table}");
        $stats['total_value'] = $result->fetch_assoc()['value'];
        
        // Low stock count
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table} WHERE stock_level <= minimum_stock");
        $stats['low_stock_count'] = $result->fetch_assoc()['count'];
        
        // Expired count
        $result = $this->conn->query("SELECT COUNT(*) as count FROM {$this->table} WHERE expiry_date < CURDATE()");
        $stats['expired_count'] = $result->fetch_assoc()['count'];
        
        return $stats;
    }
}
