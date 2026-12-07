-- Données de test pour les VILLES et GARES
-- À exécuter après les migrations

USE `transport-ci`;

-- ============================================================================
-- Insertion des villes de Côte d'Ivoire
-- ============================================================================
INSERT INTO villes (nom, region) VALUES
('Abidjan', 'Lagunes'),
('Yamoussoukro', 'Lacs'),
('Bouaké', 'Vallée du Bandama'),
('Daloa', 'Haut-Sassandra'),
('San-Pédro', 'Bas-Sassandra'),
('Korhogo', 'Savanes'),
('Man', 'Montagnes'),
('Gagnoa', 'Forêts');

-- ============================================================================
-- Insertion des gares pour la ville d'ABIDJAN
-- ============================================================================
-- Supposant que company_id = 1 (la première compagnie)
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Abidjan', 'Gare Centrale Abidjan', 1, 'Plateau', '01 BP 1000, Abidjan 01', 1),
(1, 'Abidjan', 'Gare Marcory', 1, 'Marcory', 'Avenue Giscard d''Estaing, Marcory', 1),
(1, 'Abidjan', 'Gare Treichville', 1, 'Treichville', 'Boulevard de la République, Treichville', 1),
(1, 'Abidjan', 'Gare Yopougon', 1, 'Yopougon', 'Rue de la Station, Yopougon', 1),
(1, 'Abidjan', 'Gare Cocody', 1, 'Cocody', 'Avenue de la Corniche, Cocody', 1);

-- ============================================================================
-- Insertion des gares pour la ville de YAMOUSSOUKRO
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Yamoussoukro', 'Gare Centrale Yamoussoukro', 2, 'Centre-ville', '01 BP 500, Yamoussoukro', 1),
(1, 'Yamoussoukro', 'Gare Nord Yamoussoukro', 2, 'Nord', 'Route du Nord, Yamoussoukro', 1);

-- ============================================================================
-- Insertion des gares pour la ville de BOUAKÉ
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Bouaké', 'Gare Centrale Bouaké', 3, 'Centre-ville', '01 BP 100, Bouaké', 1),
(1, 'Bouaké', 'Gare Est Bouaké', 3, 'Est', 'Rue de l''Est, Bouaké', 1);

-- ============================================================================
-- Insertion des gares pour la ville de DALOA
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Daloa', 'Gare Centrale Daloa', 4, 'Centre-ville', '01 BP 50, Daloa', 1);

-- ============================================================================
-- Insertion des gares pour la ville de SAN-PÉDRO
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'San-Pédro', 'Gare San-Pédro', 5, 'Centre-ville', '01 BP 25, San-Pédro', 1);

-- ============================================================================
-- Insertion des gares pour la ville de KORHOGO
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Korhogo', 'Gare Centrale Korhogo', 6, 'Centre-ville', '01 BP 75, Korhogo', 1);

-- ============================================================================
-- Insertion des gares pour la ville de MAN
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Man', 'Gare Man', 7, 'Centre-ville', '01 BP 30, Man', 1);

-- ============================================================================
-- Insertion des gares pour la ville de GAGNOA
-- ============================================================================
INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES
(1, 'Gagnoa', 'Gare Gagnoa', 8, 'Centre-ville', '01 BP 40, Gagnoa', 1);

-- ============================================================================
-- Insertion d'un Assistant (Super Admin) de test
-- ============================================================================
-- Email: assistant@transportci.local
-- Mot de passe temporaire: TemporaryPass123! (à changer au premier login)
INSERT INTO users (first_name, last_name, email, password_hash, role, is_active, created_by) VALUES
('Admin', 'Transport', 'assistant@transportci.local', '$2y$10$HASHEDPASSWORD', 'assistant', 1, NULL);

-- ============================================================================
-- Instructions pour tester
-- ============================================================================
-- 1. Se connecter comme Assistant avec les données ci-dessus
-- 2. Créer un Administrateur de Ville pour Abidjan
-- 3. Cet Admin de Ville peut ensuite créer des Chefs de Gare
-- 4. Chaque Chef de Gare peut créer des Guichetiers
