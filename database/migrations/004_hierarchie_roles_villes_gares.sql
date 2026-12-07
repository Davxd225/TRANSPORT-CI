-- Migration 004 : Système hiérarchique de rôles et gestion des villes/gares
-- Ajoute la gestion des Villes, des Gares avec quartiers, et des rôles hiérarchiques

USE `transport-ci`;

-- ============================================================================
-- 1. Table VILLES
-- ============================================================================
CREATE TABLE IF NOT EXISTS villes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    region VARCHAR(100) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_villes_active (is_active)
) ENGINE=InnoDB;

-- ============================================================================
-- 2. Table GARES (modification du schéma existant pour ajouter le quartier)
-- ============================================================================
-- La table `stations` existe déjà. On la modifie pour ajouter id_ville et quartier
ALTER TABLE stations 
ADD COLUMN id_ville INT UNSIGNED NULL AFTER company_id,
ADD COLUMN quartier VARCHAR(100) NULL AFTER address,
ADD CONSTRAINT fk_stations_ville FOREIGN KEY (id_ville) REFERENCES villes(id) ON DELETE SET NULL;

-- ============================================================================
-- 3. Modification de la table USERS pour ajouter la hiérarchie de rôles
-- ============================================================================
ALTER TABLE users
ADD COLUMN id_ville INT UNSIGNED NULL AFTER role,
ADD COLUMN id_gare INT UNSIGNED NULL AFTER id_ville,
ADD COLUMN reset_token VARCHAR(64) NULL AFTER password_hash,
ADD COLUMN reset_token_expires_at DATETIME NULL AFTER reset_token,
ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at,
ADD CONSTRAINT fk_users_ville FOREIGN KEY (id_ville) REFERENCES villes(id) ON DELETE SET NULL,
ADD CONSTRAINT fk_users_gare FOREIGN KEY (id_gare) REFERENCES stations(id) ON DELETE SET NULL,
ADD CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

-- ============================================================================
-- 4. Mise à jour de l'énumération des rôles
-- ============================================================================
ALTER TABLE users 
MODIFY COLUMN role ENUM('assistant', 'admin_ville', 'chef_gare', 'guichetier', 'client', 'agent', 'admin') 
NOT NULL DEFAULT 'client';

-- ============================================================================
-- 5. Table de PERMISSIONS (pour une gestion fine des permissions)
-- ============================================================================
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role VARCHAR(50) NOT NULL,
    permission VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_role_permission (role, permission)
) ENGINE=InnoDB;

-- ============================================================================
-- 6. Insertion des permissions par rôle
-- ============================================================================
INSERT INTO role_permissions (role, permission, description) VALUES
-- Assistant (Super Admin)
('assistant', 'view_all_villes', 'Voir toutes les villes'),
('assistant', 'create_admin_ville', 'Créer un administrateur de ville'),
('assistant', 'view_all_companies', 'Voir toutes les compagnies'),
('assistant', 'view_all_gares', 'Voir toutes les gares'),
('assistant', 'view_all_users', 'Voir tous les utilisateurs'),

-- Admin Ville
('admin_ville', 'view_own_ville', 'Voir sa propre ville'),
('admin_ville', 'create_chef_gare', 'Créer un chef de gare'),
('admin_ville', 'view_ville_gares', 'Voir les gares de sa ville'),
('admin_ville', 'view_ville_users', 'Voir les utilisateurs de sa ville'),

-- Chef de Gare
('chef_gare', 'view_own_gare', 'Voir sa propre gare'),
('chef_gare', 'create_guichetier', 'Créer un guichetier'),
('chef_gare', 'view_gare_users', 'Voir les utilisateurs de sa gare'),
('chef_gare', 'view_gare_bookings', 'Voir les réservations de sa gare'),
('chef_gare', 'manage_gare_tickets', 'Gérer les billets de sa gare'),

-- Guichetier
('guichetier', 'scan_tickets', 'Scanner les billets'),
('guichetier', 'view_gare_bookings', 'Voir les réservations de sa gare'),
('guichetier', 'view_ticket_history', 'Voir l''historique des validations'),

-- Client
('client', 'book_trip', 'Réserver un trajet'),
('client', 'view_own_bookings', 'Voir ses réservations'),
('client', 'cancel_booking', 'Annuler une réservation'),
('client', 'submit_review', 'Soumettre un avis'),

-- Agent (compagnie)
('agent', 'view_company_trips', 'Voir les trajets de sa compagnie'),
('agent', 'create_trip', 'Créer un trajet'),
('agent', 'edit_trip', 'Modifier un trajet'),
('agent', 'view_company_bookings', 'Voir les réservations'),

-- Admin (compagnie)
('admin', 'view_company_data', 'Voir les données de sa compagnie'),
('admin', 'manage_company_users', 'Gérer les utilisateurs de sa compagnie'),
('admin', 'manage_company_trips', 'Gérer les trajets'),
('admin', 'manage_company_buses', 'Gérer les cars'),
('admin', 'manage_company_stations', 'Gérer les gares');

-- ============================================================================
-- 7. Index pour améliorer les performances
-- ============================================================================
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_id_ville ON users(id_ville);
CREATE INDEX idx_users_id_gare ON users(id_gare);
CREATE INDEX idx_users_reset_token ON users(reset_token);
CREATE INDEX idx_stations_id_ville ON stations(id_ville);
