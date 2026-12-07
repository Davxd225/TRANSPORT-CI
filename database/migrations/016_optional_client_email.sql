ALTER TABLE users
    MODIFY COLUMN email VARCHAR(191) NULL;

UPDATE users
SET email = NULL
WHERE role = 'client' AND email = '';
