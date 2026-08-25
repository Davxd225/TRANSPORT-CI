USE `transport-ci`;

ALTER TABLE users
    ADD COLUMN google_subject VARCHAR(190) NULL AFTER email,
    ADD UNIQUE KEY uq_users_google_subject (google_subject);