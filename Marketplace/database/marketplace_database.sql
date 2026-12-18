-- =====================================================================
--  Student Buy & Sell Marketplace - Complete Database
--  Engine : MySQL 5.7+ / MariaDB 10.4+ (XAMPP)
--  Import : phpMyAdmin > Import > choose this file > Go
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS student_marketplace;
CREATE DATABASE student_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_marketplace;

-- ---------------------------------------------------------------------
-- 1. users : every account (admin, seller, buyer)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name       VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('admin','seller','buyer') NOT NULL DEFAULT 'buyer',
    phone           VARCHAR(20)  DEFAULT NULL,
    university      VARCHAR(150) DEFAULT NULL,
    student_id      VARCHAR(30)  DEFAULT NULL,
    address         VARCHAR(255) DEFAULT NULL,
    status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
    last_login_at   DATETIME DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. categories : product categories (mirrored to categories.xml)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name            VARCHAR(100) NOT NULL,
    slug            VARCHAR(120) NOT NULL,
    description     VARCHAR(255) DEFAULT NULL,
    icon            VARCHAR(10)  DEFAULT NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. products : listings created by sellers
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    seller_id         INT UNSIGNED NOT NULL,
    category_id       INT UNSIGNED NOT NULL,
    name              VARCHAR(150) NOT NULL,
    description       TEXT NOT NULL,
    price             DECIMAL(10,2) NOT NULL,
    item_condition    ENUM('New','Like New','Good','Used') NOT NULL DEFAULT 'Good',
    stock             INT UNSIGNED NOT NULL DEFAULT 1,
    is_available      TINYINT(1) NOT NULL DEFAULT 1,
    approval_status   ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason  VARCHAR(255) DEFAULT NULL,
    views             INT UNSIGNED NOT NULL DEFAULT 0,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_seller (seller_id),
    KEY idx_products_category (category_id),
    KEY idx_products_approval (approval_status),
    KEY idx_products_price (price),
    KEY idx_products_created (created_at),
    KEY idx_products_name (name),
    CONSTRAINT chk_products_price CHECK (price >= 0),
    CONSTRAINT fk_products_seller   FOREIGN KEY (seller_id)   REFERENCES users(id)      ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. product_images : one product -> many images (first = cover)
-- ---------------------------------------------------------------------
CREATE TABLE product_images (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id      INT UNSIGNED NOT NULL,
    image_path      VARCHAR(255) NOT NULL,
    sort_order      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_images_product (product_id, sort_order),
    CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. carts : one database-backed cart per user
-- ---------------------------------------------------------------------
CREATE TABLE carts (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_carts_user (user_id),
    CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. cart_items : products inside a cart (price is NOT stored: always
--    read live from products so the browser can never fake it)
-- ---------------------------------------------------------------------
CREATE TABLE cart_items (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cart_id         INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    quantity        INT UNSIGNED NOT NULL DEFAULT 1,
    added_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cart_product (cart_id, product_id),
    KEY idx_cart_items_product (product_id),
    CONSTRAINT chk_cart_qty CHECK (quantity >= 1),
    CONSTRAINT fk_cart_items_cart    FOREIGN KEY (cart_id)    REFERENCES carts(id)    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. orders : one order per seller per checkout
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_number      VARCHAR(30) NOT NULL,
    buyer_id          INT UNSIGNED NOT NULL,
    seller_id         INT UNSIGNED NOT NULL,
    total_amount      DECIMAL(10,2) NOT NULL,
    payment_method    ENUM('cod','campus_pickup') NOT NULL DEFAULT 'cod',
    payment_status    ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    status            ENUM('Pending','Confirmed','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    shipping_name     VARCHAR(100) NOT NULL,
    shipping_phone    VARCHAR(20)  NOT NULL,
    shipping_address  VARCHAR(255) NOT NULL,
    notes             VARCHAR(255) DEFAULT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_number (order_number),
    KEY idx_orders_buyer (buyer_id),
    KEY idx_orders_seller (seller_id),
    KEY idx_orders_status (status),
    KEY idx_orders_created (created_at),
    CONSTRAINT fk_orders_buyer  FOREIGN KEY (buyer_id)  REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. order_items : snapshot of each purchased product
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id        INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED DEFAULT NULL,
    product_name    VARCHAR(150) NOT NULL,
    unit_price      DECIMAL(10,2) NOT NULL,
    quantity        INT UNSIGNED NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_product (product_id),
    CONSTRAINT fk_order_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. order_status_history : timeline used for order tracking
-- ---------------------------------------------------------------------
CREATE TABLE order_status_history (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id        INT UNSIGNED NOT NULL,
    status          ENUM('Pending','Confirmed','Processing','Shipped','Delivered','Cancelled') NOT NULL,
    changed_by      INT UNSIGNED DEFAULT NULL,
    note            VARCHAR(255) DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_order (order_id),
    CONSTRAINT fk_history_order FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_history_user  FOREIGN KEY (changed_by) REFERENCES users(id)  ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. reviews : one review per purchased order item
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id      INT UNSIGNED NOT NULL,
    buyer_id        INT UNSIGNED NOT NULL,
    order_item_id   INT UNSIGNED NOT NULL,
    rating          TINYINT UNSIGNED NOT NULL,
    comment         TEXT DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_order_item (order_item_id),
    KEY idx_reviews_product (product_id),
    KEY idx_reviews_buyer (buyer_id),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_reviews_product    FOREIGN KEY (product_id)    REFERENCES products(id)    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_buyer      FOREIGN KEY (buyer_id)      REFERENCES users(id)       ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. wishlists : saved products
-- ---------------------------------------------------------------------
CREATE TABLE wishlists (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wishlist_user_product (user_id, product_id),
    KEY idx_wishlist_product (product_id),
    CONSTRAINT fk_wishlist_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. notifications : in-app notifications (loaded with AJAX)
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    type            VARCHAR(30) NOT NULL DEFAULT 'info',
    message         VARCHAR(255) NOT NULL,
    link            VARCHAR(255) DEFAULT NULL,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. activity_logs : platform activity shown to the admin
-- ---------------------------------------------------------------------
CREATE TABLE activity_logs (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED DEFAULT NULL,
    action          VARCHAR(50) NOT NULL,
    details         VARCHAR(255) DEFAULT NULL,
    ip_address      VARCHAR(45) DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_user (user_id),
    KEY idx_activity_created (created_at),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  SAMPLE DATA
--  Demo passwords:  admin@marketplace.test  / Admin@123
--                   seller@marketplace.test / Seller@123
--                   nadia@marketplace.test  / Seller@123
--                   buyer@marketplace.test  / Buyer@123
--                   tanvir@marketplace.test / Buyer@123
-- =====================================================================

INSERT INTO users (id, full_name, email, password_hash, role, phone, university, student_id, address) VALUES
(1, 'Platform Admin',  'admin@marketplace.test',  '$2y$10$kN2HjkrpdeHUjTaR/vOHPuiMvRgDIMwCNtgrx50zQCQFm6iDcFeb2', 'admin',  '01700000000', 'Campus Administration', NULL,       'Admin Building, Room 101'),
(2, 'Arif Rahman',     'seller@marketplace.test', '$2y$10$oKt82gxfkGMP7pD1IFeTmOla/yL/3jdKzh5Z/9f4BNtA6EB/AHswm', 'seller', '01711111111', 'City University',       '20-43210-1', 'North Hall, Room 214'),
(3, 'Nadia Islam',     'nadia@marketplace.test',  '$2y$10$oKt82gxfkGMP7pD1IFeTmOla/yL/3jdKzh5Z/9f4BNtA6EB/AHswm', 'seller', '01722222222', 'City University',       '21-45120-2', 'South Hall, Room 108'),
(4, 'Sadia Karim',     'buyer@marketplace.test',  '$2y$10$cyPaNbXO9u0GtrTM27blMOvfCnU.J66.gCmX5Uu/73/X3q.DGmH76', 'buyer',  '01733333333', 'City University',       '22-48765-3', 'Girls Hostel B, Room 12'),
(5, 'Tanvir Hasan',    'tanvir@marketplace.test', '$2y$10$cyPaNbXO9u0GtrTM27blMOvfCnU.J66.gCmX5Uu/73/X3q.DGmH76', 'buyer',  '01744444444', 'City University',       '22-49001-1', 'Boys Hostel A, Room 3');

INSERT INTO categories (id, name, slug, description, icon, status) VALUES
(1,  'Academic Books',           'academic-books',           'Textbooks and reference books for general university courses.', '📚', 'active'),
(2,  'Engineering Books',        'engineering-books',        'Books for EEE, CSE, civil, mechanical and other engineering courses.', '📐', 'active'),
(3,  'Programming Books',        'programming-books',        'Guides for programming languages, algorithms and software development.', '💻', 'active'),
(4,  'Electronics',              'electronics',              'Calculators, headphones, chargers, lamps and other gadgets.', '🔌', 'active'),
(5,  'Laptops and Accessories',  'laptops-accessories',      'Laptops, keyboards, mice, cooling pads and laptop bags.', '🖥️', 'active'),
(6,  'Mobile Phones',            'mobile-phones',            'Smartphones, covers, power banks and mobile accessories.', '📱', 'active'),
(7,  'Study Materials',          'study-materials',          'Lecture notes, lab manuals, question banks and printed handouts.', '📝', 'active'),
(8,  'Stationery',               'stationery',               'Pens, notebooks, drawing tools, files and art supplies.', '✏️', 'active'),
(9,  'Sports Equipment',         'sports-equipment',         'Cricket, football, badminton gear and fitness accessories.', '⚽', 'active'),
(10, 'Other Student Essentials', 'other-student-essentials', 'Hostel items, bags, bicycles, lamps and everyday essentials.', '🎒', 'active');

INSERT INTO products (id, seller_id, category_id, name, description, price, item_condition, stock, is_available, approval_status, created_at) VALUES
(1,  2, 3,  'Clean Code by Robert C. Martin',        'Classic book on writing readable and maintainable code. Minor highlighting in the first three chapters, otherwise excellent.', 650.00,  'Like New', 2, 1, 'approved', NOW() - INTERVAL 20 DAY),
(2,  2, 5,  'Dell Inspiron 15 Laptop (i5, 8GB RAM)',  '11th gen Core i5, 8GB RAM, 512GB SSD, 15.6" FHD display. Battery lasts about 4 hours. Comes with original charger.', 42000.00, 'Good', 1, 1, 'approved', NOW() - INTERVAL 18 DAY),
(3,  3, 4,  'Casio fx-991EX Scientific Calculator',   'Exam-approved scientific calculator with spreadsheet and matrix functions. Includes hard cover.', 1500.00, 'Like New', 3, 1, 'approved', NOW() - INTERVAL 15 DAY),
(4,  3, 2,  'Engineering Mathematics by K.A. Stroud', '7th edition. Perfect for first and second year engineering maths courses. Cover slightly worn.', 800.00,  'Good', 1, 1, 'approved', NOW() - INTERVAL 14 DAY),
(5,  2, 6,  'Samsung Galaxy A54 128GB',               'Used for one year, no scratches on screen, always kept in a cover. Box and charger included.', 28500.00, 'Like New', 1, 1, 'approved', NOW() - INTERVAL 12 DAY),
(6,  3, 7,  'Data Structures Lecture Notes Bundle',   'Complete handwritten and printed notes for Data Structures with solved past exam questions.', 300.00,  'Used', 5, 1, 'approved', NOW() - INTERVAL 10 DAY),
(7,  2, 8,  'Engineering Drawing Instrument Set',     'Compass, divider, set squares, protractor and scale in a hard case. All pieces included.', 450.00,  'New', 4, 1, 'approved', NOW() - INTERVAL 8 DAY),
(8,  3, 9,  'Yonex Badminton Racket Pair',            'Two lightweight rackets with a carrying bag and 3 shuttlecocks. Strings in good condition.', 1800.00, 'Good', 1, 1, 'approved', NOW() - INTERVAL 6 DAY),
(9,  2, 1,  'Principles of Economics by Mankiw',      '8th edition. Required for ECO 101. Clean pages, no writing.', 700.00,  'Like New', 2, 1, 'approved', NOW() - INTERVAL 5 DAY),
(10, 3, 10, 'Study Desk Lamp with USB Charging',      'LED lamp with 3 brightness levels and a USB charging port. Perfect for late-night study sessions.', 950.00,  'New', 6, 1, 'approved', NOW() - INTERVAL 3 DAY),
(11, 2, 3,  'Python Crash Course (3rd Edition)',      'Hands-on, project-based introduction to Python. Like new, bought last semester.', 900.00,  'Like New', 1, 1, 'approved', NOW() - INTERVAL 2 DAY),
(12, 3, 5,  'Logitech Wireless Mouse M185',           'Reliable wireless mouse with USB receiver. Battery included.', 750.00,  'Good', 2, 1, 'approved', NOW() - INTERVAL 1 DAY),
(13, 2, 4,  'Sony WH-CH520 Wireless Headphones',      'Bluetooth headphones with 50 hour battery life. Waiting for admin approval.', 4200.00, 'New', 1, 1, 'pending', NOW());

INSERT INTO product_images (product_id, image_path, sort_order) VALUES
(1,  'uploads/products/seed/programming-book.svg', 0),
(2,  'uploads/products/seed/laptop.svg', 0),
(3,  'uploads/products/seed/calculator.svg', 0),
(4,  'uploads/products/seed/engineering-book.svg', 0),
(5,  'uploads/products/seed/phone.svg', 0),
(6,  'uploads/products/seed/notes.svg', 0),
(7,  'uploads/products/seed/stationery.svg', 0),
(8,  'uploads/products/seed/sports.svg', 0),
(9,  'uploads/products/seed/academic-book.svg', 0),
(10, 'uploads/products/seed/lamp.svg', 0),
(11, 'uploads/products/seed/python-book.svg', 0),
(12, 'uploads/products/seed/mouse.svg', 0),
(13, 'uploads/products/seed/headphones.svg', 0);

-- A delivered order so reviews and reports have data on first run
INSERT INTO orders (id, order_number, buyer_id, seller_id, total_amount, payment_method, payment_status, status, shipping_name, shipping_phone, shipping_address, created_at) VALUES
(1, 'SBM-20261201-A1B2C3', 4, 3, 1800.00, 'cod',           'paid',   'Delivered', 'Sadia Karim',  '01733333333', 'Girls Hostel B, Room 12', NOW() - INTERVAL 9 DAY),
(2, 'SBM-20261205-D4E5F6', 4, 2, 650.00,  'campus_pickup', 'unpaid', 'Shipped',   'Sadia Karim',  '01733333333', 'Girls Hostel B, Room 12', NOW() - INTERVAL 4 DAY),
(3, 'SBM-20261210-G7H8I9', 5, 3, 1500.00, 'cod',           'unpaid', 'Pending',   'Tanvir Hasan', '01744444444', 'Boys Hostel A, Room 3',   NOW() - INTERVAL 1 DAY);

INSERT INTO order_items (id, order_id, product_id, product_name, unit_price, quantity, subtotal) VALUES
(1, 1, 6, 'Data Structures Lecture Notes Bundle', 300.00, 1, 300.00),
(2, 1, 3, 'Casio fx-991EX Scientific Calculator', 1500.00, 1, 1500.00),
(3, 2, 1, 'Clean Code by Robert C. Martin', 650.00, 1, 650.00),
(4, 3, 3, 'Casio fx-991EX Scientific Calculator', 1500.00, 1, 1500.00);

INSERT INTO order_status_history (order_id, status, changed_by, note, created_at) VALUES
(1, 'Pending',   4, 'Order placed',              NOW() - INTERVAL 9 DAY),
(1, 'Confirmed', 3, NULL,                        NOW() - INTERVAL 9 DAY + INTERVAL 2 HOUR),
(1, 'Shipped',   3, 'Handed over at library',    NOW() - INTERVAL 8 DAY),
(1, 'Delivered', 3, NULL,                        NOW() - INTERVAL 7 DAY),
(2, 'Pending',   4, 'Order placed',              NOW() - INTERVAL 4 DAY),
(2, 'Confirmed', 2, NULL,                        NOW() - INTERVAL 3 DAY),
(2, 'Shipped',   2, 'Meet at cafeteria at 2 PM', NOW() - INTERVAL 2 DAY),
(3, 'Pending',   5, 'Order placed',              NOW() - INTERVAL 1 DAY);

INSERT INTO reviews (product_id, buyer_id, order_item_id, rating, comment, created_at) VALUES
(6, 4, 1, 5, 'Very well organised notes, helped me a lot in the midterm!', NOW() - INTERVAL 6 DAY);

INSERT INTO wishlists (user_id, product_id) VALUES (4, 2), (4, 11), (5, 5);

INSERT INTO notifications (user_id, type, message, link, is_read) VALUES
(3, 'order',   'New order SBM-20261210-G7H8I9 received from Tanvir Hasan.', 'index.php?page=seller-order&id=3', 0),
(4, 'order',   'Your order SBM-20261205-D4E5F6 is now Shipped.',            'index.php?page=order&id=2', 0),
(2, 'product', 'Your listing "Sony WH-CH520 Wireless Headphones" is waiting for admin approval.', 'index.php?page=seller-products', 0);

INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES
(1, 'seed', 'Database installed with sample data', '127.0.0.1');
