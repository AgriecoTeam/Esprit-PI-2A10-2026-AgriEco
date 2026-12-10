

CREATE DATABASE IF NOT EXISTS agrieco
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE agrieco;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    fam_name VARCHAR(100) NOT NULL,
    phone_num VARCHAR(20) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    mail VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'farmer', 'client', 'association') NOT NULL DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE exploitation (
    id_exp INT AUTO_INCREMENT PRIMARY KEY,
    id_agr INT NOT NULL,
    adresse VARCHAR(100) NOT NULL,
    taille_exp INT NOT NULL,
    nombre_parc INT NOT NULL DEFAULT 0,
    rating_exp VARCHAR(1) DEFAULT NULL,
    FOREIGN KEY (id_agr) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE parcelle (
    id_parc INT AUTO_INCREMENT PRIMARY KEY,
    id_exp INT NOT NULL,
    taille_parc INT NOT NULL,
    content_parc VARCHAR(100) NOT NULL,
    rating_parc VARCHAR(1) DEFAULT NULL,
    FOREIGN KEY (id_exp) REFERENCES exploitation(id_exp) ON DELETE CASCADE
);

