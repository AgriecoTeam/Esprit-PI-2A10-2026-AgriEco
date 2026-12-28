-- Migration: AgriEco Module 6 (Anti-gaspillage & Notifications)
-- Based on sql/module6.sql, adapted with explicit InnoDB + utf8mb4_unicode_ci
-- and safe idempotent CREATE TABLE IF NOT EXISTS (no DROP/TRUNCATE).
-- Matches existing users.id column type: INT(11) NOT NULL (signed).

CREATE TABLE IF NOT EXISTS `non_vendu` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `produit` VARCHAR(100) NOT NULL,
    `quantite_kg` DECIMAL(8,2) NOT NULL,
    `date_limite` DATE NOT NULL,
    `image` VARCHAR(255) NULL DEFAULT NULL,
    `statut` ENUM('disponible', 'epuise', 'expire') NOT NULL DEFAULT 'disponible',
    `alerte_envoyee` TINYINT(1) NOT NULL DEFAULT 0,
    `latitude` DECIMAL(9,6) NULL DEFAULT NULL,
    `longitude` DECIMAL(9,6) NULL DEFAULT NULL,
    `id_agriculteur` INT(11) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_non_vendu_agriculteur` (`id_agriculteur`),
    KEY `idx_non_vendu_statut_date` (`statut`, `date_limite`),
    CONSTRAINT `fk_non_vendu_agriculteur`
        FOREIGN KEY (`id_agriculteur`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `demande` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `quantite_kg` DECIMAL(8,2) NOT NULL,
    `statut` ENUM('en_attente', 'acceptee', 'refusee', 'retiree') NOT NULL DEFAULT 'en_attente',
    `code_retrait` VARCHAR(12) NULL DEFAULT NULL,
    `date_retrait` DATETIME NULL DEFAULT NULL,
    `date_demande` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `id_non_vendu` INT(11) NOT NULL,
    `id_association` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_demande_code_retrait` (`code_retrait`),
    KEY `idx_demande_non_vendu` (`id_non_vendu`),
    KEY `idx_demande_association` (`id_association`),
    CONSTRAINT `fk_demande_non_vendu`
        FOREIGN KEY (`id_non_vendu`) REFERENCES `non_vendu` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_demande_association`
        FOREIGN KEY (`id_association`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `message` VARCHAR(255) NOT NULL,
    `page` VARCHAR(50) NOT NULL,
    `lue` TINYINT(1) NOT NULL DEFAULT 0,
    `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `id_user` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_notification_user_lue` (`id_user`, `lue`),
    CONSTRAINT `fk_notification_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
