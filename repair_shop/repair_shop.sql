-- Create Database
CREATE DATABASE IF NOT EXISTS repair_shop;
USE repair_shop;

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Invoices Table
CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    service VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    price_per_unit DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    invoice_date DATE NOT NULL
);

-- Insert default admin account (password: admin123)
INSERT INTO admin_users (username, password, full_name, email) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@darenrepair.com');

-- Sample data for testing
INSERT INTO invoices (invoice_number, full_name, service, quantity, price_per_unit, total_amount, payment_method, comments, invoice_date) 
VALUES 
('INV-2025-001', 'Juan Dela Cruz', 'Board Repair - ₱3500', 1, 3500.00, 3500.00, 'Cash', 'Laptop motherboard repair', '2025-01-05'),
('INV-2025-002', 'Maria Santos', 'Screen Replacement - ₱2500', 2, 2500.00, 5000.00, 'GCash', 'Two laptop screens', '2025-01-05'),
('INV-2025-003', 'Pedro Reyes', 'Data Recovery - ₱1000', 1, 1000.00, 1000.00, 'Credit Card', 'Hard drive recovery', '2025-01-04'),
('INV-2025-004', 'Ana Garcia', 'Hardware Upgrade - ₱500', 3, 500.00, 1500.00, 'Cash', 'RAM upgrade for 3 PCs', '2025-01-03');