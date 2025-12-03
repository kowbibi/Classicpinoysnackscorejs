-- Classic Pinoy Snacks Database Schema
-- ============================================
-- Database Creation
-- ============================================
CREATE DATABASE IF NOT EXISTS classicpinoysnacks CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE classicpinoysnacks;

-- ============================================
-- Users Table
-- ============================================
-- Stores admin and superadmin users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Bcrypt hashed password',
    role ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Products Table
-- ============================================
-- Stores snack products available for purchase
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price > 0),
    image VARCHAR(500) DEFAULT NULL COMMENT 'URL to product image',
    active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Soft delete flag',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_active (active),
    INDEX idx_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Orders Table
-- ============================================
-- Stores transaction orders/transactions
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL COMMENT 'References products.id',
    snack_name VARCHAR(100) NOT NULL COMMENT 'Denormalized product name for historical reference',
    price DECIMAL(10, 2) NOT NULL COMMENT 'Price at time of order',
    quantity INT NOT NULL CHECK (quantity > 0),
    total DECIMAL(10, 2) NOT NULL CHECK (total >= 0),
    cash DECIMAL(10, 2) NOT NULL CHECK (cash >= 0),
    change_amount DECIMAL(10, 2) NOT NULL CHECK (change_amount >= 0) COMMENT 'change is a reserved word in MySQL',
    added_by VARCHAR(50) DEFAULT 'guest' COMMENT 'Username if logged in, or "guest"',
    user_id INT NULL COMMENT 'References users.id if order placed by logged-in user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product_id (product_id),
    INDEX idx_user_id (user_id),
    INDEX idx_snack_name (snack_name),
    INDEX idx_created_at (created_at),
    INDEX idx_added_by (added_by),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Sessions Table (Optional - for better session management)
-- ============================================
-- If you want to store PHP sessions in database instead of files
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NULL,
    data TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Initial Data (Seed Data)
-- ============================================

-- Insert default superadmin user
-- Password: super123 (hashed with bcrypt)
INSERT INTO users (username, password, role, active) VALUES
('super', '$2y$10$bUkj2AjVtAo8uM5H5G/wdOr5CWB/NS5vCYzh3AGug3XSXqHhup5ta', 'superadmin', TRUE)
ON DUPLICATE KEY UPDATE username=username;

-- Insert default admin user (if needed)
-- Password hash would need to be generated for your specific password
-- INSERT INTO users (username, password, role, active) VALUES
-- ('adminuser1', '$2y$10$N4vmCQmtsgzUuj.hkDDDOukGmXDHR8gBLNo9Glduj2FxzCbpj3rQW', 'admin', FALSE)
-- ON DUPLICATE KEY UPDATE username=username;

-- Insert default products
INSERT INTO products (name, price, image, active) VALUES
('Chickadees', 20.00, 'https://smallgirlbigappetite.wordpress.com/wp-content/uploads/2011/07/junk-food-sept.jpg', TRUE),
('Pompoms', 15.00, 'https://tindahannimangpilousa.com/cdn/shop/files/IMG_6428.jpg?v=1694470212&width=713', TRUE),
('E-Aji', 25.00, 'https://img.21food.com/20110609/product/1306916289848.jpg', TRUE),
('Cheezy Spicy', 65.00, 'https://imartgrocersph.com/wp-content/uploads/2020/09/Cheezy-Spicy-and-Cheesy-70g.png', TRUE)
ON DUPLICATE KEY UPDATE name=name;

-- ============================================
-- Views for Common Queries
-- ============================================

-- View: Order details with product information
CREATE OR REPLACE VIEW order_details AS
SELECT 
    o.id AS order_id,
    o.created_at AS order_date,
    p.id AS product_id,
    p.name AS product_name,
    p.image AS product_image,
    o.snack_name,
    o.price AS order_price,
    o.quantity,
    o.total,
    o.cash,
    o.change_amount,
    o.added_by,
    u.id AS user_id,
    u.username AS user_username
FROM orders o
LEFT JOIN products p ON o.product_id = p.id
LEFT JOIN users u ON o.user_id = u.id
ORDER BY o.created_at DESC;

-- View: Sales summary by product
CREATE OR REPLACE VIEW sales_summary AS
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    COUNT(o.id) AS total_orders,
    SUM(o.quantity) AS total_quantity_sold,
    SUM(o.total) AS total_revenue,
    AVG(o.price) AS average_price,
    MIN(o.created_at) AS first_sale,
    MAX(o.created_at) AS last_sale
FROM products p
LEFT JOIN orders o ON p.id = o.product_id
WHERE p.active = TRUE
GROUP BY p.id, p.name
ORDER BY total_revenue DESC;

-- View: Daily sales report
CREATE OR REPLACE VIEW daily_sales AS
SELECT 
    DATE(created_at) AS sale_date,
    COUNT(*) AS total_transactions,
    SUM(quantity) AS total_items_sold,
    SUM(total) AS total_revenue,
    SUM(cash) AS total_cash_received,
    SUM(change_amount) AS total_change_given
FROM orders
GROUP BY DATE(created_at)
ORDER BY sale_date DESC;

-- ============================================
-- Stored Procedures (Optional)
-- ============================================

-- Procedure: Create a new order
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS create_order(
    IN p_product_id INT,
    IN p_quantity INT,
    IN p_cash DECIMAL(10, 2),
    IN p_added_by VARCHAR(50),
    IN p_user_id INT
)
BEGIN
    DECLARE v_price DECIMAL(10, 2);
    DECLARE v_total DECIMAL(10, 2);
    DECLARE v_change DECIMAL(10, 2);
    DECLARE v_snack_name VARCHAR(100);
    
    -- Get product price and name
    SELECT price, name INTO v_price, v_snack_name
    FROM products
    WHERE id = p_product_id AND active = TRUE;
    
    -- Calculate total and change
    SET v_total = v_price * p_quantity;
    SET v_change = p_cash - v_total;
    
    -- Validate cash is sufficient
    IF v_change < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient cash provided';
    END IF;
    
    -- Insert order
    INSERT INTO orders (product_id, snack_name, price, quantity, total, cash, change_amount, added_by, user_id)
    VALUES (p_product_id, v_snack_name, v_price, p_quantity, v_total, p_cash, v_change, p_added_by, p_user_id);
    
    -- Return order details
    SELECT 
        LAST_INSERT_ID() AS order_id,
        v_snack_name AS snack,
        v_total AS total,
        v_change AS change_amount,
        'Transaction successful!' AS message;
END //
DELIMITER ;

-- ============================================
-- Indexes for Performance Optimization
-- ============================================
-- Additional composite indexes for common query patterns

-- Composite index for filtering orders by date range
CREATE INDEX idx_orders_date_range ON orders(created_at, snack_name);

-- Composite index for user-specific queries
CREATE INDEX idx_orders_user_date ON orders(user_id, created_at);

-- ============================================
-- Notes:
-- ============================================
-- 1. The schema uses InnoDB engine for foreign key support and transactions
-- 2. All tables use utf8mb4 charset for full Unicode support
-- 3. Timestamps are automatically managed with CURRENT_TIMESTAMP
-- 4. Foreign keys ensure referential integrity
-- 5. CHECK constraints validate data at the database level
-- 6. Views provide convenient query interfaces
-- 7. The stored procedure can be used instead of direct INSERT statements
-- 8. Consider adding indexes based on your specific query patterns
-- 9. For production, consider adding:
--    - Audit logs table
--    - Product categories table
--    - Inventory/stock management tables
--    - Payment methods table
--    - Customer information table (if needed)

