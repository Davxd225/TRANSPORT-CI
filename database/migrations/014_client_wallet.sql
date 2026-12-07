CREATE TABLE IF NOT EXISTS client_wallet (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_client_wallet_client (client_id),
    CONSTRAINT fk_client_wallet_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS client_wallet_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    wallet_id INT UNSIGNED NOT NULL,
    transaction_type ENUM('top_up', 'payment', 'refund', 'adjustment') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'success', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    payment_method VARCHAR(40) NULL,
    provider_reference VARCHAR(120) NULL,
    description VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    KEY idx_client_wallet_transactions_wallet_date (wallet_id, created_at),
    UNIQUE KEY uq_client_wallet_provider_reference (provider_reference),
    CONSTRAINT fk_client_wallet_transactions_wallet
        FOREIGN KEY (wallet_id) REFERENCES client_wallet(id) ON DELETE CASCADE
) ENGINE=InnoDB;
