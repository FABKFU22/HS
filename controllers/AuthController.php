<?php
/**
 * Authentication Controller
 * Handles login, logout, and session management
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../includes/functions.php';

class AuthController {
    private $database;
    private $user;

    public function __construct() {
        $db = new Database();
        $this->database = $db->getConnection();
        $this->user = new User($this->database);
    }

    /**
     * Login user
     */
    public function login($username, $password) {
        // Validation
        if (isEmpty($username) || isEmpty($password)) {
            return ['success' => false, 'message' => 'Username and password are required'];
        }

        $result = $this->user->login($username, $password);

        if ($result['success']) {
            $user = $result['user'];
            
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['login_time'] = time();

            // Log the login activity
            logActivity($user['user_id'], 'LOGIN', 'users', $user['user_id']);

            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => $user
            ];
        }

        return $result;
    }

    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            
            // Log the logout activity
            logActivity($user_id, 'LOGOUT', 'users', $user_id);
            
            // Destroy session
            session_destroy();
            
            return ['success' => true, 'message' => 'Logout successful'];
        }

        return ['success' => false, 'message' => 'No active session'];
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isLoggedIn();
    }

    /**
     * Check session timeout
     */
    public function checkSessionTimeout($timeout = 1800) {
        if (!isLoggedIn()) {
            return false;
        }

        $current_time = time();
        $login_time = $_SESSION['login_time'];

        if ($current_time - $login_time > $timeout) {
            $this->logout();
            return false;
        }

        // Update last activity time
        $_SESSION['login_time'] = $current_time;
        return true;
    }

    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!isLoggedIn()) {
            return null;
        }

        return [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'full_name' => $_SESSION['full_name']
        ];
    }

    /**
     * Change password
     */
    public function changePassword($user_id, $old_password, $new_password, $confirm_password) {
        // Validation
        if (isEmpty($old_password) || isEmpty($new_password) || isEmpty($confirm_password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if ($new_password !== $confirm_password) {
            return ['success' => false, 'message' => 'New passwords do not match'];
        }

        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        // Get user
        $user = $this->user->getUserById($user_id);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // Verify old password
        if (!password_verify($old_password, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }

        return $this->user->changePassword($user_id, $new_password);
    }

    /**
     * Register new user (admin only)
     */
    public function registerUser($username, $password, $email, $role, $full_name, $contact = null) {
        // Check authorization
        if (!hasRole('admin')) {
            return ['success' => false, 'message' => 'Unauthorized'];
        }

        // Validation
        if (isEmpty($username) || isEmpty($password) || isEmpty($email) || isEmpty($role) || isEmpty($full_name)) {
            return ['success' => false, 'message' => 'Required fields are missing'];
        }

        if (!isValidEmail($email)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        if ($this->user->usernameExists($username)) {
            return ['success' => false, 'message' => 'Username already exists'];
        }

        return $this->user->create($username, $password, $email, $role, $full_name, $contact);
    }
}
