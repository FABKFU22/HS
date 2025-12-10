<?php
/**
 * Reminder Model
 * Stores reminders for patients (follow-ups, notifications)
 */
class Reminder {
    private $conn;
    private $table = 'reminders';

    public function __construct($database) {
        $this->conn = $database;
    }

    public function create($patient_id, $remind_at, $message, $created_by = null) {
        $sql = "INSERT INTO {$this->table} (patient_id, remind_at, message, created_by) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return ['success' => false, 'message' => 'Prepare failed: ' . $this->conn->error];
        $stmt->bind_param('issi', $patient_id, $remind_at, $message, $created_by);
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Reminder created', 'reminder_id' => $this->conn->insert_id];
        }
        return ['success' => false, 'message' => $stmt->error];
    }

    public function getByPatientId($patient_id) {
        $sql = "SELECT r.*, p.full_name, p.mr_number FROM {$this->table} r JOIN patients p ON r.patient_id = p.patient_id WHERE r.patient_id = ? ORDER BY r.remind_at ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $patient_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getUpcoming($limit = 50) {
        $sql = "SELECT r.*, p.full_name, p.mr_number FROM {$this->table} r JOIN patients p ON r.patient_id = p.patient_id WHERE r.status = 'pending' AND r.remind_at >= NOW() ORDER BY r.remind_at ASC LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function delete($reminder_id) {
        $sql = "DELETE FROM {$this->table} WHERE reminder_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $reminder_id);
        if ($stmt->execute()) return ['success' => true];
        return ['success' => false, 'message' => $stmt->error];
    }

    public function markSent($reminder_id) {
        $sql = "UPDATE {$this->table} SET status = 'sent' WHERE reminder_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $reminder_id);
        return $stmt->execute();
    }
}
