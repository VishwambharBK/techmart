-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('admin', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);

-- Create products table
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Create orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_address JSON NOT NULL,
    payment_method ENUM('cod', 'online') DEFAULT 'cod',
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled', 'awaiting_payment') DEFAULT 'pending',
    razorpay_order_id VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estimated_delivery_date DATE,
    shipping_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Create order_items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Insert default admin user (password: admin123)
INSERT IGNORE INTO users (username, email, password, role) VALUES 
('admin', 'admin@techmart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert initial categories
INSERT IGNORE INTO categories (name, description) VALUES
('Mobile Phones', 'Latest smartphones and mobile devices'),
('Laptops', 'High-performance laptops and notebooks'),
('TVs', 'Smart TVs and entertainment systems'),
('Speakers', 'Audio systems and wireless speakers'),
('Smart Watches', 'Wearable technology and fitness trackers');

-- Insert sample products
INSERT IGNORE INTO products (category_id, name, description, price, stock, image_url) VALUES
-- Mobile Phones
(1, 'iPhone 13 Pro', '6.1-inch Super Retina XDR display, A15 Bionic chip', 99999.99, 10, 'assets/images/products/iphone13pro.jpg'),
(1, 'Samsung Galaxy S21', '6.2-inch Dynamic AMOLED 2X, Exynos 2100', 79999.99, 15, 'assets/images/products/galaxys21.jpg'),

-- Laptops
(2, 'MacBook Pro M1', '13-inch Retina display, Apple M1 chip', 129999.99, 8, 'assets/images/products/macbookpro.jpg'),
(2, 'Dell XPS 13', '13.4-inch FHD+ display, Intel Core i7', 119999.99, 12, 'assets/images/products/dellxps13.jpg');
