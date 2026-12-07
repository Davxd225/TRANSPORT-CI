-- Notifications persistantes par utilisateur, actualisees par l'API de notification.
USE `transport-ci`;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(32) NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user_created (user_id, created_at),
    KEY idx_notifications_user_read_created (user_id, is_read, created_at)
) ENGINE=InnoDB;

SET @notifications_has_is_read = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notifications'
      AND COLUMN_NAME = 'is_read'
);
SET @notifications_add_is_read = IF(
    @notifications_has_is_read = 0,
    'ALTER TABLE notifications ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER type',
    'SELECT 1'
);
PREPARE notifications_migration_statement FROM @notifications_add_is_read;
EXECUTE notifications_migration_statement;
DEALLOCATE PREPARE notifications_migration_statement;

SET @notifications_has_read_at = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notifications'
      AND COLUMN_NAME = 'read_at'
);
SET @notifications_migrate_read_at = IF(
    @notifications_has_read_at > 0,
    'UPDATE notifications SET is_read = IF(read_at IS NULL, 0, 1)',
    'SELECT 1'
);
PREPARE notifications_migration_statement FROM @notifications_migrate_read_at;
EXECUTE notifications_migration_statement;
DEALLOCATE PREPARE notifications_migration_statement;