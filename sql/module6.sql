USE agrieco;

CREATE TABLE IF NOT EXISTS non_vendu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit VARCHAR(100) NOT NULL,
    quantite_kg DECIMAL(8,2) NOT NULL,
    date_limite DATE NOT NULL,
    image VARCHAR(255) NULL,
    statut ENUM('disponible', 'epuise', 'expire') NOT NULL DEFAULT 'disponible',
    alerte_envoyee TINYINT(1) NOT NULL DEFAULT 0,
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    id_agriculteur INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_agriculteur) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS demande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quantite_kg DECIMAL(8,2) NOT NULL,
    statut ENUM('en_attente', 'acceptee', 'refusee', 'retiree') NOT NULL DEFAULT 'en_attente',
    code_retrait VARCHAR(12) NULL UNIQUE,
    date_retrait DATETIME NULL,
    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    id_non_vendu INT NOT NULL,
    id_association INT NOT NULL,
    FOREIGN KEY (id_non_vendu) REFERENCES non_vendu(id) ON DELETE CASCADE,
    FOREIGN KEY (id_association) REFERENCES users(id) ON DELETE CASCADE
);

-- Métier 1 : bon de retrait avec QR code (en_attente -> acceptee -> retiree)
ALTER TABLE demande MODIFY COLUMN statut ENUM('en_attente', 'acceptee', 'refusee', 'retiree') NOT NULL DEFAULT 'en_attente';
ALTER TABLE demande ADD COLUMN IF NOT EXISTS code_retrait VARCHAR(12) NULL UNIQUE;
ALTER TABLE demande ADD COLUMN IF NOT EXISTS date_retrait DATETIME NULL;

-- Métier 2 : notifications par e-mail (alertes d'expiration envoyées une seule fois)
ALTER TABLE non_vendu ADD COLUMN IF NOT EXISTS alerte_envoyee TINYINT(1) NOT NULL DEFAULT 0;

-- Métier 3 : carte des dons et tri par distance (Leaflet + Haversine)
ALTER TABLE non_vendu ADD COLUMN IF NOT EXISTS latitude DECIMAL(9,6) NULL;
ALTER TABLE non_vendu ADD COLUMN IF NOT EXISTS longitude DECIMAL(9,6) NULL;

-- Notifications dans le site (cloche du menu)
CREATE TABLE IF NOT EXISTS notification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message VARCHAR(255) NOT NULL,
    page VARCHAR(50) NOT NULL,
    lue TINYINT(1) NOT NULL DEFAULT 0,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    id_user INT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
);
