CREATE DATABASE IF NOT EXISTS inventory_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventory_management_system;

DROP TABLE IF EXISTS stock_movements;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS admins;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(50) NULL
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category_id INT NOT NULL,
    supplier_id INT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 0,
    reorder_level INT NOT NULL DEFAULT 5,
    location VARCHAR(100) NOT NULL,
    image_url VARCHAR(255) NULL,
    status ENUM('active','archived') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
);

CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('in','out','adjustment') NOT NULL,
    quantity INT NOT NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

INSERT INTO admins (email, password_hash) VALUES
('admin@example.com', '$2y$12$v7qj8UwK6/XxY/.KNse5OO2YYgxpaiLG.Z1KdgrDAD8Ec..A/pQKK');

INSERT INTO categories (name) VALUES
('Electronics'), ('Office Supplies'), ('Computer Parts'), ('Accessories'), ('Storage');

INSERT INTO suppliers (name, email, phone) VALUES
('TechSupply Europe', 'orders@techsupply.example', '+31 10 000 0001'),
('Office Direct', 'sales@officedirect.example', '+31 20 000 0002'),
('Hardware Hub', 'support@hardwarehub.example', '+31 30 000 0003');

INSERT INTO products (sku, name, description, category_id, supplier_id, price, quantity, reorder_level, location, image_url, status) VALUES
('IMS-1001', 'Wireless Keyboard', 'Compact wireless keyboard suitable for office and hybrid work setups.', 4, 2, 39.95, 18, 5, 'Aisle A - Shelf 1', 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=900&q=80', 'active'),
('IMS-1002', 'USB-C Docking Station', 'Multi-port docking station with HDMI, USB and ethernet support.', 1, 1, 89.95, 4, 6, 'Aisle B - Shelf 2', 'https://images.unsplash.com/photo-1625842268584-8f3296236761?auto=format&fit=crop&w=900&q=80', 'active'),
('IMS-1003', '27 inch Monitor', 'Full HD monitor for productivity and software development workstations.', 1, 1, 179.00, 9, 3, 'Storage Room 1', 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=900&q=80', 'active'),
('IMS-1004', 'SSD 1TB', 'Fast internal SSD storage for laptops and desktop computers.', 3, 3, 74.50, 2, 5, 'Aisle C - Shelf 4', 'https://images.unsplash.com/photo-1597852074816-d933c7d2b988?auto=format&fit=crop&w=900&q=80', 'active'),
('IMS-1005', 'A4 Printer Paper', 'Box of high-quality A4 printer paper for daily office use.', 2, 2, 24.99, 32, 10, 'Aisle D - Shelf 1', 'https://images.unsplash.com/photo-1616628188550-808682f3926f?auto=format&fit=crop&w=900&q=80', 'active'),
('IMS-1006', 'External Backup Drive', 'Portable external drive for backups and file storage.', 5, 3, 119.95, 0, 4, 'Secure Cabinet', 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?auto=format&fit=crop&w=900&q=80', 'active'),
('IMS-1007', 'Archived Old Router', 'Older router model kept for historical reference.', 1, 1, 25.00, 1, 1, 'Archive Box', 'https://images.unsplash.com/photo-1606904825846-647eb07f5be2?auto=format&fit=crop&w=900&q=80', 'archived');

INSERT INTO stock_movements (product_id, movement_type, quantity, note) VALUES
(1, 'in', 20, 'Initial stock'),
(1, 'out', 2, 'Issued to workplace'),
(2, 'in', 6, 'Initial stock'),
(2, 'out', 2, 'Reserved for setup'),
(4, 'adjustment', 2, 'Stock count correction'),
(6, 'out', 1, 'Test out of stock alert');
