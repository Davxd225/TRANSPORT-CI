CREATE TABLE IF NOT EXISTS company_member_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    user_id INT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    actor_name VARCHAR(180) NOT NULL,
    actor_role VARCHAR(40) NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    logged_in_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME NULL,
    KEY idx_company_sessions_recent (company_id, last_seen_at),
    KEY idx_company_sessions_login (company_id, logged_in_at),
    KEY idx_company_sessions_role (company_id, actor_role, logged_in_at),
    CONSTRAINT fk_company_sessions_company
        FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_company_sessions_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO company_member_sessions
    (company_id, user_id, token_hash, actor_name, actor_role, logged_in_at, last_seen_at)
SELECT membership.company_id,
       app_user.id,
       auth_token.token_hash,
       TRIM(CONCAT(app_user.first_name, ' ', app_user.last_name)),
       CASE WHEN membership.membership_role = 'owner' THEN 'assistant' ELSE app_user.role END,
       auth_token.created_at,
       auth_token.created_at
FROM auth_tokens auth_token
INNER JOIN users app_user ON app_user.id = auth_token.user_id
INNER JOIN (
    SELECT company_user.user_id, company_user.company_id, company_user.role AS membership_role
    FROM company_users company_user
    UNION ALL
    SELECT station_user.id, station.company_id, NULL AS membership_role
    FROM users station_user
    INNER JOIN stations station ON station.id = station_user.id_gare
) membership ON membership.user_id = app_user.id
WHERE auth_token.expires_at > NOW();