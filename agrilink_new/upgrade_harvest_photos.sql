-- Run this once on the existing agrilink_db database before using the
-- harvest date and product photo fields in AgriLink v2.
USE agrilink_db;

ALTER TABLE produce_listings
    ADD COLUMN image_path VARCHAR(255) NULL,
    ADD COLUMN harvest_date DATE NULL;
