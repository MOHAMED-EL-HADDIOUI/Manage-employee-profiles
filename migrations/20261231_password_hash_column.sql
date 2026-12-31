-- Run this once on an existing database before deploying the password-hashing update.
-- Take and verify a database backup first.
ALTER TABLE PERSONNE
    MODIFY PASSWORD_PERSONNE VARCHAR(255) NOT NULL;
