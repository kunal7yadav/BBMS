-- ==========================================================
-- RaktSetu Blood Bank Management System - Combined Migration
-- TiDB Cloud & MySQL/MariaDB compatible (single-action ALTERs)
-- Run this file in TiDB Cloud SQL Editor or phpMyAdmin on: bloodbank
-- ==========================================================

-- ----------------------------------------------------------
-- PHASE 1: Hospital Login & Donation/Donor Verification
-- ----------------------------------------------------------

CREATE TABLE IF NOT EXISTS hospital_login (
    hospital_login_id INT AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hospital_login_hospital
        FOREIGN KEY (hospital_id) REFERENCES hospital(hospital_id)
        ON DELETE CASCADE
);

ALTER TABLE donation ADD COLUMN verification_status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending';
ALTER TABLE donation ADD COLUMN verified_by INT NULL;
ALTER TABLE donation ADD COLUMN verified_at DATETIME NULL;
ALTER TABLE donation ADD COLUMN remarks VARCHAR(255) NULL;
ALTER TABLE donation ADD CONSTRAINT fk_donation_verified_by FOREIGN KEY (verified_by) REFERENCES hospital(hospital_id) ON DELETE SET NULL;

ALTER TABLE donor ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0;

-- Mark all existing historical donations and donors as Verified so old data keeps working
UPDATE donation SET verification_status = 'Verified' WHERE verification_status = 'Pending';
UPDATE donor SET is_verified = 1;

-- ----------------------------------------------------------
-- PHASE 2: Request Urgency, Required-by Date, Reason & View
-- ----------------------------------------------------------

ALTER TABLE blood_request ADD COLUMN urgency ENUM('Normal','Urgent','Emergency') NOT NULL DEFAULT 'Normal';
ALTER TABLE blood_request ADD COLUMN required_by DATE NULL;
ALTER TABLE blood_request ADD COLUMN reason VARCHAR(255) NULL;

CREATE OR REPLACE VIEW v_blood_requests AS
SELECT b.request_id,
       b.recipient_id,
       r.name AS recipient_name,
       r.phone AS recipient_phone,
       r.hospital_id,
       h.hospital_name,
       b.blood_group,
       b.units_needed,
       b.urgency,
       b.required_by,
       b.reason,
       b.request_date,
       b.status
FROM blood_request b
JOIN recipient r ON b.recipient_id = r.recipient_id
LEFT JOIN hospital h ON r.hospital_id = h.hospital_id;
