-- =============================================
-- VIRTUAL TAX CONSULTANTS - COMPLETE DATABASE SCHEMA
-- Version: 2.0
-- Last Updated: 2026-02-25
-- =============================================
-- This is the SINGLE, COMPLETE database schema for the VTA booking system
-- 
-- IMPORTANT: For cPanel/Shared Hosting:
-- 1. Create database 'vta_bookings' in cPanel first
-- 2. Then import this file via phpMyAdmin
-- 3. Or manually select the database before running
-- =============================================

-- Use existing database (comment out if importing via phpMyAdmin)
-- USE vta_bookings;

-- =============================================
-- TABLE 1: bookings
-- Stores all client bookings with payment tracking
-- =============================================
DROP TABLE IF EXISTS bookings;
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(50) UNIQUE NOT NULL COMMENT 'Unique booking reference (e.g., VTA20260225ABCD)',
    name VARCHAR(255) NOT NULL COMMENT 'Client full name',
    phone VARCHAR(20) NOT NULL COMMENT 'Client phone number (M-Pesa registered)',
    email VARCHAR(255) NOT NULL COMMENT 'Client email address',
    service_type VARCHAR(50) NOT NULL COMMENT 'Service key (links to services table)',
    amount DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Total service price',
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Amount paid by client',
    balance DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Remaining balance',
    booking_date DATE NOT NULL COMMENT 'Scheduled appointment date',
    booking_time TIME NOT NULL COMMENT 'Scheduled appointment time',
    notes TEXT COMMENT 'Additional notes from client',
    document_path VARCHAR(500) COMMENT 'Path to uploaded document',
    status ENUM('pending_payment', 'pending_confirmation', 'completed', 'partial_payment', 'cancelled') DEFAULT 'pending_payment' COMMENT 'Booking status',
    checkout_request_id VARCHAR(100) COMMENT 'M-Pesa STK Push checkout request ID',
    mpesa_receipt VARCHAR(100) COMMENT 'M-Pesa transaction receipt number',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Booking creation timestamp',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
    
    INDEX idx_booking_ref (booking_ref),
    INDEX idx_phone (phone),
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_checkout_request (checkout_request_id),
    INDEX idx_created_at (created_at),
    INDEX idx_service_type (service_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Client bookings with payment tracking';

-- =============================================
-- TABLE 2: admin_users
-- Admin user accounts for dashboard access
-- =============================================
DROP TABLE IF EXISTS admin_users;
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL COMMENT 'Admin username for login',
    password VARCHAR(255) NOT NULL COMMENT 'Hashed password (bcrypt)',
    email VARCHAR(255) COMMENT 'Admin email address',
    full_name VARCHAR(255) COMMENT 'Admin full name',
    role ENUM('admin', 'super_admin') DEFAULT 'admin' COMMENT 'Admin role/permissions',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'Account active status',
    last_login TIMESTAMP NULL COMMENT 'Last login timestamp',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Account creation timestamp',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
    
    INDEX idx_username (username),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Admin user accounts';

-- =============================================
-- TABLE 3: mpesa_transactions
-- Complete M-Pesa transaction log
-- =============================================
DROP TABLE IF EXISTS mpesa_transactions;
CREATE TABLE mpesa_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(50) COMMENT 'Reference to booking',
    checkout_request_id VARCHAR(100) COMMENT 'M-Pesa checkout request ID',
    merchant_request_id VARCHAR(100) COMMENT 'M-Pesa merchant request ID',
    phone_number VARCHAR(20) COMMENT 'Phone number used for payment',
    amount DECIMAL(10,2) COMMENT 'Transaction amount',
    mpesa_receipt VARCHAR(100) COMMENT 'M-Pesa receipt number',
    transaction_date TIMESTAMP NULL COMMENT 'M-Pesa transaction timestamp',
    result_code INT COMMENT 'M-Pesa result code (0 = success)',
    result_desc TEXT COMMENT 'M-Pesa result description',
    callback_data TEXT COMMENT 'Full callback JSON data',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',
    
    INDEX idx_booking_ref (booking_ref),
    INDEX idx_checkout_request (checkout_request_id),
    INDEX idx_mpesa_receipt (mpesa_receipt),
    INDEX idx_phone_number (phone_number),
    INDEX idx_transaction_date (transaction_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='M-Pesa transaction log';

-- =============================================
-- TABLE 4: services
-- Service catalog with pricing
-- =============================================
DROP TABLE IF EXISTS services;
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_key VARCHAR(50) UNIQUE NOT NULL COMMENT 'Unique service identifier',
    service_name VARCHAR(255) NOT NULL COMMENT 'Service display name',
    description TEXT COMMENT 'Service description',
    icon VARCHAR(50) DEFAULT 'fas fa-briefcase' COMMENT 'FontAwesome icon class',
    price DECIMAL(10,2) DEFAULT 0 COMMENT 'Service price (0 for custom quote)',
    price_label VARCHAR(100) DEFAULT 'Custom Quote' COMMENT 'Price display label',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'Service active status',
    display_order INT DEFAULT 0 COMMENT 'Display order on website',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Service creation timestamp',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
    
    INDEX idx_service_key (service_key),
    INDEX idx_is_active (is_active),
    INDEX idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Service catalog';

-- =============================================
-- TABLE 5: settings
-- System-wide configuration settings
-- =============================================
DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL COMMENT 'Setting identifier',
    setting_value TEXT COMMENT 'Setting value',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Setting creation timestamp',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
    
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System configuration settings';

-- =============================================
-- Add foreign key constraint after tables are created
-- =============================================
ALTER TABLE mpesa_transactions 
ADD CONSTRAINT fk_mpesa_booking 
FOREIGN KEY (booking_ref) REFERENCES bookings(booking_ref) ON DELETE SET NULL;

-- =============================================
-- VIEW: booking_stats
-- Dashboard statistics view
-- =============================================
DROP VIEW IF EXISTS booking_stats;
CREATE VIEW booking_stats AS
SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
    SUM(CASE WHEN status IN ('pending_payment', 'pending_confirmation', 'partial_payment') THEN 1 ELSE 0 END) as pending_bookings,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
    SUM(CASE WHEN status = 'completed' THEN amount_paid ELSE 0 END) as total_revenue,
    SUM(CASE WHEN status = 'completed' AND DATE(created_at) = CURDATE() THEN amount_paid ELSE 0 END) as today_revenue,
    SUM(balance) as total_outstanding_balance
FROM bookings;

-- =============================================
-- DEFAULT DATA: Admin User
-- =============================================
-- Default admin user (username: admin, password: VTA@2024!)
-- IMPORTANT: Change password after first login
INSERT INTO admin_users (username, password, email, full_name, role) 
VALUES (
    'admin', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'vta4virtualtaxconsultant@gmail.com',
    'VTA Administrator',
    'super_admin'
);

-- =============================================
-- DEFAULT DATA: Services
-- =============================================
INSERT INTO services (service_key, service_name, description, icon, price, price_label, is_active, display_order) VALUES
('discovery', '15-min Discovery Call', 'Initial consultation to discuss your tax needs and requirements', 'fas fa-clock', 500.00, 'KES 500', 1, 1),
('consultation', 'Tax Consultation', 'Personal and corporate tax planning, compliance, and advisory services', 'fas fa-calculator', 3000.00, 'From KES 3,000', 1, 2),
('transactional', 'Transactional Advisory', 'M&A support, due diligence, and transaction structuring services', 'fas fa-handshake', 0.00, 'Custom Quote', 1, 3),
('brs', 'BRS Services', 'Business Registration Services - company registration and compliance', 'fas fa-file-signature', 5000.00, 'From KES 5,000', 1, 4);

-- =============================================
-- DEFAULT DATA: Settings
-- =============================================
INSERT INTO settings (setting_key, setting_value) VALUES
-- Business Information
('business_name', 'Virtual Tax Consultants'),
('business_phone', '254117179045'),
('business_email', 'vta4virtualtaxconsultant@gmail.com'),
('till_number', '9584614'),

-- Homepage Content
('hero_title', 'Expert Tax Consultation in Kenya'),
('hero_subtitle', 'Professional tax advisory, transactional services, and BRS solutions tailored for your business'),

-- Statistics
('stat_clients', '100+'),
('stat_clients_label', 'Happy Clients'),
('stat_cert', 'CPA-K'),
('stat_cert_label', 'Certified Professionals'),
('stat_support', '24/7'),
('stat_support_label', 'Support Available'),

-- Legacy pricing (kept for backward compatibility)
('discovery_call_price', '500'),
('consultation_price', '3000');

-- =============================================
-- COMPLETION MESSAGE
-- =============================================
SELECT '✅ Database setup completed successfully!' as Status;
SELECT 'Tables: bookings, admin_users, mpesa_transactions, services, settings' as Tables;
SELECT 'Admin: username=admin, password=VTA@2024!' as Credentials;
SELECT 'Next: Change admin password & configure M-Pesa in config.php' as NextSteps;

-- =============================================
-- SCHEMA SUMMARY
-- =============================================
-- Tables Created:
-- 1. bookings          - Client bookings with partial payment support
-- 2. admin_users       - Admin authentication
-- 3. mpesa_transactions - M-Pesa payment log
-- 4. services          - Service catalog
-- 5. settings          - System configuration
--
-- Views Created:
-- 1. booking_stats     - Dashboard statistics
--
-- Features:
-- ✅ Partial payment support
-- ✅ Document uploads
-- ✅ M-Pesa integration
-- ✅ Service management
-- ✅ Admin dashboard
-- ✅ Receipt generation
-- ✅ Transaction logging
-- =============================================
