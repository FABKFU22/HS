<?php
/**
 * Patient Model
 * Handles all patient-related database operations
 */

class Patient {
    private $conn;
    private $table = 'patients';

    public function __construct($database) {
        $this->conn = $database;
    }

    /**
     * Create a new patient
     */
    public function create($data) {
        // Check if MR number already exists
        if ($this->mrNumberExists($data['mr_number'])) {
            return ['success' => false, 'message' => 'MR Number already exists! Please use a different MR Number.'];
        }

        $sql = "INSERT INTO {$this->table} 
                (mr_number, full_name, date_of_birth, gender, contact_number, email, 
                 address, city, state, zip_code, emergency_contact, emergency_phone, 
                 insurance_provider, insurance_number, blood_group, allergies, chronic_conditions, registered_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed'];
        }

        $stmt->bind_param("sssssssssssssssssi",
            $data['mr_number'],
            $data['full_name'],
            $data['date_of_birth'],
            $data['gender'],
            $data['contact_number'],
            $data['email'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['zip_code'],
            $data['emergency_contact'],
            $data['emergency_phone'],
            $data['insurance_provider'],
            $data['insurance_number'],
            $data['blood_group'],
            $data['allergies'],
            $data['chronic_conditions'],
            $data['registered_by']
        );

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Patient registered successfully', 'patient_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get patient by ID
     */
    public function getById($patient_id) {
        $sql = "SELECT * FROM {$this->table} WHERE patient_id = ? AND status = 'active'";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get patient by MR Number
     */
    public function getByMRNumber($mr_number) {
        $sql = "SELECT * FROM {$this->table} WHERE mr_number = ? AND status = 'active'";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $mr_number);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Search patients by name or MR number
     */
    public function search($search_term) {
        $search = "%{$search_term}%";
        $sql = "SELECT * FROM {$this->table} 
                WHERE (full_name LIKE ? OR mr_number LIKE ?) 
                AND status = 'active'
                LIMIT 50";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $search, $search);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get all patients
     */
    public function getAll($limit = 50, $offset = 0) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE status = 'active'
                ORDER BY registered_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Update patient
     */
    public function update($patient_id, $data) {
        $fields = [];
        $values = [];
        $types = "";

        foreach ($data as $key => $value) {
            if ($key !== 'patient_id') {
                $fields[] = "$key = ?";
                $values[] = $value;
                $types .= is_numeric($value) ? "i" : "s";
            }
        }

        if (empty($fields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }

        $sql = "UPDATE {$this->table} SET " . implode(", ", $fields) . " WHERE patient_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $values[] = $patient_id;
        $types .= "i";
        
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Patient updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Soft-delete patient (mark as inactive)
     */
    public function delete($patient_id) {
        $sql = "UPDATE {$this->table} SET status = 'inactive' WHERE patient_id = ?";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed'];
        }

        $stmt->bind_param("i", $patient_id);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Patient deleted (inactivated) successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Get patient with recent orders
     */
    public function getPatientWithOrders($patient_id) {
        $sql = "SELECT p.*, 
                COUNT(o.order_id) as total_orders,
                MAX(o.order_date) as last_order_date
                FROM {$this->table} p
                LEFT JOIN orders o ON p.patient_id = o.patient_id
                WHERE p.patient_id = ? AND p.status = 'active'
                GROUP BY p.patient_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get total patients count
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE status = 'active'";
        $result = $this->conn->query($sql);
        $row = $result->fetch_assoc();
        return $row['count'];
    }

    /**
     * Get patient medical history
     */
    public function getMedicalHistory($patient_id, $limit = 10) {
        $sql = "SELECT * FROM patient_medical_history 
                WHERE patient_id = ? 
                ORDER BY visit_date DESC 
                LIMIT ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $patient_id, $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Add medical history
     */
    public function addMedicalHistory($patient_id, $symptoms, $diagnosis, $treatment, $test_results, $recorded_by) {
        $sql = "INSERT INTO patient_medical_history 
                (patient_id, symptoms, diagnosis, treatment_prescribed, test_results, recorded_by) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("issssi", $patient_id, $symptoms, $diagnosis, $treatment, $test_results, $recorded_by);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Medical history added'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Check if MR number exists
     */
    public function mrNumberExists($mr_number) {
        $sql = "SELECT patient_id FROM {$this->table} WHERE mr_number = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $mr_number);
        $stmt->execute();
        
        return $stmt->get_result()->num_rows > 0;
    }
}
