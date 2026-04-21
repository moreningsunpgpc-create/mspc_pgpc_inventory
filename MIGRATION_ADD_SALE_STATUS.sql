-- Migration: Add Sale Status & Cancellation Tracking
-- This migration adds support for sale cancellations with refund tracking
-- Run this if your sales table doesn't have the status columns yet

USE `inventory_system`;

-- Add status column to sales table (if not exists)
ALTER TABLE `sales` 
ADD COLUMN IF NOT EXISTS `status` ENUM('Completed', 'Cancelled') DEFAULT 'Completed' AFTER `sold_by`,
ADD COLUMN IF NOT EXISTS `cancellation_reason` TEXT AFTER `status`,
ADD COLUMN IF NOT EXISTS `cancelled_by` VARCHAR(255) AFTER `cancellation_reason`,
ADD COLUMN IF NOT EXISTS `cancelled_at` TIMESTAMP NULL AFTER `cancelled_by`,
ADD INDEX IF NOT EXISTS `idx_status` (`status`);

-- Verify the changes
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'sales' AND TABLE_SCHEMA = 'inventory_system'
ORDER BY ORDINAL_POSITION;
