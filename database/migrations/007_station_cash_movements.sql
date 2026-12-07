USE `transport-ci`;

CREATE TABLE IF NOT EXISTS station_cash_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    station_id INT NOT NULL,
    user_id INT NOT NULL,
    direction ENUM('in', 'out') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    reason VARCHAR(190) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_station_cash_station_date (station_id, created_at),
    CONSTRAINT chk_station_cash_amount CHECK (amount > 0),
    CONSTRAINT fk_station_cash_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE,
    CONSTRAINT fk_station_cash_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;