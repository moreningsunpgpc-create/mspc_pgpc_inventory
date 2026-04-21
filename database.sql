-- Inventory System Database Schema
-- MySQL 8.0

CREATE DATABASE IF NOT EXISTS `inventory_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `inventory_system`;

-- Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(255) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin', 'Staff') NOT NULL DEFAULT 'Staff',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Companies Table
CREATE TABLE IF NOT EXISTS `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_code` VARCHAR(20) UNIQUE NOT NULL,
  `company_name` VARCHAR(100) NOT NULL,
  `address` TEXT,
  `contact_person` VARCHAR(100),
  `contact_number` VARCHAR(20),
  `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_company_code` (`company_code`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products Table
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` VARCHAR(50) UNIQUE NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100),
  `stock` INT DEFAULT 0,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `reorder_level` INT DEFAULT 0,
  `reorder_qty` INT DEFAULT 0,
  `supplier` VARCHAR(255),
  `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_product_id` (`product_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock Movements Table
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaction_id` VARCHAR(50) UNIQUE NOT NULL,
  `product_id` VARCHAR(50) NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `type` ENUM('STOCK IN', 'STOCK OUT') NOT NULL,
  `quantity` INT NOT NULL,
  `remarks` TEXT,
  `performed_by` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_product_id` (`product_id`),
  INDEX `idx_transaction_id` (`transaction_id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_created_at` (`created_at`),
  FOREIGN KEY (`product_id`) REFERENCES `products`(`product_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Table
CREATE TABLE IF NOT EXISTS `sales` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sale_id` VARCHAR(50) UNIQUE NOT NULL,
  `company_id` INT NOT NULL,
  `customer_name` VARCHAR(255) NOT NULL,
  `payment_method` ENUM('Cash', 'GCash', 'Bank Transfer') NOT NULL,
  `reference_number` VARCHAR(100),
  `amount_paid` DECIMAL(10,2) NOT NULL,
  `payment_terms` ENUM('Full Payment', 'Cash', 'Partial Payment', 'Credit Terms') NOT NULL,
  `due_date` DATE NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `vat_percent` DECIMAL(5,2) DEFAULT 0,
  `vat_amount` DECIMAL(10,2) DEFAULT 0,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `balance` DECIMAL(10,2) DEFAULT 0,
  `dr_number` VARCHAR(50) UNIQUE NOT NULL,
  `sold_by` VARCHAR(255) NOT NULL,
  `status` ENUM('Completed', 'Cancelled') DEFAULT 'Completed',
  `cancellation_reason` TEXT,
  `cancelled_by` VARCHAR(255),
  `cancelled_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_sale_id` (`sale_id`),
  INDEX `idx_company_id` (`company_id`),
  INDEX `idx_dr_number` (`dr_number`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_status` (`status`),
  INDEX `idx_payment_method` (`payment_method`),
  INDEX `idx_payment_terms` (`payment_terms`),
  INDEX `idx_due_date` (`due_date`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sale Items Table
CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sale_id` VARCHAR(50) NOT NULL,
  `product_id` VARCHAR(50) NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sale_id` (`sale_id`),
  INDEX `idx_product_id` (`product_id`),
  FOREIGN KEY (`sale_id`) REFERENCES `sales`(`sale_id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`product_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity Log Table
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user` VARCHAR(255) NOT NULL,
  `action_type` VARCHAR(50) NOT NULL,
  `item_id` VARCHAR(50),
  `item_name` VARCHAR(255),
  `quantity` INT,
  `details` TEXT,
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user`),
  INDEX `idx_action_type` (`action_type`),
  INDEX `idx_timestamp` (`timestamp`),
  INDEX `idx_item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (CHANGE THIS PASSWORD IMMEDIATELY)
-- Username: admin, Password: admin123
-- NOTE: Create your own admin account and delete this default one for security
INSERT INTO `users` (`username`, `password`, `full_name`, `role`) 
VALUES ('admin', '$2y$10$dXJ3SVNLVEt6YkgyOElVLuYt7TTSQ2/PmwJ0lltQe7slxjAQK66/K', 'System Administrator', 'Admin')
ON DUPLICATE KEY UPDATE `username` = `username`;

-- Insert companies
INSERT INTO `companies` (`company_code`, `company_name`, `address`, `contact_person`, `contact_number`, `status`) VALUES
('PGPC', 'Philgreen Plastics Corp.', '107 Marcos Alvarez Ave., Talon I, Las Pinas City', 'Admin', '(02) 123-4567', 'Active'),
('MSPC', 'More-ning Sun Packaging Corp.', 'San Pablo City, Laguna', 'Admin', '(02) 987-6543', 'Active')
ON DUPLICATE KEY UPDATE `company_code` = `company_code`;

-- Insert sample products
INSERT INTO `products` (`product_id`, `name`, `category`, `stock`, `unit_price`, `reorder_level`, `reorder_qty`, `supplier`, `status`) VALUES
('PRD0001', 'Laptop Computer', 'Electronics', 5, 45000.00, 2, 3, 'Tech Supplies Co', 'Active'),
('PRD0002', 'Wireless Mouse', 'Electronics', 25, 850.00, 10, 15, 'Tech Supplies Co', 'Active'),
('PRD0003', 'USB-C Cable', 'Accessories', 50, 250.00, 20, 30, 'Cable Imports Ltd', 'Active'),
('PRD0004', 'Monitor Stand', 'Furniture', 8, 1200.00, 3, 5, 'Office Furniture Inc', 'Active'),
('PRD0005', 'Keyboard Mechanical', 'Electronics', 12, 2500.00, 5, 8, 'Tech Supplies Co', 'Active');
