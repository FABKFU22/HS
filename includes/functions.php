<?php
/**
 * Helper Functions for the Hospital Management System
 */

// Security: Hash password using bcrypt
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

// Security: Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Redirect to a page
function redirect($location) {
    header("Location: " . $location);
    exit();
}

// Display error message
function showError($message) {
    return "<div class='alert alert-danger'>" . htmlspecialchars($message) . "</div>";
}

// Display success message
function showSuccess($message) {
    return "<div class='alert alert-success'>" . htmlspecialchars($message) . "</div>";
}

// Display info message
function showInfo($message) {
    return "<div class='alert alert-info'>" . htmlspecialchars($message) . "</div>";
}

// Display warning message
function showWarning($message) {
    return "<div class='alert alert-warning'>" . htmlspecialchars($message) . "</div>";
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Check user role
function hasRole($role) {
    if (!isLoggedIn()) return false;
    if (is_array($role)) {
        return in_array($_SESSION['role'], $role);
    }
    return $_SESSION['role'] === $role;
}

// Get current logged-in user ID
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

// Get current logged-in user role
function getCurrentUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

// Sanitize input
function sanitize($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input);
    return $input;
}

// Format currency
function formatCurrency($amount) {
    return number_format($amount, 2, '.', ',');
}

// Format date
function formatDate($date) {
    return date('d-m-Y', strtotime($date));
}

// Format datetime
function formatDateTime($datetime) {
    return date('d-m-Y H:i:s', strtotime($datetime));
}

// Generate unique ID
function generateUniqueId($prefix = '') {
    return $prefix . '-' . strtoupper(bin2hex(random_bytes(6)));
}

// Check if string is empty
function isEmpty($string) {
    return empty(trim($string));
}

// Check if email is valid
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Check if phone is valid (basic validation)
function isValidPhone($phone) {
    return preg_match('/^[0-9\-\+\s\(\)]{7,}$/', $phone);
}

// Log activity to audits table
function logActivity($user_id, $action, $table_name, $record_id, $old_values = null, $new_values = null) {
    global $conn;
    
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $old_values_json = $old_values ? json_encode($old_values) : null;
    $new_values_json = $new_values ? json_encode($new_values) : null;
    
    $sql = "INSERT INTO audits (user_id, action, table_name, record_id, old_values, new_values, ip_address) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("issisis", $user_id, $action, $table_name, $record_id, $old_values_json, $new_values_json, $ip_address);
        $stmt->execute();
        $stmt->close();
    }
}

// Calculate age from DOB
function calculateAge($dob) {
    $birthDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;
    return $age;
}

// Check if item is expired
function isExpired($expiry_date) {
    return strtotime($expiry_date) < time();
}

// Get stock status
function getStockStatus($current_stock, $minimum_stock) {
    if ($current_stock <= 0) {
        return 'Out of Stock';
    } elseif ($current_stock <= $minimum_stock) {
        return 'Low Stock';
    } else {
        return 'In Stock';
    }
}

// Convert JSON to array safely
function jsonToArray($json) {
    if (empty($json)) return [];
    $decoded = json_decode($json, true);
    return $decoded !== null ? $decoded : [];
}

// Get initials from name
function getInitials($name) {
    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    return substr($initials, 0, 2);
}
