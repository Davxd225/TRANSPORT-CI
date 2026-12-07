-- ============================================================
-- 🌱 Seed Script - Données de Test TransportCI
-- ============================================================
-- Ce script peuple la base de données avec des données réalistes
-- pour tester l'application complète.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. VILLES
-- ============================================================
INSERT INTO villes (id, nom, region, is_active, created_at, updated_at) VALUES
(1, 'Abidjan', 'District Autonome d''Abidjan', 1, NOW(), NOW()),
(2, 'Yamoussoukro', 'District Autonome de Yamoussoukro', 1, NOW(), NOW()),
(3, 'Bouaké', 'Vallée du Bandama', 1, NOW(), NOW()),
(4, 'Korhogo', 'Savanes', 1, NOW(), NOW()),
(5, 'San-Pédro', 'Bas-Sassandra', 1, NOW(), NOW()),
(6, 'Daloa', 'Sassandra-Marahoué', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE nom=VALUES(nom);

-- ============================================================
-- 2. COMPAGNIES
-- ============================================================
INSERT INTO companies (id, name, logo_url, rating, reviews_count, is_active, created_at, updated_at) VALUES
(1, 'UTB VIP Express', 'https://via.placeholder.com/150/FF6B00/FFFFFF?text=UTB', 4.5, 120, 1, NOW(), NOW()),
(2, 'STIF Transport', 'https://via.placeholder.com/150/0066CC/FFFFFF?text=STIF', 4.2, 85, 1, NOW(), NOW()),
(3, 'Gbaka Express', 'https://via.placeholder.com/150/009933/FFFFFF?text=Gbaka', 4.0, 65, 1, NOW(), NOW()),
(4, 'Ivoir Bus', 'https://via.placeholder.com/150/CC0066/FFFFFF?text=Ivoir', 3.8, 45, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- ============================================================
-- 3. GARES (STATIONS)
-- ============================================================
INSERT INTO stations (id, company_id, id_ville, city, name, address, quartier, latitude, longitude, is_active, created_at, updated_at) VALUES
-- UTB VIP Express
(1, 1, 1, 'Abidjan', 'Gare UTB Treichville', 'Boulevard de Marseille', 'Treichville', 5.2675, -3.9876, 1, NOW(), NOW()),
(2, 1, 2, 'Yamoussoukro', 'Gare UTB Yamoussoukro', 'Avenue de la République', 'Centre Ville', 6.8275, -5.2893, 1, NOW(), NOW()),
(3, 1, 3, 'Bouaké', 'Gare UTB Bouaké', 'Route de Korhogo', ' quartier Commerce', 7.6875, -5.0376, 1, NOW(), NOW()),

-- STIF Transport
(4, 2, 1, 'Abidjan', 'Gare STIF Adjame', 'Boulevard de la République', 'Adjamé', 5.3675, -4.0076, 1, NOW(), NOW()),
(5, 2, 2, 'Yamoussoukro', 'Gare STIF Yamoussoukro', 'Avenue Houphouët-Boigny', 'Centre', 6.8375, -5.2993, 1, NOW(), NOW()),
(6, 2, 4, 'Korhogo', 'Gare STIF Korhogo', 'Route de Ferkessédougou', 'Centre', 9.4575, -5.6376, 1, NOW(), NOW()),

-- Gbaka Express
(7, 3, 1, 'Abidjan', 'Gare Gbaka Plateau', 'Boulevard Carde', 'Plateau', 5.3275, -4.0276, 1, NOW(), NOW()),
(8, 3, 5, 'San-Pédro', 'Gare Gbaka San-Pédro', 'Avenue du Port', 'Centre', 4.7475, -6.5876, 1, NOW(), NOW()),

-- Ivoir Bus
(9, 4, 1, 'Abidjan', 'Gare Ivoir Bus Yopougon', 'Boulevard de l''Industrie', 'Yopougon', 5.3475, -4.0476, 1, NOW(), NOW()),
(10, 4, 6, 'Daloa', 'Gare Ivoir Bus Daloa', 'Route de Bouaflé', 'Centre', 6.8675, -6.4476, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- ============================================================
-- 4. BUS
-- ============================================================
INSERT INTO buses (id, company_id, registration_number, label, bus_type, total_seats, photo_url, is_active, created_at) VALUES
-- UTB VIP Express
(1, 1, 'CI-4852-ABJ', 'UTB Express 01', 'VIP', 32, 'https://via.placeholder.com/300x200/FF6B00/FFFFFF?text=Bus1', 1, NOW()),
(2, 1, 'CI-4853-ABJ', 'UTB Express 02', 'VIP', 32, 'https://via.placeholder.com/300x200/FF6B00/FFFFFF?text=Bus2', 1, NOW()),
(3, 1, 'CI-4854-ABJ', 'UTB Climatisé 01', 'Climatisé', 44, 'https://via.placeholder.com/300x200/FF6B00/FFFFFF?text=Bus3', 1, NOW()),

-- STIF Transport
(4, 2, 'CI-5201-ABJ', 'STIF Comfort 01', 'Climatisé', 44, 'https://via.placeholder.com/300x200/0066CC/FFFFFF?text=Bus4', 1, NOW()),
(5, 2, 'CI-5202-ABJ', 'STIF Comfort 02', 'Climatisé', 44, 'https://via.placeholder.com/300x200/0066CC/FFFFFF?text=Bus5', 1, NOW()),

-- Gbaka Express
(6, 3, 'CI-5301-ABJ', 'Gbaka Classique 01', 'Classique', 50, 'https://via.placeholder.com/300x200/009933/FFFFFF?text=Bus6', 1, NOW()),
(7, 3, 'CI-5302-ABJ', 'Gbaka Classique 02', 'Classique', 50, 'https://via.placeholder.com/300x200/009933/FFFFFF?text=Bus7', 1, NOW()),

-- Ivoir Bus
(8, 4, 'CI-5401-ABJ', 'Ivoir Bus 01', 'Climatisé', 44, 'https://via.placeholder.com/300x200/CC0066/FFFFFF?text=Bus8', 1, NOW())
ON DUPLICATE KEY UPDATE registration_number=VALUES(registration_number);

-- ============================================================
-- 5. SIEGES DES BUS (BUS_SEATS)
-- ============================================================
-- Pour le Bus 1 (UTB VIP - 32 sièges VIP)
INSERT INTO bus_seats (bus_id, seat_number, seat_row, seat_column, is_active) VALUES
(1, '1A', 1, 'A', 1), (1, '1B', 1, 'B', 1),
(1, '2A', 2, 'A', 1), (1, '2B', 2, 'B', 1),
(1, '3A', 3, 'A', 1), (1, '3B', 3, 'B', 1),
(1, '4A', 4, 'A', 1), (1, '4B', 4, 'B', 1),
(1, '5A', 5, 'A', 1), (1, '5B', 5, 'B', 1),
(1, '6A', 6, 'A', 1), (1, '6B', 6, 'B', 1),
(1, '7A', 7, 'A', 1), (1, '7B', 7, 'B', 1),
(1, '8A', 8, 'A', 1), (1, '8B', 8, 'B', 1)
ON DUPLICATE KEY UPDATE seat_number=VALUES(seat_number);

-- ============================================================
-- 6. TRAJETS (TRIPS)
-- ============================================================
INSERT INTO trips (id, company_id, bus_id, departure_station_id, arrival_station_id, departure_date, departure_time, arrival_date, arrival_time, price, available_seats, status, created_at, updated_at) VALUES
-- Abidjan -> Yamoussoukro (UTB VIP)
(1, 1, 1, 1, 2, CURDATE(), '08:00:00', CURDATE(), '10:30:00', 5000.00, 30, 'publie', NOW(), NOW()),
(2, 1, 1, 1, 2, CURDATE(), '14:00:00', CURDATE(), '16:30:00', 5000.00, 28, 'publie', NOW(), NOW()),
(3, 1, 2, 1, 2, CURDATE() + INTERVAL 1 DAY, '07:00:00', CURDATE() + INTERVAL 1 DAY, '09:30:00', 5000.00, 32, 'publie', NOW(), NOW()),

-- Abidjan -> Bouaké (UTB VIP)
(4, 1, 1, 1, 3, CURDATE(), '06:00:00', CURDATE(), '11:00:00', 8000.00, 29, 'publie', NOW(), NOW()),
(5, 1, 3, 1, 3, CURDATE(), '09:00:00', CURDATE(), '14:00:00', 7000.00, 40, 'publie', NOW(), NOW()),

-- Abidjan -> Yamoussoukro (STIF)
(6, 2, 4, 4, 5, CURDATE(), '07:30:00', CURDATE(), '10:00:00', 4500.00, 42, 'publie', NOW(), NOW()),
(7, 2, 5, 4, 5, CURDATE(), '13:00:00', CURDATE(), '15:30:00', 4500.00, 44, 'publie', NOW(), NOW()),

-- Abidjan -> Korhogo (STIF)
(8, 2, 4, 4, 6, CURDATE(), '05:00:00', CURDATE(), '12:00:00', 12000.00, 40, 'publie', NOW(), NOW()),

-- Abidjan -> San-Pédro (Gbaka)
(9, 3, 6, 7, 8, CURDATE(), '08:00:00', CURDATE(), '14:00:00', 9000.00, 48, 'publie', NOW(), NOW()),

-- Abidjan -> Daloa (Ivoir Bus)
(10, 4, 8, 9, 10, CURDATE(), '07:00:00', CURDATE(), '11:00:00', 7500.00, 42, 'publie', NOW(), NOW())
ON DUPLICATE KEY UPDATE departure_time=VALUES(departure_time);

-- ============================================================
-- 7. UTILISATEURS (USERS)
-- ============================================================
-- Mot de passe par défaut: Password123 (hash bcrypt)
INSERT INTO users (id, first_name, last_name, email, password_hash, role, id_ville, id_gare, phone_number, is_active, created_at, updated_at) VALUES
-- Assistant (Super Admin)
(1, 'Admin', 'Système', 'admin@transportci.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'assistant', NULL, NULL, '+2250707000001', 1, NOW(), NOW()),

-- Admin Ville Abidjan
(2, 'Kouassi', 'Jean', 'admin.abidjan@transportci.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_ville', 1, NULL, '+2250707000002', 1, NOW(), NOW()),

-- Admin Ville Bouaké
(3, 'Yao', 'Amani', 'admin.bouake@transportci.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_ville', 3, NULL, '+2250707000003', 1, NOW(), NOW()),

-- Chef de Gare Treichville
(4, 'Konan', 'Pierre', 'chef.treichville@transportci.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'chef_gare', 1, 1, '+2250707000004', 1, NOW(), NOW()),

-- Guichetier Treichville
(5, 'Kouamé', 'Marie', 'guichetier.treichville@transportci.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guichetier', 1, 1, '+2250707000005', 1, NOW(), NOW()),

-- Propriétaire UTB
(6, 'Touré', 'Moussa', 'owner@utb.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, NULL, '+2250707000006', 1, NOW(), NOW()),

-- Agent UTB
(7, 'Diallo', 'Ibrahim', 'agent@utb.ci', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', NULL, NULL, '+2250707000007', 1, NOW(), NOW()),

-- Clients de test
(8, 'Koffi', 'Aya', 'client1@gmail.com', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, NULL, '+2250707000101', 1, NOW(), NOW()),
(9, 'Assamoi', 'Kouame', 'client2@gmail.com', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, NULL, '+2250707000102', 1, NOW(), NOW()),
(10, 'Bamba', 'Fofana', 'client3@gmail.com', '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, NULL, '+2250707000103', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE email=VALUES(email);

-- ============================================================
-- 8. COMPANY_USERS (Relation utilisateurs-compagnies)
-- ============================================================
INSERT INTO company_users (company_id, user_id, role, created_at) VALUES
-- UTB VIP Express
(1, 6, 'owner', NOW()),
(1, 7, 'agent', NOW()),

-- STIF Transport
(2, 8, 'owner', NOW()),

-- Gbaka Express
(3, 9, 'owner', NOW()),

-- Ivoir Bus
(4, 10, 'owner', NOW())
ON DUPLICATE KEY UPDATE role=VALUES(role);

-- ============================================================
-- 9. RÉSERVATIONS DE TEST (BOOKINGS)
-- ============================================================
INSERT INTO bookings (id, client_id, trip_id, seat_number, passenger_name, passenger_phone, reservation_code, total_price, status, created_at, updated_at) VALUES
(1, 8, 1, '1A', 'Koffi Aya', '+2250707000101', 'RES-2026-001', 5000.00, 'confirmed', NOW(), NOW()),
(2, 9, 2, '2B', 'Assamoi Kouame', '+2250707000102', 'RES-2026-002', 5000.00, 'paid', NOW(), NOW())
ON DUPLICATE KEY UPDATE reservation_code=VALUES(reservation_code);

-- ============================================================
-- 10. PAIEMENTS DE TEST
-- ============================================================
INSERT INTO payments (id, booking_id, amount, payment_method, transaction_id, status, paid_at, created_at) VALUES
(1, 1, 5000.00, 'orange_money', 'TXN-2026-001', 'success', NOW(), NOW()),
(2, 2, 5000.00, 'wave', 'TXN-2026-002', 'success', NOW(), NOW())
ON DUPLICATE KEY UPDATE transaction_id=VALUES(transaction_id);

-- ============================================================
-- 11. TICKETS DE TEST
-- ============================================================
INSERT INTO tickets (id, booking_id, qr_payload, status, validated_at, validated_by, created_at) VALUES
(1, 1, 'QR-RES-2026-001-1A-UTB', 'valide', NULL, NULL, NOW()),
(2, 2, 'QR-RES-2026-002-2B-UTB', 'valide', NULL, NULL, NOW())
ON DUPLICATE KEY UPDATE qr_payload=VALUES(qr_payload);

-- ============================================================
-- 12. AVIS DE TEST
-- ============================================================
INSERT INTO reviews (id, booking_id, client_id, company_id, rating, comment, created_at, updated_at) VALUES
(1, 1, 8, 1, 5, 'Excellent service, bus confortable et départ à l''heure!', NOW(), NOW()),
(2, 2, 9, 1, 4, 'Très bon voyage, personnel accueillant.', NOW(), NOW())
ON DUPLICATE KEY UPDATE rating=VALUES(rating);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- RÉSUMÉ
-- ============================================================
-- Villes: 6
-- Compagnies: 4
-- Gares: 10
-- Bus: 8
-- Sièges: 16 (pour le bus 1)
-- Trajets: 10
-- Utilisateurs: 10
-- Réservations: 2
-- Paiements: 2
-- Tickets: 2
-- Avis: 2
-- ============================================================
