-- Add VAT support to sales table
-- Run this migration if you're adding VAT functionality to an existing database

ALTER TABLE `sales` 
ADD COLUMN `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `amount_paid`,
ADD COLUMN `vat_percent` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `subtotal`,
ADD COLUMN `vat_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `vat_percent`;

-- Update existing sales records: set subtotal = total_amount (since they didn't have VAT before)
UPDATE `sales` SET `subtotal` = `total_amount` WHERE `subtotal` = 0;

-- Display success message
SELECT 'VAT columns added successfully!' AS migration_status;
