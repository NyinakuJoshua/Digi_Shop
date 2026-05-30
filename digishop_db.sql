CREATE DATABASE IF NOT EXISTS digishop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE digishop;
CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('customer','vendor','admin') DEFAULT 'customer', status ENUM('active','banned') DEFAULT 'active', created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL UNIQUE);
CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, vendor_id INT NOT NULL, category_id INT DEFAULT NULL, name VARCHAR(220) NOT NULL, description TEXT, price DECIMAL(10,2) NOT NULL, stock INT DEFAULT 0, image VARCHAR(255) DEFAULT NULL, status ENUM('pending','approved','rejected') DEFAULT 'pending', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS orders (id INT AUTO_INCREMENT PRIMARY KEY, customer_id INT NOT NULL, total DECIMAL(10,2) NOT NULL, status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending', payment ENUM('momo','card','cash','mock') DEFAULT 'mock', address TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS order_items (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL DEFAULT 1, unit_price DECIMAL(10,2) NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS cart (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL DEFAULT 1, added_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_cart (user_id,product_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
INSERT INTO users (name,email,password,role) VALUES ('Admin User','admin@digishop.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),('Kwame Asante','kwame@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','customer'),('Kofi Mensah','kofi@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','vendor');
INSERT INTO categories (name,slug) VALUES ('Electronics','electronics'),('Fashion','fashion'),('Food & Drink','food-drink'),('Home & Living','home-living');
INSERT INTO products (vendor_id,category_id,name,price,stock,status) VALUES (3,1,'Samsung Galaxy A54',1200.00,15,'approved'),(3,2,'Ankara Print Dress',85.00,40,'approved'),(3,1,'Wireless Earbuds Pro',220.00,25,'pending'),(3,3,'Organic Shea Butter 500g',35.00,100,'approved'),(3,4,'Rattan Wall Mirror',175.00,8,'pending');
INSERT INTO orders (customer_id,total,status,payment) VALUES (2,1285.00,'delivered','momo'),(2,85.00,'processing','card'),(2,220.00,'pending','mock');

-- ── REVIEWS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    user_id     INT NOT NULL,
    rating      TINYINT NOT NULL DEFAULT 5,
    comment     TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (product_id, user_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
);

-- ── WISHLIST ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    added_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wish (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Sample reviews
INSERT IGNORE INTO reviews (product_id, user_id, rating, comment) VALUES
(1, 2, 5, 'Great phone! Battery lasts all day and the camera is excellent. Fast delivery too.'),
(1, 3, 4, 'Good value for money. Screen is bright and clear. Would recommend.'),
(2, 2, 5, 'Beautiful fabric, fits perfectly. Exactly as described. Very happy!'),
(4, 3, 5, 'Pure and natural. Skin feels amazing after using it. Will buy again.');
