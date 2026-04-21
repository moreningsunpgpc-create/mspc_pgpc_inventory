-- Inventory System - Users Table Setup
-- Use this file to add the users table and default admin account to an existing database
-- Command: mysql -u root inventory_system < setup_users.sql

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

-- Insert default admin user (CHANGE THIS PASSWORD IMMEDIATELY)
-- Username: admin, Password: admin123
-- NOTE: Create your own admin account and delete this default one for security
INSERT INTO `users` (`username`, `password`, `full_name`, `role`) 
VALUES ('admin', '$2y$10$dXJ3SVNLVEt6YkgyOElVLuYt7TTSQ2/PmwJ0lltQe7slxjAQK66/K', 'System Administrator', 'Admin')
ON DUPLICATE KEY UPDATE `username` = `username`;
