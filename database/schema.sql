CREATE DATABASE IF NOT EXISTS smart_courier_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_courier_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS chatbot_logs;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS staff_daily_summaries;
DROP TABLE IF EXISTS payment_transactions;
DROP TABLE IF EXISTS package_locations;
DROP TABLE IF EXISTS package_eta_predictions;
DROP TABLE IF EXISTS package_status_history;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS offers;
DROP TABLE IF EXISTS pricing_rules;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_key VARCHAR(50) NOT NULL UNIQUE,
    role_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    driver_live_sharing TINYINT(1) NOT NULL DEFAULT 0,
    created_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
    CONSTRAINT fk_users_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE pricing_rules (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    base_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    per_km_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    per_kg_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    effective_from DATE NOT NULL,
    effective_to DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pricing_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE offers (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('PERCENT','FLAT') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_offers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE packages (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tracking_code VARCHAR(40) NOT NULL UNIQUE,
    customer_id BIGINT NOT NULL,
    staff_id BIGINT NOT NULL,
    driver_id BIGINT NULL,
    sender_name VARCHAR(150) NOT NULL,
    sender_phone VARCHAR(30) NULL,
    sender_address TEXT NOT NULL,
    receiver_name VARCHAR(150) NOT NULL,
    receiver_phone VARCHAR(30) NULL,
    receiver_address TEXT NOT NULL,
    package_weight_kg DECIMAL(8,2) NOT NULL,
    distance_km DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    fee_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    final_amount DECIMAL(10,2) NOT NULL,
    offer_id BIGINT NULL,
    payment_status ENUM('UNPAID','PAID','REFUNDED') NOT NULL DEFAULT 'UNPAID',
    delivery_status ENUM('CREATED','PICKED','IN_TRANSIT','DELIVERED','CANCELLED') NOT NULL DEFAULT 'CREATED',
    ai_eta_minutes INT NULL,
    ai_eta_confidence DECIMAL(5,2) NULL,
    ai_traffic_level ENUM('LOW','MEDIUM','HIGH') NULL,
    expected_delivery_at DATETIME NULL,
    delivered_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pkg_customer FOREIGN KEY (customer_id) REFERENCES users(id),
    CONSTRAINT fk_pkg_staff FOREIGN KEY (staff_id) REFERENCES users(id),
    CONSTRAINT fk_pkg_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_pkg_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE SET NULL,
    INDEX idx_packages_driver_status (driver_id, delivery_status),
    INDEX idx_packages_customer (customer_id),
    INDEX idx_packages_status (delivery_status),
    INDEX idx_packages_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE package_status_history (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    package_id BIGINT NOT NULL,
    status ENUM('CREATED','PICKED','IN_TRANSIT','DELIVERED','CANCELLED') NOT NULL,
    note VARCHAR(255) NULL,
    updated_by BIGINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_status_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
    CONSTRAINT fk_status_user FOREIGN KEY (updated_by) REFERENCES users(id),
    INDEX idx_status_package_time (package_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE package_eta_predictions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    package_id BIGINT NOT NULL,
    distance_km DECIMAL(8,2) NOT NULL,
    simulated_traffic_level ENUM('LOW','MEDIUM','HIGH') NOT NULL,
    historical_factor DECIMAL(8,2) NOT NULL,
    predicted_minutes INT NOT NULL,
    confidence_score DECIMAL(5,2) NOT NULL,
    model_source ENUM('RULE_BASED','GEMINI') NOT NULL DEFAULT 'RULE_BASED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_eta_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
    INDEX idx_eta_package_time (package_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE package_locations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    package_id BIGINT NOT NULL,
    driver_id BIGINT NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    speed_kmph DECIMAL(8,2) NULL,
    heading_deg DECIMAL(8,2) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_loc_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
    CONSTRAINT fk_loc_driver FOREIGN KEY (driver_id) REFERENCES users(id),
    INDEX idx_loc_package_time (package_id, created_at),
    INDEX idx_loc_driver_time (driver_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE payment_transactions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    package_id BIGINT NOT NULL,
    customer_id BIGINT NOT NULL,
    provider ENUM('STRIPE','PAYHERE') NOT NULL DEFAULT 'STRIPE',
    provider_reference VARCHAR(150) NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'LKR',
    status ENUM('PENDING','SUCCESS','FAILED','REFUNDED') NOT NULL DEFAULT 'PENDING',
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pay_package FOREIGN KEY (package_id) REFERENCES packages(id),
    CONSTRAINT fk_pay_customer FOREIGN KEY (customer_id) REFERENCES users(id),
    INDEX idx_pay_customer (customer_id),
    INDEX idx_pay_package_status (package_id, status)
) ENGINE=InnoDB;

CREATE TABLE staff_daily_summaries (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    staff_id BIGINT NOT NULL,
    summary_date DATE NOT NULL,
    total_packages INT NOT NULL DEFAULT 0,
    delivered_count INT NOT NULL DEFAULT 0,
    pending_count INT NOT NULL DEFAULT 0,
    ai_summary_text TEXT NOT NULL,
    model_source ENUM('RULE_BASED','GEMINI') NOT NULL DEFAULT 'RULE_BASED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_staff_day (staff_id, summary_date),
    CONSTRAINT fk_summary_staff FOREIGN KEY (staff_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE chatbot_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    model_source ENUM('RULE_BASED','GEMINI') NOT NULL DEFAULT 'RULE_BASED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_chat_user_time (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_reset_user (user_id),
    INDEX idx_password_reset_expires (expires_at)
) ENGINE=InnoDB;

INSERT INTO roles (role_key, role_name) VALUES
('ADMIN', 'Administrator'),
('STAFF', 'Staff'),
('DRIVER', 'Driver'),
('CUSTOMER', 'Customer');

INSERT INTO users (role_id, full_name, email, phone, password_hash, is_active, created_by)
SELECT r.id, 'System Admin', 'admin@smartcourier.local', '+94000000000',
       '$2y$10$QRcm6O.C15iOFrtpVZnWWOVdH57DKxvxE/Iv7/NjV.M..o7mfG7.S', 1, NULL
FROM roles r
WHERE r.role_key = 'ADMIN';

INSERT INTO pricing_rules (base_fee, per_km_fee, per_kg_fee, min_fee, effective_from, is_active, created_by)
SELECT 150.00, 35.00, 60.00, 250.00, CURDATE(), 1, u.id
FROM users u
JOIN roles r ON u.role_id = r.id
WHERE r.role_key = 'ADMIN'
LIMIT 1;
