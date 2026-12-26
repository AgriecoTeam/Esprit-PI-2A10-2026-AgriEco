CREATE DATABASE IF NOT EXISTS agrieco CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE agrieco;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('agriculteur','client','association','admin') NOT NULL DEFAULT 'client',
    can_write TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO users (username, email, password, role, can_write)
VALUES (
    'admin',
    'admin@agrieco.tn',
    '$2b$10$5K4DgXhuS5A3oAQAs7VGVukB/gZYaDijfN26n8F2sy.8ZK6W7Qete',
    'admin',
    1
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    seller_id INT NOT NULL,
    label VARCHAR(150) NOT NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    eco_score ENUM('A','B','C','D','E') NOT NULL DEFAULT 'B',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_category (category_id),
    INDEX idx_products_seller (seller_id),
    INDEX idx_products_active_created (is_active, created_at),
    CONSTRAINT chk_products_quantity CHECK (quantity >= 0),
    CONSTRAINT chk_products_price CHECK (price >= 0),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_products_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    total_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_product (product_id),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (name, description, image) VALUES
('Fruits & Légumes', 'Produits frais de saison cultivés localement sans pesticides lourds.', 'cat-fruits-legumes.jpg'),
('Céréales & Légumineuses', 'Blé dur, semoule, lentilles et pois chiches issus de récoltes locales.', 'cat-cereales.jpg'),
('Huiles & Miel', 'Huile d''olive vierge extra, miel de fleurs sauvages et spécialités du terroir.', 'cat-huiles-miel.jpg'),
('Produits Laitiers & Oeufs', 'Oeufs fermiers frais, lait entier et fromages artisanaux.', 'cat-laitiers-oeufs.jpg');

SET @seller_id = COALESCE((SELECT id FROM users ORDER BY id ASC LIMIT 1), 1);
SET @cat_fruits = (SELECT id FROM categories WHERE name = 'Fruits & Légumes' LIMIT 1);
SET @cat_cereales = (SELECT id FROM categories WHERE name = 'Céréales & Légumineuses' LIMIT 1);
SET @cat_huiles = (SELECT id FROM categories WHERE name = 'Huiles & Miel' LIMIT 1);
SET @cat_laitiers = (SELECT id FROM categories WHERE name = 'Produits Laitiers & Oeufs' LIMIT 1);

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_fruits, @seller_id, 'Tomates Cœur de Bœuf Bio', 'Tomates charnues récoltées à maturité en plein champ, idéales pour salades et sauces fraîches.', 'prod-tomates.jpg', 35, 3.40, 'A', 1
WHERE @cat_fruits IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Tomates Cœur de Bœuf Bio');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_fruits, @seller_id, 'Oranges Maltaises de Saison', 'Agrumes juteux et parfumés riches en vitamine C, récoltés à la main.', 'prod-oranges.jpg', 0, 2.80, 'B', 1
WHERE @cat_fruits IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Oranges Maltaises de Saison');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_cereales, @seller_id, 'Semoule de Blé Dur Artisanale', 'Mouture traditionnelle sur pierre conservant les arômes naturels du grain.', 'prod-semoule.jpg', 50, 2.20, 'A', 1
WHERE @cat_cereales IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Semoule de Blé Dur Artisanale');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_cereales, @seller_id, 'Pois Chiches Secs Sélection', 'Pois chiches calibrés de bonne tenue à la cuisson pour couscous et houmous.', 'prod-pois-chiches.jpg', 22, 4.90, 'B', 1
WHERE @cat_cereales IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Pois Chiches Secs Sélection');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_huiles, @seller_id, 'Huile d''Olive Vierge Extra (1L)', 'Première pression à froid au goût fruité équilibré, mise en bouteille en circuit court.', 'prod-huile-olive.jpg', 18, 24.50, 'A', 1
WHERE @cat_huiles IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Huile d''Olive Vierge Extra (1L)');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_huiles, @seller_id, 'Miel de Romarin Brut', 'Miel non chauffé extrait artisanalement, riche en notes herbacées.', 'prod-miel.jpg', 12, 29.00, 'A', 1
WHERE @cat_huiles IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Miel de Romarin Brut');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_laitiers, @seller_id, 'Plateau d''Œufs Fermiers (30 pcs)', 'Œufs frais de poules élevées en plein air avec alimentation naturelle.', 'prod-oeufs.jpg', 24, 11.80, 'B', 1
WHERE @cat_laitiers IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Plateau d''Œufs Fermiers (30 pcs)');

INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT @cat_laitiers, @seller_id, 'Fromage Frais Fermier', 'Fromage doux et crémeux préparé en petites quantités avec du lait local.', 'prod-fromage.jpg', 0, 7.50, 'C', 1
WHERE @cat_laitiers IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Fromage Frais Fermier');