-- =========================================================
-- AURELLE HOUSE — Luxury Jewelry Database Schema
-- =========================================================
CREATE DATABASE IF NOT EXISTS aurelle_house CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aurelle_house;

-- ---------------------------------------------------------
-- Admins
-- ---------------------------------------------------------
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin','manager') NOT NULL DEFAULT 'manager',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- Customers
-- ---------------------------------------------------------
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(30),
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- Categories
-- ---------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    sort_order INT DEFAULT 0
);

-- ---------------------------------------------------------
-- Products
-- ---------------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    sku VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    short_description VARCHAR(255),
    description TEXT,
    metal VARCHAR(80),
    gemstone VARCHAR(80),
    price DECIMAL(12,2) NOT NULL,
    compare_price DECIMAL(12,2) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    model_type ENUM('ring','necklace','bracelet','watch','earrings','pendant') DEFAULT 'ring',
    is_featured TINYINT(1) DEFAULT 0,
    is_new TINYINT(1) DEFAULT 0,
    is_bestseller TINYINT(1) DEFAULT 0,
    status ENUM('active','draft','archived') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    media_type ENUM('image','video') NOT NULL DEFAULT 'image',
    sort_order INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Reviews
-- ---------------------------------------------------------
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    customer_id INT DEFAULT NULL,
    reviewer_name VARCHAR(120) NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Wishlist
-- ---------------------------------------------------------
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wish (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Coupons
-- ---------------------------------------------------------
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL,
    min_order_total DECIMAL(10,2) DEFAULT 0,
    expires_at DATE,
    usage_limit INT DEFAULT NULL,
    times_used INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1
);

-- ---------------------------------------------------------
-- Orders
-- ---------------------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    customer_id INT DEFAULT NULL,
    guest_name VARCHAR(120),
    guest_email VARCHAR(160),
    guest_phone VARCHAR(30),
    shipping_address TEXT NOT NULL,
    coupon_id INT DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    discount DECIMAL(12,2) DEFAULT 0,
    tax DECIMAL(12,2) DEFAULT 0,
    shipping_fee DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cod','bank_transfer','whatsapp') DEFAULT 'cod',
    status ENUM('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (coupon_id) REFERENCES coupons(id)
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(180) NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- ---------------------------------------------------------
-- Contact / Newsletter
-- ---------------------------------------------------------
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL UNIQUE,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- Seed data
-- ---------------------------------------------------------
INSERT INTO categories (name, slug, description, sort_order) VALUES
('Engagement Rings', 'engagement-rings', 'Solitaires and halo settings crafted for a lifetime.', 1),
('Necklaces', 'necklaces', 'Pendants and chains in gold and platinum.', 2),
('Bracelets', 'bracelets', 'Tennis, bangle, and cuff bracelets.', 3),
('Luxury Watches', 'luxury-watches', 'Precision timepieces with diamond accents.', 4),
('Earrings', 'earrings', 'Studs, hoops, and drop earrings.', 5);

-- ---------------------------------------------------------
-- Sample products (replace with your real catalog via the admin panel)
-- ---------------------------------------------------------
INSERT INTO products (category_id, sku, name, slug, short_description, description, metal, gemstone, price, compare_price, stock, model_type, is_featured, is_new, is_bestseller, status) VALUES
(1, 'AH-RNG-001', 'The Solitaire Reverie', 'the-solitaire-reverie', 'A timeless round-cut solitaire in recycled 18k gold.', 'Hand-cast in recycled 18k gold and set with a lab-grown VS1 round brilliant center stone. Includes lifetime resizing and a signed authenticity card.', '18k Recycled Gold', 'VS1 Lab Diamond, 1.0ct', 4200.00, 4800.00, 12, 'ring', 1, 1, 1, 'active'),
(1, 'AH-RNG-002', 'Aurora Halo Ring', 'aurora-halo-ring', 'A cushion-cut center stone framed in a micro-pavé halo.', 'The Aurora pairs a cushion-cut center stone with a hand-set micro-pavé halo for maximum brilliance from every angle.', '18k White Gold', 'VS2 Lab Diamond, 0.9ct', 3850.00, NULL, 8, 'ring', 1, 0, 0, 'active'),
(2, 'AH-NCK-001', 'Meridian Pendant Necklace', 'meridian-pendant-necklace', 'A single stone suspended on a fine cable chain.', 'Understated and everyday-wearable, the Meridian pairs a bezel-set stone with an 18-inch cable chain in 14k gold.', '14k Gold', 'Diamond, 0.25ct', 980.00, NULL, 20, 'necklace', 1, 1, 0, 'active'),
(3, 'AH-BRC-001', 'Constellation Tennis Bracelet', 'constellation-tennis-bracelet', 'A continuous line of round brilliants in a gold setting.', 'A modern take on the classic tennis bracelet — eight carats total weight of round brilliants set in 18k gold with a hidden safety clasp.', '18k Gold', 'Lab Diamonds, 8ct TW', 6200.00, 7000.00, 5, 'bracelet', 1, 0, 1, 'active'),
(4, 'AH-WCH-001', 'The Atelier Chronograph', 'the-atelier-chronograph', 'A precision automatic movement with a diamond-set bezel.', 'Swiss automatic movement housed in a brushed 18k gold case, finished with a hand-set diamond bezel and sapphire crystal.', '18k Gold Case', 'Diamond Bezel', 8900.00, NULL, 4, 'watch', 1, 1, 0, 'active'),
(5, 'AH-EAR-001', 'Cascade Drop Earrings', 'cascade-drop-earrings', 'Graduated stones in a fluid drop silhouette.', 'A fluid cascade of graduated round brilliants, finished with secure lever backs for all-day wear.', '18k Gold', 'Lab Diamonds, 2ct TW', 2450.00, NULL, 10, 'earrings', 0, 0, 1, 'active');

-- Default admin — email: admin@aurellehouse.com / password: ChangeMe!2026
-- This hash was generated with a real bcrypt implementation (cost 12).
-- CHANGE THIS PASSWORD IMMEDIATELY AFTER FIRST LOGIN.
INSERT INTO admins (full_name, email, password_hash, role) VALUES
('House Administrator', 'admin@aurellehouse.com', '$2b$12$Whg3EvMUizbgJWU.ZL62JOjYFjbymOMoO4n0gd7FovIH23GJ52eOy', 'super_admin');
