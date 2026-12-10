USE agrieco;

CREATE TABLE IF NOT EXISTS produit_chimique (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    type ENUM('engrais','pesticide','fongicide','herbicide','insecticide','autre') NOT NULL DEFAULT 'autre',
    coefficient_toxicite DECIMAL(8,3) NOT NULL DEFAULT 0,
    unite ENUM('kg','g','L','mL','unite') NOT NULL DEFAULT 'kg',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_produit_coef CHECK (coefficient_toxicite >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS declaration_chimique (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_agriculteur INT NOT NULL,
    parcelle_id INT NULL,
    parcelle_libelle VARCHAR(150) NOT NULL,
    nom_produit_agricole VARCHAR(120) NOT NULL DEFAULT 'Production générale',
    surface_ha DECIMAL(10,3) NOT NULL,
    date_declaration DATE NOT NULL,
    justificatif VARCHAR(255) NULL,
    statut ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
    motif_refus VARCHAR(255) NULL,
    score DECIMAL(12,4) NULL,
    note_eco CHAR(1) NULL,
    calcule_par INT NULL,
    calcule_le DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_decl_user FOREIGN KEY (id_agriculteur) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_decl_admin FOREIGN KEY (calcule_par) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT chk_decl_surface CHECK (surface_ha > 0),
    INDEX idx_decl_agri_date (id_agriculteur, date_declaration),
    INDEX idx_decl_statut_note (statut, note_eco)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS declaration_chimique_ligne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    declaration_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite DECIMAL(12,3) NOT NULL,
    coefficient_applique DECIMAL(8,3) NOT NULL,
    unite VARCHAR(10) NOT NULL,
    CONSTRAINT fk_ligne_decl FOREIGN KEY (declaration_id) REFERENCES declaration_chimique(id) ON DELETE CASCADE,
    CONSTRAINT fk_ligne_produit FOREIGN KEY (produit_id) REFERENCES produit_chimique(id) ON DELETE RESTRICT,
    CONSTRAINT chk_ligne_quantite CHECK (quantite > 0),
    INDEX idx_ligne_decl (declaration_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS traitement_produit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_agriculteur INT NOT NULL,
    parcelle_id INT NULL,
    parcelle_libelle VARCHAR(150) NOT NULL,
    nom_methode VARCHAR(120) NOT NULL,
    description TEXT NULL,
    frequence_arrosage VARCHAR(120) NULL,
    duree_developpement_jours INT NULL,
    periode_culture VARCHAR(120) NULL,
    date_debut DATE NULL,
    date_fin DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_methode_user FOREIGN KEY (id_agriculteur) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_duree CHECK (duree_developpement_jours IS NULL OR duree_developpement_jours > 0),
    INDEX idx_methode_agri (id_agriculteur),
    INDEX idx_methode_parcelle (parcelle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO produit_chimique (nom, type, coefficient_toxicite, unite, actif) VALUES
('Compost organique certifié', 'engrais', 0.200, 'kg', 1),
('Bouillie bordelaise (cuivre)', 'fongicide', 1.500, 'kg', 1),
('Engrais NPK minéral standard', 'engrais', 2.800, 'kg', 1),
('Herbicide foliaire synthétique', 'herbicide', 6.500, 'L', 1);
