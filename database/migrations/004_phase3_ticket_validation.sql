-- ============================================================
-- PHASE 3 : MIGRATION POUR LA VALIDATION DES BILLETS
-- ============================================================
-- Crée la table ticket_validations pour enregistrer les scans
-- 
-- À exécuter dans phpmyadmin ou via MySQL CLI après la Phase 2
-- 
-- ============================================================

-- ============================================================
-- TABLE: ticket_validations
-- ============================================================
-- Enregistre chaque scan/validation de billet par un guichetier

CREATE TABLE IF NOT EXISTS ticket_validations (
    id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'Identifiant unique du scan',
    
    -- Relations
    ticket_id INT NOT NULL COMMENT 'Référence au billet validé',
    guichetier_id INT NOT NULL COMMENT 'Guichetier qui a scanné',
    station_id INT NOT NULL COMMENT 'Gare où le scan a eu lieu',
    
    -- Timestamps
    validated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Heure exacte du scan',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Enregistrement créé',
    
    -- Métadonnées de sécurité
    ip_address VARCHAR(45) COMMENT 'Adresse IP du scan',
    device_info VARCHAR(255) COMMENT 'User-Agent du navigateur',
    
    -- Indices pour les performances
    KEY idx_ticket_id (ticket_id),
    KEY idx_guichetier_id (guichetier_id),
    KEY idx_station_id (station_id),
    KEY idx_validated_at (validated_at),
    KEY idx_created_at (created_at),
    KEY idx_guichetier_date (guichetier_id, DATE(created_at)),
    
    -- Contraintes de clés étrangères
    CONSTRAINT fk_validation_ticket FOREIGN KEY (ticket_id) 
        REFERENCES tickets(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_validation_guichetier FOREIGN KEY (guichetier_id) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_validation_station FOREIGN KEY (station_id) 
        REFERENCES stations(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Historique des validations de billets par les guichetiers';


-- ============================================================
-- TABLE: ticket_validations_errors (Optionnel)
-- ============================================================
-- Enregistre les détails des tentatives échouées de scan

CREATE TABLE IF NOT EXISTS ticket_validations_errors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    
    -- Infos du scan
    guichetier_id INT NOT NULL,
    station_id INT NOT NULL,
    
    -- Raison de l'erreur
    error_type ENUM(
        'already_scanned',  -- Billet déjà scanné
        'invalid',          -- Billet inexistant ou expiré
        'expired',          -- Vol expiré
        'invalid_station',  -- Mauvaise station d'arrivée
        'unknown'           -- Erreur inconnue
    ) NOT NULL DEFAULT 'unknown',
    
    error_message VARCHAR(255),
    scanned_code VARCHAR(100) COMMENT 'Code qui a été scanné',
    
    -- Timestamps
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    -- Indices
    KEY idx_guichetier_id (guichetier_id),
    KEY idx_station_id (station_id),
    KEY idx_error_type (error_type),
    KEY idx_created_at (created_at),
    
    -- Contraintes
    CONSTRAINT fk_error_guichetier FOREIGN KEY (guichetier_id) 
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_error_station FOREIGN KEY (station_id) 
        REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Enregistre les erreurs de validation pour analyse et audit';


-- ============================================================
-- TABLE: guichetier_sessions (Optionnel)
-- ============================================================
-- Enregistre les sessions de travail de chaque guichetier

CREATE TABLE IF NOT EXISTS guichetier_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    
    guichetier_id INT NOT NULL,
    guichet_numero VARCHAR(50) COMMENT 'Numéro du guichet utilisé',
    
    login_time TIMESTAMP NOT NULL,
    logout_time TIMESTAMP NULL,
    
    total_scans INT DEFAULT 0,
    successful_scans INT DEFAULT 0,
    failed_scans INT DEFAULT 0,
    
    -- Indices
    KEY idx_guichetier_id (guichetier_id),
    KEY idx_login_time (login_time),
    
    -- Contraintes
    CONSTRAINT fk_session_guichetier FOREIGN KEY (guichetier_id) 
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Enregistre les sessions de travail des guichetiers';


-- ============================================================
-- VUES UTILES POUR LE REPORTING
-- ============================================================

-- Vue : Validation du jour par guichetier
CREATE OR REPLACE VIEW vw_daily_validation_stats AS
SELECT 
    u.id as guichetier_id,
    u.nom as guichetier_name,
    s.nom as station_name,
    DATE(v.created_at) as validation_date,
    COUNT(v.id) as total_scans,
    SUM(CASE WHEN v.validated_at IS NOT NULL THEN 1 ELSE 0 END) as successful,
    SUM(CASE WHEN v.validated_at IS NULL THEN 1 ELSE 0 END) as failed,
    ROUND(
        SUM(CASE WHEN v.validated_at IS NOT NULL THEN 1 ELSE 0 END) / 
        COUNT(v.id) * 100, 
        2
    ) as success_rate
FROM ticket_validations v
JOIN users u ON v.guichetier_id = u.id
JOIN stations s ON v.station_id = s.id
GROUP BY u.id, s.id, DATE(v.created_at);


-- Vue : Erreurs de validation par type
CREATE OR REPLACE VIEW vw_validation_errors_summary AS
SELECT 
    error_type,
    DATE(created_at) as error_date,
    COUNT(*) as error_count,
    ROUND(COUNT(*) / (
        SELECT COUNT(*) FROM ticket_validations_errors 
        WHERE DATE(created_at) = DATE(vw_validation_errors_summary.created_at)
    ) * 100, 2) as percentage
FROM ticket_validations_errors
GROUP BY error_type, DATE(created_at)
ORDER BY error_date DESC, error_count DESC;


-- ============================================================
-- TRIGGERS (Optionnel - pour l'audit)
-- ============================================================

-- Trigger : Enregistrer les sessions de guichetier
DELIMITER //

CREATE TRIGGER trg_log_guichetier_validation 
AFTER INSERT ON ticket_validations 
FOR EACH ROW 
BEGIN
    -- Mettre à jour les compteurs de session si nécessaire
    UPDATE guichetier_sessions 
    SET total_scans = total_scans + 1,
        successful_scans = successful_scans + CASE WHEN NEW.validated_at IS NOT NULL THEN 1 ELSE 0 END,
        failed_scans = failed_scans + CASE WHEN NEW.validated_at IS NULL THEN 1 ELSE 0 END
    WHERE guichetier_id = NEW.guichetier_id 
        AND logout_time IS NULL;
END //

DELIMITER ;


-- ============================================================
-- DONNÉES DE TEST (Optionnel)
-- ============================================================
-- À exécuter APRÈS avoir des données en base

-- Insérer quelques validations de test
/*
INSERT INTO ticket_validations (ticket_id, guichetier_id, station_id, validated_at, ip_address)
VALUES
    (1, 1, 1, NOW(), '192.168.1.100'),
    (2, 1, 1, NOW(), '192.168.1.100'),
    (3, 2, 1, NOW(), '192.168.1.101'),
    (4, 1, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), '192.168.1.100');

-- Insérer des erreurs de test
INSERT INTO ticket_validations_errors (guichetier_id, station_id, error_type, scanned_code)
VALUES
    (1, 1, 'already_scanned', 'QR-2026-0001'),
    (2, 1, 'invalid', 'QR-2026-9999'),
    (1, 1, 'expired', 'QR-2026-0002');
*/


-- ============================================================
-- NETTOYAGE DE SÉCURITÉ
-- ============================================================
-- Supprimer les validations de plus de 6 mois
-- À mettre en place comme tâche CRON

/*
CREATE PROCEDURE cleanup_old_validations()
BEGIN
    DELETE FROM ticket_validations 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);
    
    DELETE FROM ticket_validations_errors 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);
END;

-- Appeler tous les mois
-- CALL cleanup_old_validations();
*/

-- ============================================================
-- FIN DE LA MIGRATION PHASE 3
-- ============================================================
-- Statut: Prête pour production
-- 
-- À faire après l'exécution:
-- 1. Vérifier que les tables sont créées
-- 2. Intégrer le TicketValidationController
-- 3. Ajouter les routes dans public/index.php
-- 4. Tester avec les codes de mock
-- 5. Déployer en production
