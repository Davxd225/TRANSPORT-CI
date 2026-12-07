-- Ajoute une photo facultative aux cars de la compagnie.
ALTER TABLE buses ADD COLUMN photo_url VARCHAR(500) NULL AFTER label;