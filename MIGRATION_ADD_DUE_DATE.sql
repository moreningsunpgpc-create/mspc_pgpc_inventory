-- ============================================
-- Migration: Add Due Date to Sales
-- Purpose: Support Credit Terms payment tracking
-- ============================================

-- Add due_date column to sales table if it doesn't exist
ALTER TABLE sales ADD COLUMN IF NOT EXISTS due_date DATE NULL AFTER payment_terms;

-- Create index on due_date for faster filtering
CREATE INDEX IF NOT EXISTS idx_due_date ON sales(due_date);

-- Optional: Create index on payment_terms for faster filtering
CREATE INDEX IF NOT EXISTS idx_payment_terms ON sales(payment_terms);
