-- ============================================
-- RaktSetu - Database Changes
-- Run this file in phpMyAdmin (SQL tab) on database: bloodbank
-- ============================================

-- PHASE 3: SQL VIEW for blood requests with recipient and hospital details
CREATE OR REPLACE VIEW v_blood_requests AS
SELECT b.request_id,
       b.recipient_id,
       r.name AS recipient_name,
       r.phone AS recipient_phone,
       h.hospital_name,
       b.blood_group,
       b.units_needed,
       b.request_date,
       b.status
FROM blood_request b
JOIN recipient r ON b.recipient_id = r.recipient_id
LEFT JOIN hospital h ON r.hospital_id = h.hospital_id;

-- PHASE 3: Indexes on frequently searched / filtered columns
CREATE INDEX idx_donor_blood_group ON donor(blood_group);
CREATE INDEX idx_donor_phone ON donor(phone);
CREATE INDEX idx_recipient_blood_group ON recipient(blood_group);
CREATE INDEX idx_request_status ON blood_request(status);
CREATE INDEX idx_donation_date ON donation(donation_date);

-- PHASE 5: Separate users table for public user signup/login (role='user' by default)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
