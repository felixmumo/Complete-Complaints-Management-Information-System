-- =====================================================================
-- Anonymous Complaint Reporting System - Database Schema
-- Import this file into phpMyAdmin (or `mysql -u root -p < schema.sql`)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS complaint_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE complaint_system;

-- ---------------------------------------------------------------------
-- Complaints table
-- NOTE: no user name, email, phone, or IP address is stored anywhere,
-- so complaints cannot be traced back to the person who filed them.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS complaints (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    tracking_code   VARCHAR(12) NOT NULL UNIQUE,   -- given to the user so they can check status anonymously
    category        VARCHAR(100) NOT NULL,
    description     TEXT NOT NULL,
    latitude        DECIMAL(10,7) NOT NULL,
    longitude       DECIMAL(10,7) NOT NULL,
    address         VARCHAR(255) DEFAULT NULL,      -- reverse-geocoded label, best effort
    status          ENUM('pending','in_progress','referred','resolved','closed') NOT NULL DEFAULT 'pending',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Action / audit log for every complaint (status changes, referrals, notes)
-- This powers the "actions" feed in the dashboard.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS complaint_actions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id    INT NOT NULL,
    action_type     ENUM('status_change','referred','note') NOT NULL,
    old_status      VARCHAR(20) DEFAULT NULL,
    new_status      VARCHAR(20) DEFAULT NULL,
    referred_email  VARCHAR(150) DEFAULT NULL,      -- filled only when action_type = 'referred'
    notes           TEXT DEFAULT NULL,
    performed_by    VARCHAR(100) DEFAULT NULL,      -- admin username who did it
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Admin users (dashboard login)
-- Default login created below: username = admin / password = Admin@123
-- CHANGE THIS PASSWORD after first login (see README).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Password hash below corresponds to plaintext: Admin@123
-- (genuine bcrypt hash, cost 10 — fully compatible with PHP's password_verify())
-- CHANGE THIS PASSWORD after first login (see README) using admin/change_password.php
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2b$10$.ekUo70jXIsLIvLIGqkQXuEyd/6EaMUly/dXd5BCb.cthcoGm7J12')
ON DUPLICATE KEY UPDATE username = username;
