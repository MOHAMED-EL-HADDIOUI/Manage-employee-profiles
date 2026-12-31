-- Apply once on an existing database only if the protected vehicle insertion page is used.
-- Use a verified database backup before applying.
CREATE TABLE IF NOT EXISTS AUTOMOBILE (
    IMM VARCHAR(30) PRIMARY KEY NOT NULL,
    MARQUE VARCHAR(120) NOT NULL,
    PRIX_LOC DECIMAL(10,2) NOT NULL,
    PHOTO VARCHAR(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
