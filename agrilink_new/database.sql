CREATE DATABASE IF NOT EXISTS agrilink_app_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrilink_app_db;

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(50) NOT NULL,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_categories_name (category_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS farmers (
    farmer_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone CHAR(11) NOT NULL,
    farm_name VARCHAR(100) NOT NULL,
    farm_location VARCHAR(150) NOT NULL,
    account_status ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    offers_pickup TINYINT(1) NOT NULL DEFAULT 1,
    offers_delivery TINYINT(1) NOT NULL DEFAULT 0,
    pickup_address VARCHAR(200) NULL,
    delivery_area VARCHAR(255) NULL,
    PRIMARY KEY (farmer_id),
    UNIQUE KEY uq_farmers_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS buyers (
    buyer_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone CHAR(11) NOT NULL,
    buyer_type ENUM('Household','Commercial') NOT NULL,
    delivery_address VARCHAR(200) NOT NULL,
    account_status ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    PRIMARY KEY (buyer_id),
    UNIQUE KEY uq_buyers_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS produce_listings (
    listing_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    farmer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    produce_name VARCHAR(100) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    available_qty DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    listing_status ENUM('Available','Sold Out','Removed') NOT NULL DEFAULT 'Available',
    image_path VARCHAR(255) NULL,
    harvest_date DATE NULL,
    PRIMARY KEY (listing_id),
    KEY ix_listings_farmer (farmer_id),
    KEY ix_listings_category (category_id),
    CONSTRAINT fk_listings_farmer FOREIGN KEY (farmer_id) REFERENCES farmers(farmer_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_listings_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_listing_price CHECK (unit_price >= 0),
    CONSTRAINT chk_listing_qty CHECK (available_qty >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    buyer_id INT UNSIGNED NOT NULL,
    farmer_id INT UNSIGNED NOT NULL,
    fulfillment_method ENUM('Farm Pickup','Direct Delivery') NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(20) NOT NULL DEFAULT 'COD',
    order_status ENUM('Pending','Accepted','Declined','Completed') NOT NULL DEFAULT 'Pending',
    date_placed DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    preferred_date DATE NULL,
    preferred_time TIME NULL,
    delivery_address VARCHAR(255) NULL,
    admin_remark TEXT NULL,
    is_flagged TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (order_id),
    KEY ix_orders_buyer (buyer_id),
    KEY ix_orders_farmer (farmer_id),
    CONSTRAINT fk_orders_buyer FOREIGN KEY (buyer_id) REFERENCES buyers(buyer_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_farmer FOREIGN KEY (farmer_id) REFERENCES farmers(farmer_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_order_total CHECK (total_amount >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    order_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, listing_id),
    KEY ix_order_items_listing (listing_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_order_items_listing FOREIGN KEY (listing_id) REFERENCES produce_listings(listing_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_order_item_qty CHECK (quantity > 0),
    CONSTRAINT chk_order_item_price CHECK (unit_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
    admin_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (admin_id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_role ENUM('farmer','buyer','admin') NOT NULL,
    recipient_id INT UNSIGNED NOT NULL,
    message VARCHAR(500) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id),
    KEY ix_notifications_recipient (recipient_role, recipient_id, is_read, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    buyer_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, listing_id),
    KEY ix_cart_listing (listing_id),
    CONSTRAINT fk_cart_buyer FOREIGN KEY (buyer_id) REFERENCES buyers(buyer_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_listing FOREIGN KEY (listing_id) REFERENCES produce_listings(listing_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_cart_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (category_id, category_name) VALUES
(1,'Vegetables'),(2,'Fruits'),(3,'Root Crops'),(4,'Herbs'),(5,'Grains');

-- All four sample accounts use the plain password: password
-- This is a valid bcrypt password_hash value accepted by PHP password_verify().
INSERT IGNORE INTO farmers (farmer_id, full_name, email, password_hash, phone, farm_name, farm_location) VALUES
(1,'Maria Santos','farmer1@agrilink.test','$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u','09171234567','Santos Family Farm','Binaliw, Cebu City'),
(2,'Jose Dela Cruz','farmer2@agrilink.test','$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u','09181234567','Dela Cruz Garden','Talisay City, Cebu');

INSERT IGNORE INTO buyers (buyer_id, full_name, email, password_hash, phone, buyer_type, delivery_address) VALUES
(1,'Ana Reyes','buyer1@agrilink.test','$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u','09191234567','Household','Lahug, Cebu City'),
(2,'Cebu Fresh Kitchen','buyer2@agrilink.test','$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u','09201234567','Commercial','Banilad, Cebu City');

INSERT IGNORE INTO admins (admin_id, full_name, email, password_hash) VALUES
(1,'AgriLink Administrator','admin@agrilink.test','$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u');

INSERT IGNORE INTO produce_listings (listing_id, farmer_id, category_id, produce_name, unit_price, available_qty, listing_status) VALUES
(1,1,1,'Fresh Tomatoes',65.00,35.00,'Available'),
(2,1,1,'Leafy Pechay',40.00,24.00,'Available'),
(3,1,2,'Ripe Mangoes',90.00,18.00,'Available'),
(4,2,3,'Purple Sweet Potatoes',55.00,30.00,'Available'),
(5,2,4,'Fresh Basil',35.00,12.00,'Available'),
(6,2,5,'Brown Rice',72.00,50.00,'Available');





