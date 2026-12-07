-- Ajoute une photo de profil facultative aux utilisateurs.
ALTER TABLE users
    ADD COLUMN profile_photo_url VARCHAR(500) NULL AFTER phone_number;