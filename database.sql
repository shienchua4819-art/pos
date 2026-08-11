-- =====================================================================
-- Supermarket POS System - Database Schema
-- Charset: utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pos_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_system;

-- ---------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    role ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- products
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barcode VARCHAR(64) NOT NULL UNIQUE,
    sku VARCHAR(64) DEFAULT NULL,
    product_name VARCHAR(150) NOT NULL,
    category VARCHAR(80) DEFAULT NULL,
    brand VARCHAR(80) DEFAULT NULL,
    selling_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    unit VARCHAR(30) DEFAULT 'pcs',
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- transactions
-- ---------------------------------------------------------------------
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_no VARCHAR(40) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0,
    tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method VARCHAR(30) NOT NULL,
    cash_received DECIMAL(10,2) DEFAULT NULL,
    change_amount DECIMAL(10,2) DEFAULT NULL,
    status ENUM('completed','cancelled') NOT NULL DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trans_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- transaction_items
-- ---------------------------------------------------------------------
CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_item_trans FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- hold_orders
-- ---------------------------------------------------------------------
CREATE TABLE hold_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hold_name VARCHAR(100) DEFAULT NULL,
    cart_data JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hold_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- cash_drawer_logs
-- ---------------------------------------------------------------------
CREATE TABLE cash_drawer_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_id INT DEFAULT NULL,
    action_type VARCHAR(30) NOT NULL DEFAULT 'open',
    method ENUM('AUTO','MANUAL') NOT NULL DEFAULT 'AUTO',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_drawer_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- audit_logs
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(80) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- settings (key/value store for system settings, section 2.3)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
('store_name', 'My Supermarket'),
('tax_rate', '6'),
('receipt_footer', 'Thank you for shopping with us!'),
('cash_drawer_auto_open', '1'),
('cash_drawer_manual_allowed', '1'),
('drawer_cooldown_seconds', '5'),
('cashier_discount_limit_percent', '10'),
('printer_name', 'ESC/POS Thermal Printer');

-- ---------------------------------------------------------------------
-- Seed users
-- Default passwords: admin / admin123, cashier1 / cashier123
-- (hashes generated with PHP password_hash, bcrypt)
-- ---------------------------------------------------------------------
INSERT INTO users (username, password, full_name, role, status) VALUES
('admin', '$2b$10$iRhmFckTTHK4CH59uFpazuiCop/ajNDf2pKA3jQGUSakiG0/llE1a', 'System Administrator', 'admin', 'active'),
('cashier1', '$2b$10$/pzkPNxTnHC9NntSVRiGJuAVTBdXlPifQ5MXRkOa29VuJZ9HJMKTu', 'Cashier One', 'cashier', 'active');

-- ---------------------------------------------------------------------
-- Sample products
-- ---------------------------------------------------------------------
INSERT INTO products (barcode, sku, product_name, category, brand, selling_price, cost_price, unit, status) VALUES
('8991002100019', 'SKU001', 'Mineral Water 500ml', 'Beverages', 'AquaFresh', 1.50, 0.90, 'bottle', 'active'),
('8991002100026', 'SKU002', 'White Bread 400g', 'Bakery', 'Gardenia', 4.20, 2.80, 'pack', 'active'),
('8991002100033', 'SKU003', 'Instant Noodles', 'Grocery', 'Maggi', 1.20, 0.75, 'pack', 'active'),
('8991002100040', 'SKU004', 'Fresh Milk 1L', 'Dairy', 'Dutch Lady', 7.50, 5.20, 'carton', 'active'),
('8991002100057', 'SKU005', 'Cooking Oil 1L', 'Grocery', 'Buruh', 8.90, 6.50, 'bottle', 'active');
