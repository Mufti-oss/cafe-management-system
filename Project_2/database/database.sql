-- ============================================
-- CAFE POS SYSTEM - Database Schema
-- Kopi Nusantara Cafe
-- ============================================

CREATE DATABASE IF NOT EXISTS cafe_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_pos;

-- ============================================
-- TABLE: categories
-- ============================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    icon VARCHAR(50) DEFAULT 'fa-tag',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: users
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
    avatar VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: products
-- ============================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    barcode VARCHAR(50) UNIQUE,
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================
-- TABLE: tables (meja cafe)
-- ============================================
CREATE TABLE tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number VARCHAR(10) NOT NULL UNIQUE,
    capacity INT DEFAULT 4,
    status ENUM('kosong', 'terisi', 'reserved') DEFAULT 'kosong',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: orders
-- ============================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    table_id INT NULL,
    customer_name VARCHAR(100) DEFAULT 'Guest',
    order_type ENUM('dine_in', 'take_away', 'delivery') DEFAULT 'dine_in',
    status ENUM('menunggu_pembayaran','dibayar','sedang_diproses','sedang_dibuat','siap_diambil','selesai','dibatalkan') DEFAULT 'menunggu_pembayaran',
    subtotal DECIMAL(12,2) DEFAULT 0,
    tax DECIMAL(12,2) DEFAULT 0,
    service_charge DECIMAL(12,2) DEFAULT 0,
    discount DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================
-- TABLE: order_details
-- ============================================
CREATE TABLE order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================
-- TABLE: payments
-- ============================================
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    payment_method ENUM('cash','qris','debit','kredit','e_wallet') NOT NULL,
    amount_paid DECIMAL(12,2) NOT NULL,
    change_amount DECIMAL(12,2) DEFAULT 0,
    reference_number VARCHAR(50) NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: settings
-- ============================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL
) ENGINE=InnoDB;

-- ============================================
-- SEED DATA
-- ============================================

-- Default Admin (password: admin123)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kasir Satu', 'kasir');

-- Categories
INSERT INTO categories (name, slug, description, icon) VALUES
('Coffee', 'coffee', 'Berbagai jenis kopi pilihan', 'fa-mug-hot'),
('Non Coffee', 'non-coffee', 'Minuman non kopi', 'fa-glass-water'),
('Food', 'food', 'Makanan utama', 'fa-utensils'),
('Dessert', 'dessert', 'Makanan penutup', 'fa-cake-candles');

-- Products
INSERT INTO products (category_id, name, barcode, description, price, stock, image) VALUES
(1, 'Espresso', '8901234560011', 'Single shot espresso klasik', 18000, 100, NULL),
(1, 'Americano', '8901234560012', 'Espresso dengan air panas', 22000, 100, NULL),
(1, 'Cappuccino', '8901234560013', 'Espresso, steamed milk, foam', 28000, 100, NULL),
(1, 'Cafe Latte', '8901234560014', 'Espresso dengan susu steamed', 28000, 100, NULL),
(1, 'Mocha Latte', '8901234560015', 'Latte dengan cokelat', 32000, 100, NULL),
(1, 'Caramel Macchiato', '8901234560016', 'Vanilla, susu, espresso, caramel', 35000, 100, NULL),
(1, 'Affogato', '8901234560017', 'Espresso dengan es krim vanilla', 30000, 50, NULL),
(1, 'Cold Brew', '8901234560018', 'Kopi seduh dingin 12 jam', 25000, 80, NULL),
(2, 'Matcha Latte', '8901234560021', 'Green tea latte', 28000, 80, NULL),
(2, 'Cokelat Panas', '8901234560022', 'Hot chocolate premium', 25000, 80, NULL),
(2, 'Thai Tea', '8901234560023', 'Teh Thailand dengan susu', 22000, 80, NULL),
(2, 'Lemon Tea', '8901234560024', 'Teh lemon segar', 18000, 80, NULL),
(2, 'Fresh Orange Juice', '8901234560025', 'Jus jeruk segar', 20000, 60, NULL),
(2, 'Milkshake Vanilla', '8901234560026', 'Milkshake vanilla creamy', 28000, 60, NULL),
(3, 'Nasi Goreng Cafe', '8901234560031', 'Nasi goreng special cafe', 35000, 50, NULL),
(3, 'Chicken Sandwich', '8901234560032', 'Sandwich ayam panggang', 32000, 40, NULL),
(3, 'Pasta Aglio Olio', '8901234560033', 'Spaghetti aglio olio', 38000, 40, NULL),
(3, 'Club Sandwich', '8901234560034', 'Triple decker sandwich', 35000, 40, NULL),
(3, 'French Fries', '8901234560035', 'Kentang goreng crispy', 22000, 60, NULL),
(4, 'Cheesecake', '8901234560041', 'New York cheesecake', 30000, 30, NULL),
(4, 'Brownies', '8901234560042', 'Chocolate fudge brownies', 25000, 40, NULL),
(4, 'Croissant', '8901234560043', 'Butter croissant premium', 20000, 40, NULL),
(4, 'Pancake Stack', '8901234560044', 'Pancake dengan maple syrup', 28000, 30, NULL),
(4, 'Tiramisu', '8901234560045', 'Classic Italian tiramisu', 32000, 25, NULL);

-- Tables (Meja 1-10)
INSERT INTO tables (table_number, capacity, status) VALUES
('T01', 2, 'kosong'),
('T02', 2, 'kosong'),
('T03', 4, 'kosong'),
('T04', 4, 'kosong'),
('T05', 4, 'kosong'),
('T06', 6, 'kosong'),
('T07', 6, 'kosong'),
('T08', 8, 'kosong'),
('T09', 4, 'kosong'),
('T10', 2, 'kosong');

-- Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('cafe_name', 'Kopi Nusantara Cafe'),
('cafe_address', 'Jl. Merdeka No. 123, Jakarta'),
('cafe_phone', '021-12345678'),
('cafe_email', 'hello@kopinusantara.id'),
('tax_percent', '10'),
('service_charge_percent', '5'),
('currency', 'IDR'),
('receipt_footer', 'Terima kasih telah berkunjung!');
