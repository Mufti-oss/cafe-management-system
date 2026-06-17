-- ============================================
-- SQL Update Database: Customer Ordering System
-- Cafe POS System
-- ============================================

USE cafe_pos;

-- Add table_number and order_code to orders table
ALTER TABLE orders ADD COLUMN IF NOT EXISTS table_number VARCHAR(50) DEFAULT NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS order_code VARCHAR(50) DEFAULT NULL;

-- Add qr_code to tables table
ALTER TABLE tables ADD COLUMN IF NOT EXISTS qr_code TEXT DEFAULT NULL;

-- Insert Tea Category if it doesn't exist
INSERT IGNORE INTO categories (name, slug, description, icon) VALUES 
('Tea', 'tea', 'Minuman teh berkualitas hangat dan dingin', 'fa-glass-water');
