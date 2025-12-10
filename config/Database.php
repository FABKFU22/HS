<?php
/**
 * Database Configuration & Connection Class
 * Handles all database operations with proper error handling
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'hospital_db';
    private $db_user = 'root';
    private $db_pass = '';
    private $conn;

    /**
     * Connect to the database
     */
    public function connect() {
        $this->conn = new mysqli(
            $this->host, 
            $this->db_user, 
            $this->db_pass, 
            $this->db_name
        );

        if ($this->conn->connect_error) {
            die("Connection Failed: " . $this->conn->connect_error);
        }

        // Set charset to UTF8
        $this->conn->set_charset("utf8mb4");
        
        return $this->conn;
    }

    /**
     * Get the connection object
     */
    public function getConnection() {
        if (!$this->conn) {
            $this->connect();
        }
        return $this->conn;
    }

    /**
     * Prepare a statement
     */
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }

    /**
     * Execute a query
     */
    public function query($sql) {
        return $this->conn->query($sql);
    }

    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->conn->insert_id;
    }

    /**
     * Escape string for security
     */
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }

    /**
     * Close connection
     */
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $this->conn->begin_transaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        $this->conn->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->conn->rollback();
    }
}
