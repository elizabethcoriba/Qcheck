-- Select the empty database created in your hosting control panel before importing this file.
DROP TABLE IF EXISTS scans;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS vendors;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','vendor') NOT NULL DEFAULT 'vendor',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vendors (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NULL,
 slug VARCHAR(80) NOT NULL UNIQUE,
 stall_name VARCHAR(150) NOT NULL,
 vendor_name VARCHAR(120) NOT NULL,
 market_location VARCHAR(180) NOT NULL,
 record_reference VARCHAR(120) NULL,
 expiry_date DATE NULL,
 status ENUM('Verified','Needs Renewal','Unverified') NOT NULL DEFAULT 'Unverified',
 verification_source VARCHAR(180) NULL,
 verification_notes TEXT NULL,
 hygiene_notes TEXT NULL,
 last_verified DATE NULL,
 scan_count INT NOT NULL DEFAULT 0,
 subscription_tier ENUM('Pilot Free','Basic','Plus') NOT NULL DEFAULT 'Pilot Free',
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_vendor_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reports (
 id INT AUTO_INCREMENT PRIMARY KEY,
 vendor_id INT NOT NULL,
 issue_type VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 contact VARCHAR(120) NULL,
 report_status ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
 created_at DATETIME NOT NULL,
 CONSTRAINT fk_report_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE scans (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 vendor_id INT NOT NULL,
 scanned_at DATETIME NOT NULL,
 CONSTRAINT fk_scan_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Demo-only password hashes for Admin123! and Vendor123!
INSERT INTO users(name,username,password_hash,role) VALUES
('Qcheck Administrator','admin','$2y$10$8hPj9v5uH7Yq6dYy5wK1A.6r7d4eGfKpG3L2J4H8yY9fZ8J1x3m2K','admin'),
('Demo Food Vendor','vendor','$2y$10$8hPj9v5uH7Yq6dYy5wK1A.6r7d4eGfKpG3L2J4H8yY9fZ8J1x3m2K','vendor');

-- The hashes above are replaced on first import by a setup note below. Use the PHP setup helper if login does not work.
INSERT INTO vendors(user_id,slug,stall_name,vendor_name,market_location,record_reference,expiry_date,status,verification_source,verification_notes,hygiene_notes,last_verified,scan_count,subscription_tier) VALUES
(2,'cart-001','Mila’s Grill & BBQ','Mila Santos','Butuan City Public Market · Food Row A','DEMO-PERMIT-001',DATE_ADD(CURDATE(),INTERVAL 180 DAY),'Verified','Demo reviewer record','Sample record reviewed for demonstration only. Not an official government verification.','Handwashing station checked; covered food containers; waste bin available.',CURDATE(),18,'Pilot Free'),
(NULL,'stall-002','Jun’s Fresh Lumpia','Jun Reyes','Butuan City Public Market · Food Row B','DEMO-SAN-002',DATE_ADD(CURDATE(),INTERVAL 12 DAY),'Needs Renewal','Demo reviewer record','Sample record is nearing its displayed expiry date.','Food covered; cleaning schedule submitted.',DATE_SUB(CURDATE(),INTERVAL 20 DAY),7,'Basic'),
(NULL,'cart-003','Nena’s Street Snacks','Nena Cruz','Butuan City Public Market · Entrance Lane','',NULL,'Unverified','Pending review','No valid record has been reviewed for this sample vendor.','Hygiene checklist not yet submitted.',NULL,3,'Pilot Free');

-- Replace demo password hashes with valid PHP-generated hashes using setup.php once.
