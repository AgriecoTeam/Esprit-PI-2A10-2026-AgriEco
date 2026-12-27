-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 27, 2026 at 12:58 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `agrieco`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `image`, `created_at`) VALUES
(1, 'Fruits & Légumes', 'Produits frais de saison cultivés localement', 'cat-fruits-legumes.jpg', '2026-12-10 11:05:30'),
(2, 'Céréales & Légumineuses', 'Grains, farines et légumineuses biologiques', 'cat-cereales.jpg', '2026-12-10 11:05:30'),
(3, 'Huiles & Miel', 'Huile d\'olive vierge extra, miel naturel et produits du terroir', 'cat-huiles-miel.jpg', '2026-12-10 11:05:30'),
(4, 'Produits Laitiers & Oeufs', 'Oeufs fermiers, fromages et produits laitiers artisanaux', 'cat-laitiers-oeufs.jpg', '2026-12-10 11:05:30');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `organizer_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` text NOT NULL,
  `governorate` varchar(80) NOT NULL,
  `address` varchar(255) NOT NULL,
  `start_datetime` datetime NOT NULL,
  `end_datetime` datetime NOT NULL,
  `is_free` tinyint(1) NOT NULL DEFAULT 1,
  `price` decimal(10,2) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `organizer_id`, `category_id`, `title`, `description`, `governorate`, `address`, `start_datetime`, `end_datetime`, `is_free`, `price`, `capacity`, `contact_phone`, `image_path`, `status`, `rejection_reason`, `is_featured`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 5, 1, 'Cap Bon Citrus & Organic Harvest Fair', 'Join local Cap Bon growers for a full-day celebration of seasonal citrus, cold-pressed olive oils, and certified organic produce directly from family farms.', 'Nabeul', 'Avenue Habib Bourguiba, Dar Chaabane El Fehri', '2026-12-28 09:00:00', '2026-12-28 17:00:00', 1, NULL, 120, '+216 72 280 110', NULL, 'approved', NULL, 1, 1, '2026-12-26 19:04:23', '2026-12-26 18:04:23', '2026-12-26 18:04:23'),
(2, 5, 5, 'Drip Irrigation & Water-Saving Workshop', 'Hands-on field training covering solar-powered drip irrigation setup, soil moisture monitoring, and drought-resilient crop planning for smallholders.', 'Béja', 'Domaine El Khir, Route de Tabarka Km 6', '2026-12-30 10:00:00', '2026-12-30 15:30:00', 0, 25.00, 25, '+216 78 450 320', NULL, 'approved', NULL, 1, 1, '2026-12-26 19:04:23', '2026-12-26 18:04:23', '2026-12-26 18:04:23'),
(3, 5, 3, 'Heirloom Tomato & Olive Sapling Swap', 'Bring your saved local vegetable seeds and cuttings to exchange with fellow growers. Includes a short talk on seed germination and preservation.', 'Zaghouan', 'Maison des Jeunes Agricole, Centre Ville', '2027-01-01 09:30:00', '2027-01-01 13:30:00', 1, NULL, 40, NULL, NULL, 'approved', NULL, 0, 1, '2026-12-26 19:04:23', '2026-12-26 18:04:23', '2026-12-26 18:04:23'),
(4, 5, 6, 'Agroforestry Farm Open Day & Tasting', 'Walk through our regenerative olive and almond groves, learn how cover crops restore soil fertility, and enjoy a farm-to-table tasting.', 'Sousse', 'Ferme Zitoun Vert, Route de Kondar Km 9', '2027-01-04 10:00:00', '2027-01-04 16:00:00', 0, 15.00, 1, '+216 73 210 490', NULL, 'approved', NULL, 1, 1, '2026-12-26 19:04:23', '2026-12-26 18:04:23', '2026-12-26 18:04:23'),
(5, 5, 7, 'Tunis Weekend Direct-From-Farm Market', 'Meet 20+ certified local farmers selling seasonal greens, artisanal honey, free-range eggs, and grains with zero middlemen.', 'Tunis', 'Parc du Belvédère, Entrée Principale', '2026-12-27 08:30:00', '2026-12-27 14:00:00', 1, NULL, NULL, '+216 71 840 220', NULL, 'approved', NULL, 0, 1, '2026-12-26 19:04:23', '2026-12-26 18:04:23', '2026-12-26 18:04:23'),
(6, 5, 2, 'Autumn Composting & Cooperative Forum', 'Archived seasonal meeting reviewing shared composting hubs, bulk organic fertilizer procurement, and winter crop coordination.', 'Bizerte', 'Complexe Agricole de Mateur', '2026-12-16 09:00:00', '2026-12-16 13:00:00', 1, NULL, 60, NULL, NULL, 'approved', NULL, 0, 1, '2026-12-11 19:04:23', '2026-12-26 18:04:23', '2026-12-26 18:04:23');

-- --------------------------------------------------------

--
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `icon` varchar(16) NOT NULL DEFAULT '?',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`id`, `name`, `slug`, `icon`, `description`, `is_active`, `created_at`) VALUES
(1, 'Fairs & Exhibitions', 'fairs-exhibitions', '🌾', 'Seasonal vegetable and fruit shows, harvest fairs and agricultural exhibitions.', 1, '2026-12-26 18:03:57'),
(2, 'Community Meetings', 'community-meetings', '🤝', 'Local farmer assemblies, cooperative discussions and community planning sessions.', 1, '2026-12-26 18:03:57'),
(3, 'Seed & Plant Exchange', 'seed-plant-exchange', '🌱', 'Heirloom seed swaps, sapling sharing and biodiversity preservation meetups.', 1, '2026-12-26 18:03:57'),
(4, 'Equipment & Materials', 'equipment-materials', '🚜', 'Tool sharing, agricultural machinery demos and sustainable equipment exchanges.', 1, '2026-12-26 18:03:57'),
(5, 'Workshops & Training', 'workshops-training', '💧', 'Practical training on drip irrigation, composting, organic farming and soil health.', 1, '2026-12-26 18:03:57'),
(6, 'Farm Open Days & Visits', 'farm-open-days', '🏡', 'Guided farm tours, field demonstrations and family discovery days.', 1, '2026-12-26 18:03:57'),
(7, 'Markets & Direct Sales', 'markets-direct-sales', '🧺', 'Producer-to-consumer farmers markets and seasonal direct-sale gatherings.', 1, '2026-12-26 18:03:57'),
(8, 'Donations & Solidarity', 'donations-solidarity', '💚', 'Harvest solidarity drives, surplus sharing and community support initiatives.', 1, '2026-12-26 18:03:57');

-- --------------------------------------------------------

--
-- Table structure for table `event_participations`
--

CREATE TABLE `event_participations` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('registered','cancelled') NOT NULL DEFAULT 'registered',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'confirmed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `product_id`, `quantity`, `total_price`, `status`, `created_at`) VALUES
(1, 6, 3, 1, 2.20, 'confirmed', '2026-12-10 14:52:04'),
(2, 6, 7, 1, 11.80, 'confirmed', '2026-12-10 14:52:37'),
(3, 6, 3, 1, 2.20, 'confirmed', '2026-12-10 14:55:52');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `label` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `eco_score` enum('A','B','C','D','E') NOT NULL DEFAULT 'B',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `seller_id`, `label`, `description`, `image`, `quantity`, `price`, `eco_score`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Tomates Cœur de Bœuf Bio', 'Tomates charnues récoltées à maturité en plein champ, idéales pour salades et sauces fraîches.', 'prod-tomates.jpg', 35, 3.40, 'A', 1, '2026-12-10 12:14:55', '2026-12-10 12:25:44'),
(2, 1, 1, 'Oranges Maltaises de Saison', 'Agrumes juteux et parfumés riches en vitamine C, récoltés à la main.', 'prod-oranges.jpg', 0, 2.80, 'B', 1, '2026-12-10 12:14:55', '2026-12-10 12:25:44'),
(3, 2, 1, 'Semoule de Blé Dur Artisanale', 'Mouture traditionnelle sur pierre conservant les arômes naturels du grain.', 'prod-semoule.jpg', 48, 2.20, 'A', 1, '2026-12-10 12:14:55', '2026-12-10 14:55:52'),
(4, 2, 1, 'Pois Chiches Secs Sélection', 'Pois chiches calibrés de bonne tenue à la cuisson pour couscous et houmous.', 'prod-pois-chiches.jpg', 22, 4.90, 'B', 1, '2026-12-10 12:14:55', '2026-12-10 12:25:44'),
(5, 3, 1, 'Huile d\'Olive Vierge Extra (1L)', 'Première pression à froid au goût fruité équilibré, mise en bouteille en circuit court.', 'prod-huile-olive.jpg', 18, 24.50, 'A', 1, '2026-12-10 12:14:55', '2026-12-10 12:25:44'),
(6, 3, 1, 'Miel de Romarin Brut', 'Miel non chauffé extrait artisanalement, riche en notes herbacées.', 'prod-miel.jpg', 12, 29.00, 'A', 1, '2026-12-10 12:14:55', '2026-12-10 12:25:44'),
(7, 4, 1, 'Plateau d\'Œufs Fermiers (30 pcs)', 'Œufs frais de poules élevées en plein air avec alimentation naturelle.', 'prod-oeufs.jpg', 23, 11.80, 'B', 1, '2026-12-10 12:14:55', '2026-12-10 14:52:37'),
(8, 4, 1, 'Fromage Frais Fermier', 'Fromage doux et crémeux préparé en petites quantités avec du lait local.', 'prod-fromage.jpg', 0, 7.50, 'C', 1, '2026-12-10 12:14:56', '2026-12-10 12:25:44');

-- --------------------------------------------------------

--
-- Table structure for table `product_eco_ratings`
--

CREATE TABLE `product_eco_ratings` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('agriculteur','client','association','admin') NOT NULL DEFAULT 'client',
  `can_write` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `can_write`, `created_at`) VALUES
(1, 'admin', 'admin@agrieco.tn', '$2b$10$5K4DgXhuS5A3oAQAs7VGVukB/gZYaDijfN26n8F2sy.8ZK6W7Qete', 'admin', 1, '2026-12-03 13:49:53'),
(5, 'farmer69', 'farmer@agrieco.tn', '$2y$10$gXH7vKkJnrfcHQ4kE2ZzrubWGcHsp5nTK4TiqmKMH5GcH1yVFK7uu', 'agriculteur', 1, '2026-12-10 13:58:33'),
(6, 'yassine_helali', 'helaliyassine689@gmail.com', '$2y$10$BlHEFsnotwOiSczeFdkQV.s1rYC/n46/B08IcjmjlnYuTf4fbyRxq', 'client', 1, '2026-12-10 14:49:42'),
(7, 'client_sara', 'client@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-26 18:04:23'),
(8, 'client_readonly', 'restricted@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 0, '2026-12-26 18:04:23');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_status_start` (`status`,`start_datetime`),
  ADD KEY `idx_events_category` (`category_id`),
  ADD KEY `fk_events_organizer` (`organizer_id`),
  ADD KEY `fk_events_reviewer` (`reviewed_by`);

--
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `event_participations`
--
ALTER TABLE `event_participations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_event_user` (`event_id`,`user_id`),
  ADD KEY `fk_part_user` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_user_id` (`user_id`),
  ADD KEY `idx_orders_product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_seller` (`seller_id`),
  ADD KEY `idx_products_active_created` (`is_active`,`created_at`);

--
-- Indexes for table `product_eco_ratings`
--
ALTER TABLE `product_eco_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_product_eco_rating_user` (`product_id`,`user_id`),
  ADD KEY `idx_eco_ratings_product` (`product_id`),
  ADD KEY `fk_eco_ratings_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `event_participations`
--
ALTER TABLE `event_participations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_eco_ratings`
--
ALTER TABLE `product_eco_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_category` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`),
  ADD CONSTRAINT `fk_events_organizer` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_events_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `event_participations`
--
ALTER TABLE `event_participations`
  ADD CONSTRAINT `fk_part_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_part_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_products_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_eco_ratings`
--
ALTER TABLE `product_eco_ratings`
  ADD CONSTRAINT `fk_eco_ratings_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_eco_ratings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
