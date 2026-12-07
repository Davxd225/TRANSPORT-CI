-- Unifie les classes de cars et conserve les deux capacités des cabines Premium.
-- À exécuter une seule fois après la migration 009.

ALTER TABLE buses
    MODIFY COLUMN bus_type VARCHAR(30) NOT NULL DEFAULT 'Ordinaire',
    ADD COLUMN gold_seats SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER total_seats,
    ADD COLUMN silver_seats SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER gold_seats;

UPDATE buses
SET bus_type = 'Ordinaire'
WHERE bus_type = 'Classique';
