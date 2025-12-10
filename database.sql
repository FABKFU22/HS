-- ============================================
-- ERMS Hospital System Database Schema
-- ============================================

-- Drop existing database if exists (for fresh setup)
DROP DATABASE IF EXISTS hospital_db;
CREATE DATABASE hospital_db;
USE hospital_db;

-- ============================================
-- 1. USERS TABLE (Reception, Pharmacist, Cashier)
-- ============================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('receptionist', 'pharmacist', 'cashier', 'admin') DEFAULT 'receptionist',
    full_name VARCHAR(150) NOT NULL,
    contact VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'
);

-- ============================================
-- 2. PATIENTS TABLE
-- ============================================
CREATE TABLE patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    mr_number VARCHAR(50) NOT NULL UNIQUE, -- Medical Record Number
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
    contact_number VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    zip_code VARCHAR(10),
    emergency_contact VARCHAR(150),
    emergency_phone VARCHAR(20),
    insurance_provider VARCHAR(100),
    insurance_number VARCHAR(50),
    blood_group VARCHAR(5),
    allergies TEXT,
    chronic_conditions TEXT,
    registered_by INT,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive', 'deceased') DEFAULT 'active',
    FOREIGN KEY (registered_by) REFERENCES users(user_id)
);

-- ============================================
-- 3. ORDERS TABLE (Medical Orders)
-- ============================================
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    order_type ENUM('medication', 'test', 'procedure', 'investigation') DEFAULT 'medication',
    order_description TEXT NOT NULL,
    ordered_by INT NOT NULL, -- Doctor/Receptionist ID
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    scheduled_date DATETIME,
    completed_date DATETIME,
    status ENUM('pending', 'in-progress', 'completed', 'cancelled', 'on-hold') DEFAULT 'pending',
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    notes TEXT,
    estimated_cost DECIMAL(10, 2),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
    FOREIGN KEY (ordered_by) REFERENCES users(user_id)
);

-- ============================================
-- 4. SUPPLIERS TABLE (Must be before inventory)
-- ============================================
CREATE TABLE suppliers (
    supplier_id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(150),
    contact_email VARCHAR(100),
    contact_phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    zip_code VARCHAR(10),
    payment_terms VARCHAR(100),
    rating DECIMAL(3, 2),
    status ENUM('active', 'inactive', 'blacklisted') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 5. INVENTORY TABLE (Pharmacy Drugs & Supplies)
-- ============================================
CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    item_code VARCHAR(50) NOT NULL UNIQUE,
    item_name VARCHAR(150) NOT NULL,
    item_type ENUM('drug', 'supply', 'equipment') DEFAULT 'drug',
    category VARCHAR(100),
    unit_of_measure VARCHAR(20), -- tablets, bottles, ml, etc.
    stock_level INT NOT NULL DEFAULT 0,
    minimum_stock INT DEFAULT 10,
    maximum_stock INT DEFAULT 500,
    unit_cost DECIMAL(10, 2) NOT NULL,
    supplier_id INT,
    manufacturer VARCHAR(150),
    batch_number VARCHAR(50),
    manufacturing_date DATE,
    expiry_date DATE NOT NULL,
    storage_location VARCHAR(100),
    added_by INT,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('in-stock', 'low-stock', 'out-of-stock', 'expired', 'damaged') DEFAULT 'in-stock',
    FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
    FOREIGN KEY (added_by) REFERENCES users(user_id)
);

-- ============================================
-- 6. DISPENSED_MEDICATIONS TABLE
-- ============================================
CREATE TABLE dispensed_medications (
    dispensed_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    patient_id INT NOT NULL,
    inventory_id INT NOT NULL,
    quantity_dispensed INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    total_cost DECIMAL(10, 2) GENERATED ALWAYS AS (quantity_dispensed * unit_price) STORED,
    dispensed_by INT NOT NULL, -- Pharmacist ID
    dispensed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expiry_date_of_item DATE,
    batch_number VARCHAR(50),
    notes TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
    FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id),
    FOREIGN KEY (dispensed_by) REFERENCES users(user_id)
);

-- ============================================
-- 7. TEMPERATURE_LOGS TABLE
-- ============================================
CREATE TABLE temperature_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    check_type ENUM('Room', 'Refrigerator', 'Freezer', 'Incubator') DEFAULT 'Room',
    temperature DECIMAL(5, 2) NOT NULL,
    logged_by INT,
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    location VARCHAR(100),
    status ENUM('normal', 'warning', 'critical') DEFAULT 'normal',
    notes TEXT,
    FOREIGN KEY (logged_by) REFERENCES users(user_id)
);

-- ============================================
-- 8. BILLING TABLE (Cashier Module)
-- ============================================
CREATE TABLE billing (
    bill_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    order_id INT,
    bill_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    billing_period_start DATE,
    billing_period_end DATE,
    subtotal DECIMAL(12, 2) DEFAULT 0,
    tax_percentage DECIMAL(5, 2) DEFAULT 0,
    tax_amount DECIMAL(12, 2) GENERATED ALWAYS AS (subtotal * tax_percentage / 100) STORED,
    discount_amount DECIMAL(12, 2) DEFAULT 0,
    total_amount DECIMAL(12, 2) GENERATED ALWAYS AS (subtotal + tax_amount - discount_amount) STORED,
    paid_amount DECIMAL(12, 2) DEFAULT 0,
    outstanding_amount DECIMAL(12, 2) GENERATED ALWAYS AS (total_amount - paid_amount) STORED,
    payment_method ENUM('cash', 'card', 'check', 'insurance', 'credit') DEFAULT 'cash',
    payment_status ENUM('unpaid', 'partial', 'paid', 'overdue') DEFAULT 'unpaid',
    bill_status ENUM('draft', 'generated', 'sent', 'paid', 'cancelled') DEFAULT 'draft',
    notes TEXT,
    created_by INT,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- ============================================
-- 9. BILLING_ITEMS TABLE (Line items in bills)
-- ============================================
CREATE TABLE billing_items (
    billing_item_id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id INT NOT NULL,
    item_description VARCHAR(200) NOT NULL,
    item_type ENUM('medication', 'test', 'procedure', 'bed_charge', 'consultation', 'other') DEFAULT 'other',
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10, 2) NOT NULL,
    total_price DECIMAL(12, 2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    FOREIGN KEY (bill_id) REFERENCES billing(bill_id) ON DELETE CASCADE
);

-- ============================================
-- 10. PAYMENTS TABLE
-- ============================================
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id INT NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(12, 2) NOT NULL,
    payment_method ENUM('cash', 'card', 'check', 'transfer', 'insurance') DEFAULT 'cash',
    reference_number VARCHAR(100),
    received_by INT, -- Cashier ID
    notes TEXT,
    receipt_number VARCHAR(100) UNIQUE,
    FOREIGN KEY (bill_id) REFERENCES billing(bill_id),
    FOREIGN KEY (received_by) REFERENCES users(user_id)
);

-- ============================================
-- 11. PATIENT_MEDICAL_HISTORY TABLE
-- ============================================
CREATE TABLE patient_medical_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    visit_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    symptoms TEXT,
    diagnosis TEXT,
    treatment_prescribed TEXT,
    test_results TEXT,
    notes TEXT,
    recorded_by INT,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

-- ============================================
-- 12. STOCK_MOVEMENTS TABLE (Inventory tracking)
-- ============================================
CREATE TABLE stock_movements (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    inventory_id INT NOT NULL,
    movement_type ENUM('inbound', 'outbound', 'adjustment', 'returned', 'damaged', 'expired') DEFAULT 'outbound',
    quantity INT NOT NULL,
    reference_id INT, -- Bill ID, Order ID, or Movement ID
    movement_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    recorded_by INT,
    reason TEXT,
    notes TEXT,
    FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

-- ============================================
-- 13. AUDITS TABLE (For logging all changes)
-- ============================================
CREATE TABLE audits (
    audit_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    table_name VARCHAR(100),
    record_id INT,
    old_values JSON,
    new_values JSON,
    action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
-- ============================================
-- INDEXES (For optimization)
-- ============================================
CREATE INDEX idx_patients_mr_number ON patients(mr_number);
CREATE INDEX idx_patients_full_name ON patients(full_name);
CREATE INDEX idx_orders_patient_id ON orders(patient_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_order_date ON orders(order_date);
CREATE INDEX idx_inventory_item_code ON inventory(item_code);
CREATE INDEX idx_inventory_expiry_date ON inventory(expiry_date);
CREATE INDEX idx_inventory_status ON inventory(status);
CREATE INDEX idx_dispensed_medications_patient_id ON dispensed_medications(patient_id);
CREATE INDEX idx_dispensed_medications_dispensed_at ON dispensed_medications(dispensed_at);
CREATE INDEX idx_billing_patient_id ON billing(patient_id);
CREATE INDEX idx_billing_bill_date ON billing(bill_date);
CREATE INDEX idx_billing_payment_status ON billing(payment_status);
CREATE INDEX idx_temperature_logs_logged_at ON temperature_logs(logged_at);
CREATE INDEX idx_temperature_logs_check_type ON temperature_logs(check_type);
CREATE INDEX idx_payments_payment_date ON payments(payment_date);

-- ============================================
-- SAMPLE DATA (For testing)
-- ============================================

-- Insert Users
INSERT INTO users (username, password, email, role, full_name, contact, status) VALUES
('admin', '$2y$10$admin123', 'admin@hospital.com', 'receptionist', 'Admin User', '555-0001', 'active'),
('pharma', '$2y$10$pharma123', 'pharma@hospital.com', 'pharmacist', 'John Pharmacist', '555-0002', 'active'),
('cashier1', '$2y$10$cashier123', 'cashier@hospital.com', 'cashier', 'Sarah Cashier', '555-0003', 'active'),
('doctor1', '$2y$10$doctor123', 'doctor@hospital.com', 'admin', 'Dr. Ahmed', '555-0004', 'active');

-- Insert Suppliers
INSERT INTO suppliers (supplier_name, contact_person, contact_email, contact_phone, city, status) VALUES
('ABC Pharma Ltd', 'Mr. Khan', 'contact@abcpharma.com', '555-1001', 'Karachi', 'active'),
('MediSupply Inc', 'Ms. Fatima', 'sales@medisupply.com', '555-1002', 'Lahore', 'active'),
('Global Drugs Co', 'Mr. Ali', 'info@globaldrugco.com', '555-1003', 'Islamabad', 'active');

-- Insert Sample Patients
INSERT INTO patients (mr_number, full_name, date_of_birth, gender, contact_number, city, registered_by, status) VALUES
('MR-2024-001', 'Ahmed Hassan', '1980-05-15', 'Male', '0300-1234567', 'Karachi', 1, 'active'),
('MR-2024-002', 'Fatima Khan', '1990-08-22', 'Female', '0321-9876543', 'Lahore', 1, 'active'),
('MR-2024-003', 'Hassan Ali', '1975-12-03', 'Male', '0345-5555555', 'Islamabad', 1, 'active');

-- Insert Sample Inventory
INSERT INTO inventory (item_code, item_name, item_type, category, unit_of_measure, stock_level, unit_cost, supplier_id, manufacturer, expiry_date, storage_location, added_by, status) VALUES
('INV-001', 'Paracetamol 500mg', 'drug', 'Analgesics', 'tablets', 500, 0.50, 1, 'ABC Pharma', '2026-12-31', 'Shelf-A1', 1, 'in-stock'),
('INV-002', 'Amoxicillin 250mg', 'drug', 'Antibiotics', 'capsules', 300, 1.20, 2, 'MediSupply', '2026-06-30', 'Shelf-B2', 1, 'in-stock'),
('INV-003', 'Insulin Injection', 'drug', 'Endocrinology', 'vials', 50, 15.00, 3, 'Global Drugs', '2025-09-15', 'Refrigerator-1', 1, 'in-stock'),
('INV-004', 'Bandages 2x2', 'supply', 'Medical Supplies', 'units', 200, 0.30, 1, 'ABC Pharma', '2025-12-31', 'Shelf-C3', 1, 'in-stock');

-- Insert Sample Orders
INSERT INTO orders (patient_id, order_type, order_description, ordered_by, scheduled_date, status, priority) VALUES
(1, 'medication', 'Paracetamol 500mg - 10 tablets', 1, NOW(), 'pending', 'normal'),
(2, 'test', 'Complete Blood Count', 1, NOW(), 'pending', 'urgent'),
(3, 'procedure', 'Dressing Change', 1, NOW(), 'completed', 'normal');

-- Insert Sample Billing
INSERT INTO billing (patient_id, order_id, subtotal, tax_percentage, discount_amount, payment_status, bill_status, created_by) VALUES
(1, 1, 100.00, 5.00, 0, 'unpaid', 'generated', 3),
(2, 2, 500.00, 5.00, 50.00, 'partial', 'sent', 3);

-- Insert Sample Billing Items
INSERT INTO billing_items (bill_id, item_description, item_type, quantity, unit_price) VALUES
(1, 'Paracetamol 500mg', 'medication', 1, 100.00),
(2, 'Blood Test', 'test', 1, 500.00);

-- ============================================
-- VIEWS (For easier querying)
-- ============================================

-- View: Patient with latest orders
CREATE VIEW v_patient_with_orders AS
SELECT 
    p.patient_id,
    p.mr_number,
    p.full_name,
    p.contact_number,
    COUNT(o.order_id) as total_orders,
    MAX(o.order_date) as last_order_date
FROM patients p
LEFT JOIN orders o ON p.patient_id = o.patient_id
GROUP BY p.patient_id, p.mr_number, p.full_name, p.contact_number;

-- View: Pending orders with patient details
CREATE VIEW v_pending_orders AS
SELECT 
    o.order_id,
    p.mr_number,
    p.full_name,
    o.order_description,
    o.priority,
    o.order_date,
    DATEDIFF(NOW(), o.order_date) as days_pending
FROM orders o
JOIN patients p ON o.patient_id = p.patient_id
WHERE o.status = 'pending'
ORDER BY o.priority DESC, o.order_date ASC;

-- View: Low stock items
CREATE VIEW v_low_stock_items AS
SELECT 
    inventory_id,
    item_code,
    item_name,
    stock_level,
    minimum_stock,
    (minimum_stock - stock_level) as shortage_amount,
    expiry_date
FROM inventory
WHERE stock_level <= minimum_stock
ORDER BY shortage_amount DESC;

-- View: Outstanding payments
CREATE VIEW v_outstanding_payments AS
SELECT 
    b.bill_id,
    p.mr_number,
    p.full_name,
    b.total_amount,
    b.paid_amount,
    b.outstanding_amount,
    b.bill_date,
    DATEDIFF(NOW(), b.bill_date) as days_outstanding
FROM billing b
JOIN patients p ON b.patient_id = p.patient_id
WHERE b.payment_status IN ('unpaid', 'partial', 'overdue')
ORDER BY b.bill_date ASC;

-- View: Pharmacy revenue by day
CREATE VIEW v_pharmacy_revenue_daily AS
SELECT 
    DATE(dm.dispensed_at) as dispensed_date,
    COUNT(dm.dispensed_id) as items_dispensed,
    SUM(dm.total_cost) as daily_revenue
FROM dispensed_medications dm
GROUP BY DATE(dm.dispensed_at)
ORDER BY dispensed_date DESC;
