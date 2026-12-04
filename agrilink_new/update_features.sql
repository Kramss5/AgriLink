-- AgriLink feature upgrade for an existing database.
-- Safe to rerun: existing columns and tables are kept.
USE agrilink_app_db;

DELIMITER //
DROP PROCEDURE IF EXISTS add_column_if_missing//
CREATE PROCEDURE add_column_if_missing(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_definition TEXT)
BEGIN
    DECLARE column_count INT DEFAULT 0;
    SELECT COUNT(*) INTO column_count
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column;
    IF column_count = 0 THEN
        SET @ddl = CONCAT('ALTER TABLE `', REPLACE(p_table, '`', '``'), '` ADD COLUMN `', REPLACE(p_column, '`', '``'), '` ', p_definition);
        PREPARE feature_stmt FROM @ddl;
        EXECUTE feature_stmt;
        DEALLOCATE PREPARE feature_stmt;
    END IF;
END//
DELIMITER ;

CALL add_column_if_missing('farmers','account_status',"ENUM('Active','Suspended') NOT NULL DEFAULT 'Active'");
CALL add_column_if_missing('farmers','offers_pickup','TINYINT(1) NOT NULL DEFAULT 1');
CALL add_column_if_missing('farmers','offers_delivery','TINYINT(1) NOT NULL DEFAULT 0');
CALL add_column_if_missing('farmers','pickup_address','VARCHAR(200) NULL');
CALL add_column_if_missing('farmers','delivery_area','VARCHAR(255) NULL');
CALL add_column_if_missing('buyers','account_status',"ENUM('Active','Suspended') NOT NULL DEFAULT 'Active'");
CALL add_column_if_missing('produce_listings','image_path','VARCHAR(255) NULL');
CALL add_column_if_missing('produce_listings','harvest_date','DATE NULL');
CALL add_column_if_missing('orders','preferred_date','DATE NULL');
CALL add_column_if_missing('orders','preferred_time','TIME NULL');
CALL add_column_if_missing('orders','delivery_address','VARCHAR(255) NULL');
CALL add_column_if_missing('orders','admin_remark','TEXT NULL');
CALL add_column_if_missing('orders','is_flagged','TINYINT(1) NOT NULL DEFAULT 0');

ALTER TABLE produce_listings
    MODIFY listing_status ENUM('Available','Sold Out','Removed') NOT NULL DEFAULT 'Available';

DROP PROCEDURE IF EXISTS add_column_if_missing;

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

INSERT INTO admins (admin_id, full_name, email, password_hash)
VALUES (1,'AgriLink Administrator','admin@agrilink.test','$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u')
ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), password_hash=VALUES(password_hash);

-- Restore the documented password for the seeded demo accounts.
UPDATE farmers SET password_hash='$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u' WHERE email IN ('farmer1@agrilink.test','farmer2@agrilink.test');
UPDATE buyers SET password_hash='$2y$12$jgCvc3SL9DGCRa9OTekbNumsqZ9utAdBOEOEZoPIOQdGq.RUcVp.u' WHERE email IN ('buyer1@agrilink.test','buyer2@agrilink.test');


