-- Mise à niveau d'une base agrieco EXISTANTE vers la version intégrée (sans rien supprimer).
-- Ordre : 1) sql/agrieco.sql  2) sql/module6.sql  3) ce fichier
USE agrieco;
SET NAMES utf8mb4;

ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio VARCHAR(500) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN IF NOT EXISTS location VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Colonnes utilisées par le module social mais absentes de sql/agrieco.sql
ALTER TABLE posts       ADD COLUMN IF NOT EXISTS group_id INT NULL;
ALTER TABLE comments    ADD COLUMN IF NOT EXISTS is_masked TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE comments    ADD COLUMN IF NOT EXISTS is_edited TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE comments    ADD COLUMN IF NOT EXISTS edited_at DATETIME NULL;
ALTER TABLE comments    ADD COLUMN IF NOT EXISTS deleted_by INT NULL;
ALTER TABLE comments    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;
ALTER TABLE messages    ADD COLUMN IF NOT EXISTS is_deleted TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE messages    ADD COLUMN IF NOT EXISTS deleted_by INT NULL;
ALTER TABLE messages    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;
ALTER TABLE post_shares ADD COLUMN IF NOT EXISTS visibility ENUM('public','private') NOT NULL DEFAULT 'public';

-- Produits de démonstration, attribués au premier agriculteur (ignorés s'ils existent déjà)
SET @vendeur = (SELECT MIN(id) FROM users WHERE role = 'agriculteur');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 1, @vendeur, 'Tomates Cœur de Bœuf Bio', 'Tomates charnues récoltées à maturité en plein champ, idéales pour salades et sauces fraîches.', 'prod-tomates.jpg', 35, 3.40, 'A', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Tomates Cœur de Bœuf Bio');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 1, @vendeur, 'Oranges Maltaises de Saison', 'Agrumes juteux et parfumés riches en vitamine C, récoltés à la main.', 'prod-oranges.jpg', 0, 2.80, 'B', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Oranges Maltaises de Saison');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 2, @vendeur, 'Semoule de Blé Dur Artisanale', 'Mouture traditionnelle sur pierre conservant les arômes naturels du grain.', 'prod-semoule.jpg', 48, 2.20, 'A', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Semoule de Blé Dur Artisanale');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 2, @vendeur, 'Pois Chiches Secs Sélection', 'Pois chiches calibrés de bonne tenue à la cuisson pour couscous et houmous.', 'prod-pois-chiches.jpg', 22, 4.90, 'B', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Pois Chiches Secs Sélection');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 3, @vendeur, 'Huile d''Olive Vierge Extra (1L)', 'Première pression à froid au goût fruité équilibré, mise en bouteille en circuit court.', 'prod-huile-olive.jpg', 18, 24.50, 'A', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Huile d''Olive Vierge Extra (1L)');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 3, @vendeur, 'Miel de Romarin Brut', 'Miel non chauffé extrait artisanalement, riche en notes herbacées.', 'prod-miel.jpg', 12, 29.00, 'A', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Miel de Romarin Brut');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 4, @vendeur, 'Plateau d''Œufs Fermiers (30 pcs)', 'Œufs frais de poules élevées en plein air avec alimentation naturelle.', 'prod-oeufs.jpg', 23, 11.80, 'B', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Plateau d''Œufs Fermiers (30 pcs)');
INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score, is_active)
SELECT 4, @vendeur, 'Fromage Frais Fermier', 'Fromage doux et crémeux préparé en petites quantités avec du lait local.', 'prod-fromage.jpg', 0, 7.50, 'C', 1 FROM DUAL
WHERE @vendeur IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE label = 'Fromage Frais Fermier');
