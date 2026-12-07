-- Plafond de flotte configurable par le proprietaire et equipements des cars.
-- Faire une sauvegarde de la base avant execution.

ALTER TABLE companies
    ADD COLUMN max_buses SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER is_active;

ALTER TABLE buses
    ADD COLUMN bus_features TEXT NULL AFTER bus_type;