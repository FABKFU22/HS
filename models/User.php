<?php
/**
 * User Model
 * Handles all user-related database operations
 */

class User {
    private $conn;
    private $table = 'users';

    public function __construct($database) {
        $this->conn = $database;
    }

    /**
     * Create a new user
     */
    public function create($username, $password, $email, $role, $full_name, $contact = null) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        $sql = "INSERT INTO {$this->table} 
                (username, password, email, role, full_name, contact) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed: ' . $this->conn->error];
        }

        $stmt->bind_param("ssssss", $username, $hashed_password, $email, $role, $full_name, $contact);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'User created successfully', 'user_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Login user
     */
    public function login($username, $password) {
        $sql = "SELECT user_id, username, email, password, role, full_name, status 
                FROM {$this->table} 
                WHERE username = ? AND status = 'active'";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Prepare failed'];
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                unset($user['password']); // Remove password from result
                return ['success' => true, 'user' => $user];
            } else {
                return ['success' => false, 'message' => 'Invalid password'];
            }
        } else {
            return ['success' => false, 'message' => 'User not found'];
        }
    }

    /**
     * Get user by ID
     */
    public function getUserById($user_id) {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get all users
     */
    public function getAllUsers($role = null) {
        $sql = "SELECT * FROM {$this->table}";
        
        if ($role) {
            $sql .= " WHERE role = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $role);
        } else {
            $stmt = $this->conn->prepare($sql);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Update user
     */
    public function update($user_id, $data) {
        $fields = [];
        $values = [];
        $types = "";

        foreach ($data as $key => $value) {
            if ($key !== 'user_id') {
                $fields[] = "$key = ?";
                $values[] = $value;
                $types .= "s";
            }
        }

        if (empty($fields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }

        $sql = "UPDATE {$this->table} SET " . implode(", ", $fields) . " WHERE user_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $values[] = $user_id;
        $types .= "i";
        
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'User updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Delete user
     */
    public function delete($user_id) {
        $sql = "DELETE FROM {$this->table} WHERE user_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'User deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }

    /**
     * Check if username exists
     */
    public function usernameExists($username) {
        $sql = "SELECT user_id FROM {$this->table} WHERE username = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Change password
     */
    public function changePassword($user_id, $new_password) {
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        
        $sql = "UPDATE {$this->table} SET password = ? WHERE user_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    }
}
