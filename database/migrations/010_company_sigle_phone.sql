-- TransportCI - Migration 010 : Ajout sigle et contact_phone sur companies
-- Permet de stocker le sigle/abreviation de la compagnie et son téléphone de contact.

ALTER TABLE companies
    ADD COLUMN IF NOT EXISTS contact_email VARCHAR(255) NULL AFTER name;

ALTER TABLE companies
    ADD COLUMN IF NOT EXISTS sigle VARCHAR(10) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS contact_phone VARCHAR(30) NULL AFTER contact_email;
