-- OTP verifications table for mobile authentication flow
USE `transport-ci`;

CREATE TABLE IF NOT EXISTS otp_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    phone_number VARCHAR(30) NOT NULL,
    email VARCHAR(191) NULL,
    code VARCHAR(10) NOT NULL,
    expires_at DATETIME NOT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_otp_phone (phone_number),
    KEY idx_otp_code (code),
    KEY idx_otp_user (user_id)
) ENGINE=InnoDB;
