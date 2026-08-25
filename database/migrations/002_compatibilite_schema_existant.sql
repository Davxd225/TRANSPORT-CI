-- TransportCI - Phase 2 : compatibilite avec le schema historique
-- Cette migration preserve les tables et donnees existantes.
-- Elle doit etre executee apres 001_phase2_transportci.sql.

USE `transport-ci`;

-- Les anciennes tables MyISAM ne supportent pas les relations FK.
ALTER TABLE users ENGINE = InnoDB;
ALTER TABLE companies ENGINE = InnoDB;
ALTER TABLE trips ENGINE = InnoDB;
ALTER TABLE bookings ENGINE = InnoDB;
ALTER TABLE payments ENGINE = InnoDB;
ALTER TABLE auth_tokens ENGINE = InnoDB;

ALTER TABLE companies
    ADD COLUMN logo_url VARCHAR(500) NULL AFTER logo,
    ADD COLUMN rating DECIMAL(2,1) NOT NULL DEFAULT 0.0 AFTER logo_url,
    ADD COLUMN reviews_count INT NOT NULL DEFAULT 0 AFTER rating,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER reviews_count,
    ADD COLUMN updated_at DATETIME NULL AFTER created_at;

UPDATE companies
SET logo_url = logo
WHERE logo_url IS NULL AND logo IS NOT NULL;

UPDATE companies
SET updated_at = COALESCE(updated_at, created_at, NOW())
WHERE updated_at IS NULL;

-- Tables compagnie et gares.
CREATE TABLE IF NOT EXISTS company_users (
    company_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('owner', 'agent') NOT NULL DEFAULT 'agent',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (company_id, user_id),
    KEY idx_company_users_user (user_id),
    CONSTRAINT fk_company_users_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_company_users_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    city VARCHAR(100) NOT NULL,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_station_company_name (company_id, name),
    KEY idx_stations_city (city),
    CONSTRAINT fk_stations_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Une gare historique par ville et compagnie pour rattacher les trajets existants.
INSERT IGNORE INTO stations (company_id, city, name)
SELECT DISTINCT company_id, departure_city, CONCAT('Gare principale - ', departure_city)
FROM trips;

INSERT IGNORE INTO stations (company_id, city, name)
SELECT DISTINCT company_id, arrival_city, CONCAT('Gare principale - ', arrival_city)
FROM trips;

CREATE TABLE IF NOT EXISTS buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    registration_number VARCHAR(30) NOT NULL,
    label VARCHAR(100) NULL,
    bus_type ENUM('VIP', 'Climatisé', 'Classique') NOT NULL DEFAULT 'Classique',
    total_seats INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_buses_registration (registration_number),
    CONSTRAINT fk_buses_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bus_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    seat_row INT NULL,
    seat_column VARCHAR(5) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_bus_seat (bus_id, seat_number),
    CONSTRAINT fk_bus_seats_bus FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Extension des trajets historiques sans perte de leurs donnees.
ALTER TABLE trips
    ADD COLUMN bus_id INT NULL AFTER company_id,
    ADD COLUMN departure_station_id INT NULL AFTER arrival_city,
    ADD COLUMN arrival_station_id INT NULL AFTER departure_station_id,
    ADD COLUMN departure_date DATE NULL AFTER arrival_station_id,
    ADD COLUMN arrival_date DATE NULL AFTER departure_date,
    ADD COLUMN status ENUM('brouillon', 'publie', 'termine', 'annule') NOT NULL DEFAULT 'publie' AFTER available_seats,
    ADD COLUMN updated_at DATETIME NULL AFTER created_at;

UPDATE trips t
JOIN stations s
  ON s.company_id = t.company_id
 AND s.city = t.departure_city
SET t.departure_station_id = s.id
WHERE t.departure_station_id IS NULL;

UPDATE trips t
JOIN stations s
  ON s.company_id = t.company_id
 AND s.city = t.arrival_city
SET t.arrival_station_id = s.id
WHERE t.arrival_station_id IS NULL;

UPDATE trips
SET departure_date = COALESCE(departure_date, DATE(created_at), CURRENT_DATE),
    arrival_date = COALESCE(arrival_date, DATE(created_at), CURRENT_DATE),
    updated_at = COALESCE(updated_at, created_at, NOW())
WHERE departure_date IS NULL
   OR arrival_date IS NULL
   OR updated_at IS NULL;

ALTER TABLE trips
    MODIFY departure_station_id INT NOT NULL,
    MODIFY arrival_station_id INT NOT NULL,
    MODIFY departure_date DATE NOT NULL,
    MODIFY arrival_date DATE NOT NULL,
    ADD KEY idx_trips_stations_date (departure_station_id, arrival_station_id, departure_date),
    ADD CONSTRAINT fk_trips_departure_station FOREIGN KEY (departure_station_id) REFERENCES stations(id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_trips_arrival_station FOREIGN KEY (arrival_station_id) REFERENCES stations(id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_trips_bus FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE SET NULL;

-- Extension des reservations historiques.
ALTER TABLE bookings
    ADD COLUMN client_id INT NULL AFTER id,
    ADD COLUMN total_price DECIMAL(10,2) NULL AFTER reservation_code,
    ADD COLUMN updated_at DATETIME NULL AFTER created_at;

UPDATE bookings b
JOIN trips t ON t.id = b.trip_id
SET b.total_price = COALESCE(b.total_price, t.price),
    b.updated_at = COALESCE(b.updated_at, b.created_at, NOW())
WHERE b.total_price IS NULL OR b.updated_at IS NULL;

ALTER TABLE bookings
    MODIFY total_price DECIMAL(10,2) NOT NULL,
    ADD KEY idx_bookings_client (client_id, created_at),
    ADD CONSTRAINT fk_bookings_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_bookings_trip FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE RESTRICT;

ALTER TABLE payments
    ADD COLUMN paid_at DATETIME NULL AFTER transaction_id,
    ADD CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE;

-- Billets : on conserve les colonnes historiques et on ajoute le lien reservation.
ALTER TABLE tickets
    ADD COLUMN booking_id INT NULL AFTER id,
    ADD COLUMN qr_payload VARCHAR(255) NULL AFTER booking_id,
    ADD COLUMN validated_at DATETIME NULL AFTER scanned_at,
    ADD COLUMN validated_by INT NULL AFTER validated_at;

-- Le QR est rempli seulement pour les nouveaux billets afin de ne pas inventer
-- de reservation pour d'anciens tickets.
ALTER TABLE tickets
    ADD KEY idx_tickets_booking (booking_id),
    ADD CONSTRAINT fk_tickets_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_tickets_validator FOREIGN KEY (validated_by) REFERENCES users(id) ON DELETE SET NULL;

-- Avis et tags.
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL UNIQUE,
    client_id INT NOT NULL,
    company_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    KEY idx_reviews_company (company_id),
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS review_tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS review_tag_assignments (
    review_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (review_id, tag_id),
    CONSTRAINT fk_review_tag_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_tag_tag FOREIGN KEY (tag_id) REFERENCES review_tags(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO review_tags (label) VALUES
    ('Car propre'),
    ('Départ à l’heure'),
    ('Conduite prudente'),
    ('Retard'),
    ('Panne');

-- Relations manquantes de la table de tokens historique.
ALTER TABLE auth_tokens
    ADD CONSTRAINT fk_auth_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
