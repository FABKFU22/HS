<?php
/**
 * Reception Controller
 * Handles all receptionist operations (patient registration, order management, etc.)
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../includes/functions.php';

class ReceptionController {
    private $database;
    private $patient;
    private $order;

    public function __construct() {
        $db = new Database();
        $this->database = $db->getConnection();
        $this->patient = new Patient($this->database);
        $this->order = new Order($this->database);
    }

    /**
     * Register a new patient
     */
    public function registerPatient($data) {
        // Validation
        if (isEmpty($data['mr_number']) || isEmpty($data['full_name']) || isEmpty($data['date_of_birth'])) {
            return ['success' => false, 'message' => 'Required fields are missing'];
        }

        // Check if MR number already exists
        if ($this->patient->mrNumberExists($data['mr_number'])) {
            return ['success' => false, 'message' => 'MR Number already exists'];
        }

        // Check if email is valid (if provided)
        if (!isEmpty($data['email']) && !isValidEmail($data['email'])) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        // Check if phone is valid (if provided)
        if (!isEmpty($data['contact_number']) && !isValidPhone($data['contact_number'])) {
            return ['success' => false, 'message' => 'Invalid phone number format'];
        }

        $data['registered_by'] = getCurrentUserId();
        
        return $this->patient->create($data);
    }

    /**
     * Search patients
     */
    public function searchPatients($search_term) {
        if (isEmpty($search_term)) {
            return [];
        }
        return $this->patient->search($search_term);
    }

    /**
     * Get patient details
     */
    public function getPatientDetails($patient_id) {
        return $this->patient->getById($patient_id);
    }

    /**
     * Update patient information
     */
    public function updatePatient($patient_id, $data) {
        // Validate email if provided
        if (!isEmpty($data['email']) && !isValidEmail($data['email'])) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        return $this->patient->update($patient_id, $data);
    }

    /**
     * Create a medical order
     */
    public function createOrder($data) {
        // Validation
        if (isEmpty($data['patient_id']) || isEmpty($data['order_description'])) {
            return ['success' => false, 'message' => 'Required fields are missing'];
        }

        // Check if patient exists
        $patient = $this->patient->getById($data['patient_id']);
        if (!$patient) {
            return ['success' => false, 'message' => 'Patient not found'];
        }

        $data['ordered_by'] = getCurrentUserId();
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }
        if (!isset($data['priority'])) {
            $data['priority'] = 'normal';
        }

        return $this->order->create($data);
    }

    /**
     * Get patient orders
     */
    public function getPatientOrders($patient_id) {
        return $this->order->getByPatientId($patient_id);
    }

    /**
     * Get pending orders
     */
    public function getPendingOrders() {
        return $this->order->getPendingOrders();
    }

    /**
     * Update order
     */
    public function updateOrder($order_id, $data) {
        return $this->order->update($order_id, $data);
    }

    /**
     * Cancel order
     */
    public function cancelOrder($order_id) {
        return $this->order->delete($order_id);
    }

    /**
     * Get statistics
     */
    public function getDashboardStats() {
        return [
            'total_patients' => $this->patient->getTotalCount(),
            'order_stats' => $this->order->getStatistics()
        ];
    }

    /**
     * Get patient with orders
     */
    public function getPatientWithOrders($patient_id) {
        return $this->patient->getPatientWithOrders($patient_id);
    }

    /**
     * Get all patients
     */
    public function getAllPatients($limit = 50, $offset = 0) {
        return $this->patient->getAll($limit, $offset);
    }
}
