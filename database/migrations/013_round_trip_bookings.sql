-- A return leg is stored under the same booking and payment as the outbound leg.
-- QR validation state is tracked independently so each leg can be boarded once.
ALTER TABLE bookings
    ADD COLUMN departure_station_id INT NULL AFTER trip_id,
    ADD COLUMN arrival_station_id INT NULL AFTER departure_station_id;

ALTER TABLE bookings
    MODIFY COLUMN status ENUM('pending', 'confirmed', 'paid', 'cancelled', 'used') NOT NULL DEFAULT 'pending';

UPDATE bookings b
INNER JOIN trips t ON t.id = b.trip_id
SET b.departure_station_id = COALESCE(b.departure_station_id, t.departure_station_id),
    b.arrival_station_id = COALESCE(b.arrival_station_id, t.arrival_station_id)
WHERE b.departure_station_id IS NULL OR b.arrival_station_id IS NULL;

ALTER TABLE tickets
    MODIFY COLUMN status ENUM('en_attente', 'payé', 'utilisé', 'annulé', 'valide', 'utilise', 'annule') NULL DEFAULT 'valide';

CREATE TABLE IF NOT EXISTS booking_return_legs (
    booking_id INT UNSIGNED NOT NULL PRIMARY KEY,
    trip_id INT UNSIGNED NOT NULL,
    departure_station_id INT UNSIGNED NOT NULL,
    arrival_station_id INT UNSIGNED NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    qr_payload VARCHAR(255) NOT NULL UNIQUE,
    ticket_status ENUM('valide', 'utilise', 'annule') NOT NULL DEFAULT 'valide',
    validated_at DATETIME NULL,
    validated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_booking_return_trip_seat (trip_id, seat_number),
    KEY idx_booking_return_trip (trip_id, ticket_status)
) ENGINE=InnoDB;
