-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 25 déc. 2026 à 22:48
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `agrieco`
--
CREATE DATABASE IF NOT EXISTS `agrieco` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `agrieco`;

-- --------------------------------------------------------

--
-- Structure de la table `declaration_chimique`
--

DROP TABLE IF EXISTS `declaration_chimique`;
CREATE TABLE `declaration_chimique` (
  `id` int(11) NOT NULL,
  `id_agriculteur` int(11) NOT NULL,
  `parcelle_id` int(11) DEFAULT NULL,
  `parcelle_libelle` varchar(150) NOT NULL,
  `nom_produit_agricole` varchar(120) NOT NULL DEFAULT 'Production générale',
  `surface_ha` decimal(10,3) NOT NULL,
  `date_declaration` date NOT NULL,
  `justificatif` varchar(255) DEFAULT NULL,
  `statut` enum('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
  `motif_refus` varchar(255) DEFAULT NULL,
  `score` decimal(12,4) DEFAULT NULL,
  `note_eco` char(1) DEFAULT NULL,
  `calcule_par` int(11) DEFAULT NULL,
  `calcule_le` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Structure de la table `declaration_chimique_ligne`
--

DROP TABLE IF EXISTS `declaration_chimique_ligne`;
CREATE TABLE `declaration_chimique_ligne` (
  `id` int(11) NOT NULL,
  `declaration_id` int(11) NOT NULL,
  `produit_id` int(11) NOT NULL,
  `quantite` decimal(12,3) NOT NULL,
  `coefficient_applique` decimal(8,3) NOT NULL,
  `unite` varchar(10) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Structure de la table `events`
--

DROP TABLE IF EXISTS `events`;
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
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 10.00,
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
-- Déchargement des données de la table `events`
--

INSERT INTO `events` (`id`, `organizer_id`, `category_id`, `title`, `description`, `governorate`, `address`, `start_datetime`, `end_datetime`, `is_free`, `price`, `commission_rate`, `capacity`, `contact_phone`, `image_path`, `status`, `rejection_reason`, `is_featured`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(11, 4, 1, 'Institut National de Recherches en Genie Rural, Eaux et Forêts', 'Sous l\'égide du Ministère de l\'Agriculture, des Ressources Hydrauliques et de la Pèche, et dans le cadre de l\'Année Internationale des Parcours et des Pasteurs 2026 (AIPP), proclamé par la FAO, l\'Institut National de Recherche en Génie Rural, Eaux et Forêts (INRGREF), a organisé le 10 novembre 2026 à Tunis une journée scientifique sous le thème « 𝐆𝐞𝐬𝐭𝐢𝐨𝐧 𝐝𝐮𝐫𝐚𝐛𝐥𝐞 𝐝𝐞𝐬 𝐞𝐜𝐨𝐬𝐲𝐬𝐭𝐞𝐦𝐞𝐬 𝐬𝐲𝐥𝐯𝐨𝐩𝐚𝐬𝐭𝐨𝐫𝐚𝐮𝐱 : 𝐞𝐭𝐚𝐭 𝐝𝐞𝐬 𝐜𝐨𝐧𝐧𝐚𝐢𝐬𝐬𝐚𝐧𝐜𝐞𝐬, 𝐢𝐧𝐧𝐨𝐯𝐚𝐭𝐢𝐨𝐧𝐬 𝐞𝐭 𝐩𝐞𝐫𝐬𝐩𝐞𝐜𝐭𝐢𝐯𝐞𝐬 ».', 'Tunis', 'tunis ariana', '2026-12-11 21:35:00', '2026-12-31 21:36:00', 1, NULL, 10.00, 150, NULL, 'assets/uploads/events/dc923b74841643ef8edcc63f9cbdfc78.jpg', 'approved', NULL, 1, 1, '2026-12-09 21:40:46', '2026-12-09 20:40:01', '2026-12-09 20:41:07'),
(12, 4, 2, '💧🌍 🔭𝐕𝐢𝐬𝐢𝐭𝐞 𝐝𝐞 𝐥’𝐀𝐦𝐛𝐚𝐬𝐬𝐚𝐝𝐫𝐢𝐜𝐞 𝐝𝐞 𝐅𝐫𝐚𝐧𝐜𝐞 𝐞𝐧 𝐓𝐮𝐧𝐢𝐬𝐢𝐞 𝐚𝐮 𝐬𝐢𝐭𝐞 𝐞𝐱𝐩𝐞𝐫𝐢𝐦', 'Le 30 décembre 2026, le bassin versant expérimental de Kamech, au Cap Bon, a accueilli Mme Anne Guéguen, ambassadrice de France en Tunisie, dans le cadre d’une visite consacrée aux activités scientifiques de l\'Observatoire de recherche en environnement rural et de l’eau (OMERE).\r\nMembre du consortium scientifique d’OMERE depuis sa création en 2002, l’Institut National de Recherches en Génie Rural, Eaux et Forêts (INRGREF) contribue activement, avec ses partenaires tunisiens (INAT) et français (LISAH et HydroSciences Montpellier), à l’observation à long terme des hydrosystèmes agricoles méditerranéens et à la compréhension de leur évolution face aux changements climatiques et aux activités anthropiques.', 'Ariana', 'soukra', '2026-12-31 13:31:00', '2026-12-31 13:31:00', 1, NULL, 10.00, 200, '20347320', 'assets/uploads/events/4869c09b282cdeb8b8dc421bcf38f557.jpg', 'approved', NULL, 1, 1, '2026-12-10 13:34:13', '2026-12-10 12:33:00', '2026-12-10 12:49:44'),
(13, 4, 6, '𝐋𝐞 𝐩𝐫𝐨𝐣𝐞𝐭 𝐑𝐄𝐈𝐍𝐕𝐄𝐒𝐓𝐈𝐑 𝐝𝐨𝐧𝐭 𝐥’𝐈𝐍𝐑𝐆𝐑𝐄𝐅 𝐞𝐬𝐭 𝐜𝐡𝐞𝐟 𝐝𝐞 𝐟𝐢𝐥𝐞- 𝐓𝐮𝐧𝐢𝐬𝐢𝐞 :', '🇫🇷 🌱 De la recherche au marché, de nouvelles opportunités pour la valorisation du Moringa !\r\nComment transformer le potentiel du Moringa en nouvelles opportunités d’innovation et de développement pour les entreprises agroalimentaires ?\r\nLe 5 novembre, les partenaires italiens et tunisiens du projet RÉINVESTIR ont exploré plusieurs applications innovantes de cette plante, à travers des visites d’entreprises et des expériences gastronomiques dans la province de Palerme.\r\n🍰 Pâtisserie Norman – Marineo (PA)\r\nUn exemple concret de valorisation agroalimentaire du Moringa, à travers la création de produits innovants associant tradition sicilienne et nouvelles opportunités de marché : brioches, cassata, colomba, panettone et glace au Moringa.\r\n🐌 Exploitation Misuraca – Corleone (PA)\r\nUn modèle expérimental d’innovation dans le secteur de l’élevage, qui utilise le Moringa dans l’alimentation des escargots en remplacement du soja, dans le but d’améliorer les propriétés de leur bave, destinée notamment au secteur cosmétique.\r\n👨‍🍳 Show cooking – Locanda dell’Angelo, Marineo (PA)\r\nLa journée s’est achevée par la préparation de pâtes et de pizzas au Moringa, réalisées par les chefs Emilio et Franco Di Mitri, suivies d’un gâteau et des traditionnels biscuits de la Saint-Martin au Moringa, confectionnés par le chef pâtissier Davide Pulizzotto.\r\n🤝 De la recherche scientifique aux applications concrètes : ces expériences illustrent la mission de RÉINVESTIR, qui vise à renforcer la coopération entre la Sicile et la Tunisie pour valoriser les espèces végétales présentant un intérêt agroalimentaire et nutraceutique, favoriser le transfert de technologies et promouvoir le développement de filières innovantes et durables.\r\nCréer des liens entre la recherche, les entreprises et les territoires, c’est transformer les connaissances en nouvelles opportunités de développement économique et de coopération transfrontalière.', 'Ben Arous', 'tunis ariana', '2026-12-29 13:41:00', '2026-12-31 13:41:00', 1, NULL, 10.00, 17, '97654957', 'assets/uploads/events/c11e188af091f6ef0cc67d46c3e309c3.jpg', 'approved', NULL, 1, 1, '2026-12-10 13:42:41', '2026-12-10 12:42:20', '2026-12-10 12:55:28'),
(14, 4, 3, 'SEEDS Annual Conference 2026: A regular and emerging scholar conference', 'Organizers & Support: Hosted by the University of Ferrara in collaboration with the Horizon Europe BioFairNet project and the SEEDS interuniversity research network, with support from EAERE.\r\nFocus: How Circular Economy and Bioeconomy approaches help tackle climate change and support Europe\'s transition toward sustainability and resilience.\r\nParticipants & Methods: Open to senior scholars, PhD candidates, early-career researchers, practitioners, and stakeholders using qualitative, quantitative, or mixed methodologies across disciplines', 'Béja', 'kef', '2026-12-27 13:46:00', '2026-12-27 13:47:00', 1, NULL, 10.00, NULL, '97654957', 'assets/uploads/events/db213506b6ba66a8112018fd17cf7bbb.jpg', 'approved', NULL, 0, 1, '2026-12-10 13:49:07', '2026-12-10 12:48:22', '2026-12-10 12:49:07'),
(15, 4, 2, '📢𝐉𝐎𝐔𝐑𝐍𝐄𝐄 𝐒𝐂𝐈𝐄𝐍𝐓𝐈𝐅𝐈𝐐𝐔𝐄 𝐬𝐮𝐫 𝐥𝐞 𝐭𝐡𝐞𝐦𝐞 « 𝐆𝐄𝐒𝐓𝐈𝐎𝐍 𝐃𝐔𝐑𝐀𝐁𝐋𝐄 𝐃𝐄𝐒 𝐄𝐂𝐎𝐒𝐘𝐒𝐓𝐄', '𝐄𝐒𝐓𝐈𝐎𝐍 𝐃𝐔𝐑𝐀𝐁𝐋𝐄 𝐃𝐄𝐒 𝐄𝐂𝐎𝐒𝐘𝐒𝐓𝐄𝐌𝐄𝐒 𝐒𝐘𝐋𝐕𝐎𝐏𝐀𝐒𝐓𝐎𝐑𝐀𝐔𝐗 : 𝐄𝐭𝐚𝐭 𝐝𝐞𝐬 𝐂𝐨𝐧𝐧𝐚𝐢𝐬𝐬𝐚𝐧𝐜𝐞𝐬, 𝐈𝐧𝐧𝐨𝐯𝐚𝐭𝐢𝐨𝐧𝐬 𝐞𝐭 𝐏𝐞𝐫𝐬𝐩𝐞𝐜𝐭𝐢𝐯𝐞𝐬 »\r\n📍  Lieu & Date : le 10 Novembre 2026, à la salle Ali Mâamouri,  Tunis.\r\n 🎯Objectif Général : Constituer une plate-forme d\'échange scientifiques et institutionnels afin de promouvoir une gestion intégrée, résiliente et durable des écosystèmes sylvopastoraux face au changement climatique et aux pressions socio-économiques.', 'Ariana', 'tunis ariana', '2026-12-24 13:52:00', '2026-12-27 13:52:00', 1, NULL, 10.00, 106, '+216 91 273 126', 'assets/uploads/events/faca1a52c6b05bc73158b6395e8840ce.jpg', 'approved', NULL, 0, 1, '2026-12-10 13:54:41', '2026-12-10 12:54:18', '2026-12-10 12:54:43'),
(16, 4, 3, 'echange seeds', 'c est un evenment de communité', 'Le Kef', 'tunis ariana', '2026-12-18 14:04:00', '2027-01-02 14:04:00', 1, NULL, 10.00, NULL, '20347320', NULL, 'approved', NULL, 0, 1, '2026-12-10 14:05:30', '2026-12-10 13:04:51', '2026-12-10 13:05:30'),
(17, 4, 5, 'Solar Drip Irrigation Engineering Bootcamp', 'Full-day practical engineering course on sizing solar pumps, automated drip manifolds, and soil tensiometers for Tunisian orchards.', 'Tunis', 'Technopole Borj Cedria, Pavillon AgriTech', '2026-12-20 09:00:00', '2026-12-20 17:00:00', 0, 180.00, 12.00, 40, '+216 71 410 200', NULL, 'approved', NULL, 1, 1, '2026-12-18 21:15:24', '2026-12-18 20:15:24', '2026-12-18 20:15:24'),
(18, 4, 1, 'Cap Bon Organic Olive Oil Pavilion', 'Producer tasting and trade exhibition featuring cold-pressed organic olive oil mills, laboratory quality scoring, and export buyers.', 'Nabeul', 'Parc des Expositions de Nabeul', '2026-12-23 10:00:00', '2026-12-23 18:00:00', 0, 150.00, 8.00, 80, '+216 72 285 400', NULL, 'approved', NULL, 1, 1, '2026-12-18 21:15:24', '2026-12-18 20:15:24', '2026-12-18 20:15:24'),
(19, 4, 6, 'Regenerative Agroforestry & Compost Masterclass', 'Guided tour of syntropic olive and almond groves with hands-on thermal composting demonstrations and farm-to-table lunch.', 'Sousse', 'Domaine Zitoun El Khir, Route de Kondar Km 8', '2026-12-25 09:30:00', '2026-12-25 16:30:00', 0, 120.00, 10.00, 35, '+216 73 220 310', NULL, 'approved', NULL, 0, 1, '2026-12-18 21:15:24', '2026-12-18 20:15:24', '2026-12-18 20:15:24'),
(20, 4, 4, 'Precision Soil Sensor & Drone Field Demo', 'Live field testing of low-cost moisture probes, multispectral crop scouting drones, and biological pest control sprayers.', 'Béja', 'Station ExpÃ©rimentale Agricole de BÃ©ja', '2026-12-28 09:00:00', '2026-12-28 15:00:00', 0, 220.00, 12.00, 30, '+216 78 450 910', NULL, 'approved', NULL, 1, 1, '2026-12-18 21:15:24', '2026-12-18 20:15:24', '2026-12-18 20:22:38'),
(21, 4, 3, 'Heirloom Wheat & Legume Seed Certification Clinic', 'Technical workshop on cleaning, germinating, and storing drought-tolerant Durum wheat and fava bean landraces.', 'Bizerte', 'PÃ´le Agricole de Mateur', '2026-12-30 10:00:00', '2026-12-30 16:00:00', 0, 95.00, 8.00, 45, '+216 72 465 120', NULL, 'approved', NULL, 0, 1, '2026-12-18 21:15:24', '2026-12-18 20:15:24', '2026-12-18 20:15:24'),
(22, 4, 7, 'Zaghouan Aromatic Herbs & Honey Producers Summit', 'B2B and direct-to-consumer summit for wild rosemary distillers, organic beekeepers, and sustainable packaging suppliers.', 'Zaghouan', 'Espace Culturel & Agricole de Zaghouan', '2027-01-02 09:00:00', '2027-01-02 17:00:00', 0, 140.00, 10.00, 50, '+216 72 675 300', NULL, 'approved', NULL, 0, 1, '2026-12-18 21:15:24', '2026-12-18 20:15:24', '2026-12-18 20:15:24'),
(23, 4, 2, 'Winter Water-Sharing Cooperative Assembly', 'Regional farmer meeting to coordinate shared rainwater harvesting reservoirs and seasonal irrigation scheduling.', 'Tunis', 'Maison de l Agriculture, Tunis', '2026-12-21 11:00:00', '2026-12-21 14:00:00', 1, NULL, 10.00, 60, '+216 71 300 450', NULL, 'pending', NULL, 0, NULL, NULL, '2026-12-18 20:15:24', '2026-12-18 20:15:24');

-- --------------------------------------------------------

--
-- Structure de la table `event_categories`
--

DROP TABLE IF EXISTS `event_categories`;
CREATE TABLE `event_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `icon` varchar(16) NOT NULL DEFAULT '├░┼©┼Æ┬▒',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `event_categories`
--

INSERT INTO `event_categories` (`id`, `name`, `slug`, `icon`, `description`, `is_active`, `created_at`) VALUES
(1, 'Fairs & Exhibitions', 'fairs-exhibitions', '🌾', 'Seasonal vegetable and fruit shows, harvest fairs and agricultural exhibitions.', 1, '2026-12-03 10:46:30'),
(2, 'Community Meetings', 'community-meetings', '🤝', 'Local farmer assemblies, cooperative discussions and community planning sessions.', 1, '2026-12-03 10:46:30'),
(3, 'Seed & Plant Exchange', 'seed-plant-exchange', '🌱', 'Heirloom seed swaps, sapling sharing and biodiversity preservation meetups.', 1, '2026-12-03 10:46:30'),
(4, 'Equipment & Materials', 'equipment-materials', '🚜', 'Tool sharing, agricultural machinery demos and sustainable equipment exchanges.', 1, '2026-12-03 10:46:30'),
(5, 'Workshops & Training', 'workshops-training', '💧', 'Practical training on drip irrigation, composting, organic farming and soil health.', 1, '2026-12-03 10:46:30'),
(6, 'Farm Open Days & Visits', 'farm-open-days', '🏡', 'Guided farm tours, field demonstrations and family discovery days.', 1, '2026-12-03 10:46:30'),
(7, 'Markets & Direct Sales', 'markets-direct-sales', '🧺', 'Producer-to-consumer farmers markets and seasonal direct-sale gatherings.', 1, '2026-12-03 10:46:30'),
(8, 'Donations & Solidarity', 'donations-solidarity', '💚', 'Harvest solidarity drives, surplus sharing and community support initiatives.', 1, '2026-12-03 10:46:30');

-- --------------------------------------------------------

--
-- Structure de la table `event_participations`
--

DROP TABLE IF EXISTS `event_participations`;
CREATE TABLE `event_participations` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('registered','cancelled') NOT NULL DEFAULT 'registered',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `event_participations`
--

INSERT INTO `event_participations` (`id`, `event_id`, `user_id`, `status`, `registered_at`) VALUES
(1, 17, 3, 'registered', '2026-12-18 20:15:24'),
(2, 17, 20, 'registered', '2026-12-18 20:15:24'),
(3, 17, 21, 'registered', '2026-12-18 20:15:24'),
(4, 17, 22, 'registered', '2026-12-18 20:15:24'),
(5, 17, 23, 'registered', '2026-12-18 20:15:24'),
(6, 17, 24, 'registered', '2026-12-18 20:15:24'),
(7, 17, 25, 'registered', '2026-12-18 20:15:24'),
(8, 17, 26, 'registered', '2026-12-18 20:15:24'),
(9, 18, 3, 'registered', '2026-12-18 20:15:24'),
(10, 18, 20, 'registered', '2026-12-18 20:15:24'),
(11, 18, 21, 'registered', '2026-12-18 20:15:24'),
(12, 18, 22, 'registered', '2026-12-18 20:15:24'),
(13, 18, 23, 'registered', '2026-12-18 20:15:24'),
(14, 18, 24, 'registered', '2026-12-18 20:15:24'),
(15, 18, 25, 'registered', '2026-12-18 20:15:24'),
(16, 18, 26, 'registered', '2026-12-18 20:15:24'),
(17, 19, 3, 'registered', '2026-12-18 20:15:24'),
(18, 19, 20, 'registered', '2026-12-18 20:15:24'),
(19, 19, 21, 'registered', '2026-12-18 20:15:24'),
(20, 19, 22, 'registered', '2026-12-18 20:15:24'),
(21, 19, 23, 'registered', '2026-12-18 20:15:24'),
(22, 19, 24, 'registered', '2026-12-18 20:15:24'),
(23, 19, 25, 'registered', '2026-12-18 20:15:24'),
(24, 19, 26, 'registered', '2026-12-18 20:15:24'),
(25, 20, 3, 'registered', '2026-12-18 20:15:24'),
(26, 20, 20, 'registered', '2026-12-18 20:15:24'),
(27, 20, 21, 'registered', '2026-12-18 20:15:24'),
(28, 20, 22, 'registered', '2026-12-18 20:15:24'),
(29, 20, 23, 'registered', '2026-12-18 20:15:24'),
(30, 20, 24, 'registered', '2026-12-18 20:15:24'),
(31, 20, 25, 'registered', '2026-12-18 20:15:24'),
(32, 20, 26, 'registered', '2026-12-18 20:15:24'),
(33, 21, 3, 'registered', '2026-12-18 20:15:24'),
(34, 21, 20, 'registered', '2026-12-18 20:15:24'),
(35, 21, 21, 'registered', '2026-12-18 20:15:24'),
(36, 21, 22, 'registered', '2026-12-18 20:15:24'),
(37, 21, 23, 'registered', '2026-12-18 20:15:24'),
(38, 21, 24, 'registered', '2026-12-18 20:15:24'),
(39, 21, 25, 'registered', '2026-12-18 20:15:24'),
(40, 21, 26, 'registered', '2026-12-18 20:15:24'),
(41, 22, 3, 'registered', '2026-12-18 20:15:24'),
(42, 22, 20, 'registered', '2026-12-18 20:15:24'),
(43, 22, 21, 'registered', '2026-12-18 20:15:24'),
(44, 22, 22, 'registered', '2026-12-18 20:15:24'),
(45, 22, 23, 'registered', '2026-12-18 20:15:24'),
(46, 22, 24, 'registered', '2026-12-18 20:15:24'),
(47, 22, 25, 'registered', '2026-12-18 20:15:24'),
(48, 22, 26, 'registered', '2026-12-18 20:15:24');

-- --------------------------------------------------------

--
-- Structure de la table `event_payments`
--

DROP TABLE IF EXISTS `event_payments`;
CREATE TABLE `event_payments` (
  `id` int(11) NOT NULL,
  `participation_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ticket_price` decimal(10,2) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `commission_amount` decimal(10,2) NOT NULL,
  `organizer_net` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `event_payments`
--

INSERT INTO `event_payments` (`id`, `participation_id`, `event_id`, `user_id`, `ticket_price`, `commission_rate`, `commission_amount`, `organizer_net`, `payment_status`, `paid_at`, `created_at`) VALUES
(1, 1, 17, 3, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-12-19 10:32:50', '2026-11-08 10:00:00'),
(2, 2, 17, 20, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-12-19 10:32:54', '2026-10-15 11:00:00'),
(3, 3, 17, 21, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-09-22 12:00:00', '2026-09-22 12:00:00'),
(4, 4, 17, 22, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-08-02 13:00:00', '2026-08-02 13:00:00'),
(5, 5, 17, 23, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-07-09 14:00:00', '2026-07-09 14:00:00'),
(6, 6, 17, 24, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-06-16 15:00:00', '2026-06-16 15:00:00'),
(7, 7, 17, 25, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-05-23 16:00:00', '2026-05-23 16:00:00'),
(8, 8, 17, 26, 180.00, 12.00, 21.60, 158.40, 'paid', '2026-12-03 17:00:00', '2026-12-03 17:00:00'),
(9, 9, 18, 3, 150.00, 8.00, 12.00, 138.00, 'paid', '2026-11-10 18:00:00', '2026-11-10 18:00:00'),
(10, 10, 18, 20, 150.00, 8.00, 12.00, 138.00, 'refunded', '2026-10-17 09:00:00', '2026-10-17 09:00:00'),
(11, 11, 18, 21, 150.00, 8.00, 12.00, 138.00, 'pending', NULL, '2026-09-24 10:00:00'),
(12, 12, 18, 22, 150.00, 8.00, 12.00, 138.00, 'pending', NULL, '2026-08-04 11:00:00'),
(13, 13, 18, 23, 150.00, 8.00, 12.00, 138.00, 'paid', '2026-07-11 12:00:00', '2026-07-11 12:00:00'),
(14, 14, 18, 24, 150.00, 8.00, 12.00, 138.00, 'paid', '2026-06-18 13:00:00', '2026-06-18 13:00:00'),
(15, 15, 18, 25, 150.00, 8.00, 12.00, 138.00, 'paid', '2026-05-25 14:00:00', '2026-05-25 14:00:00'),
(16, 16, 18, 26, 150.00, 8.00, 12.00, 138.00, 'paid', '2026-12-05 15:00:00', '2026-12-05 15:00:00'),
(17, 17, 19, 3, 120.00, 10.00, 12.00, 108.00, 'paid', '2026-11-12 16:00:00', '2026-11-12 16:00:00'),
(18, 18, 19, 20, 120.00, 10.00, 12.00, 108.00, 'paid', '2026-10-19 17:00:00', '2026-10-19 17:00:00'),
(19, 19, 19, 21, 120.00, 10.00, 12.00, 108.00, 'paid', '2026-09-26 18:00:00', '2026-09-26 18:00:00'),
(20, 20, 19, 22, 120.00, 10.00, 12.00, 108.00, 'refunded', '2026-08-06 09:00:00', '2026-08-06 09:00:00'),
(21, 21, 19, 23, 120.00, 10.00, 12.00, 108.00, 'pending', NULL, '2026-07-13 10:00:00'),
(22, 22, 19, 24, 120.00, 10.00, 12.00, 108.00, 'pending', NULL, '2026-06-20 11:00:00'),
(23, 23, 19, 25, 120.00, 10.00, 12.00, 108.00, 'paid', '2026-05-27 12:00:00', '2026-05-27 12:00:00'),
(24, 24, 19, 26, 120.00, 10.00, 12.00, 108.00, 'paid', '2026-12-07 13:00:00', '2026-12-07 13:00:00'),
(25, 25, 20, 3, 220.00, 12.00, 26.40, 193.60, 'paid', '2026-11-14 14:00:00', '2026-11-14 14:00:00'),
(26, 26, 20, 20, 220.00, 12.00, 26.40, 193.60, 'paid', '2026-10-21 15:00:00', '2026-10-21 15:00:00'),
(27, 27, 20, 21, 220.00, 12.00, 26.40, 193.60, 'paid', '2026-09-01 16:00:00', '2026-09-01 16:00:00'),
(28, 28, 20, 22, 220.00, 12.00, 26.40, 193.60, 'paid', '2026-08-08 17:00:00', '2026-08-08 17:00:00'),
(29, 29, 20, 23, 220.00, 12.00, 26.40, 193.60, 'paid', '2026-07-15 18:00:00', '2026-07-15 18:00:00'),
(30, 30, 20, 24, 220.00, 12.00, 26.40, 193.60, 'refunded', '2026-06-22 09:00:00', '2026-06-22 09:00:00'),
(31, 31, 20, 25, 220.00, 12.00, 26.40, 193.60, 'pending', NULL, '2026-05-02 10:00:00'),
(32, 32, 20, 26, 220.00, 12.00, 26.40, 193.60, 'paid', '2026-12-18 21:21:21', '2026-12-09 11:00:00'),
(33, 33, 21, 3, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-11-16 12:00:00', '2026-11-16 12:00:00'),
(34, 34, 21, 20, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-10-23 13:00:00', '2026-10-23 13:00:00'),
(35, 35, 21, 21, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-09-03 14:00:00', '2026-09-03 14:00:00'),
(36, 36, 21, 22, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-08-10 15:00:00', '2026-08-10 15:00:00'),
(37, 37, 21, 23, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-07-17 16:00:00', '2026-07-17 16:00:00'),
(38, 38, 21, 24, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-06-24 17:00:00', '2026-06-24 17:00:00'),
(39, 39, 21, 25, 95.00, 8.00, 7.60, 87.40, 'paid', '2026-05-04 18:00:00', '2026-05-04 18:00:00'),
(40, 40, 21, 26, 95.00, 8.00, 7.60, 87.40, 'refunded', '2026-12-11 09:00:00', '2026-12-11 09:00:00'),
(41, 41, 22, 3, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-12-18 21:29:59', '2026-11-18 10:00:00'),
(42, 42, 22, 20, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-12-19 10:32:46', '2026-10-25 11:00:00'),
(43, 43, 22, 21, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-09-05 12:00:00', '2026-09-05 12:00:00'),
(44, 44, 22, 22, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-08-12 13:00:00', '2026-08-12 13:00:00'),
(45, 45, 22, 23, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-07-19 14:00:00', '2026-07-19 14:00:00'),
(46, 46, 22, 24, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-06-26 15:00:00', '2026-06-26 15:00:00'),
(47, 47, 22, 25, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-05-06 16:00:00', '2026-05-06 16:00:00'),
(48, 48, 22, 26, 140.00, 10.00, 14.00, 126.00, 'paid', '2026-12-13 17:00:00', '2026-12-13 17:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `produit_chimique`
--

DROP TABLE IF EXISTS `produit_chimique`;
CREATE TABLE `produit_chimique` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `type` enum('engrais','pesticide','fongicide','herbicide','insecticide','autre') NOT NULL DEFAULT 'autre',
  `coefficient_toxicite` decimal(8,3) NOT NULL DEFAULT 0.000,
  `unite` enum('kg','g','L','mL','unite') NOT NULL DEFAULT 'kg',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Déchargement des données de la table `produit_chimique`
--

INSERT INTO `produit_chimique` (`id`, `nom`, `type`, `coefficient_toxicite`, `unite`, `actif`, `created_at`) VALUES
(1, 'Compost organique certifié', 'engrais', 0.200, 'kg', 1, '2026-12-10 10:06:21'),
(2, 'Bouillie bordelaise (cuivre)', 'fongicide', 1.500, 'kg', 1, '2026-12-10 10:06:21'),
(3, 'Engrais NPK minéral standard', 'engrais', 2.800, 'kg', 1, '2026-12-10 10:06:21'),
(4, 'Herbicide foliaire synthétique', 'herbicide', 6.500, 'L', 1, '2026-12-10 10:06:21');

-- --------------------------------------------------------

--
-- Structure de la table `traitement_produit`
--

DROP TABLE IF EXISTS `traitement_produit`;
CREATE TABLE `traitement_produit` (
  `id` int(11) NOT NULL,
  `id_agriculteur` int(11) NOT NULL,
  `parcelle_id` int(11) DEFAULT NULL,
  `parcelle_libelle` varchar(150) NOT NULL,
  `nom_methode` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `frequence_arrosage` varchar(120) DEFAULT NULL,
  `duree_developpement_jours` int(11) DEFAULT NULL,
  `periode_culture` varchar(120) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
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
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `can_write`, `created_at`) VALUES
(1, 'admin', 'admin@agrieco.tn', '$2b$10$5K4DgXhuS5A3oAQAs7VGVukB/gZYaDijfN26n8F2sy.8ZK6W7Qete', 'admin', 1, '2026-11-25 19:07:07'),
(3, 'fares', 'fares.mehdoui65@gmail.com', '$2y$10$b67fiZMX4VmOOcPTA96rHuYn3dm22B/8ZB5X/hU/hrkcwws5Z1cYG', 'client', 1, '2026-11-25 20:16:11'),
(4, 'farmer.brown', 'farmer1@gmail.com', '$2y$10$2LgQICU4z/0Qn1V/6pEJVenyh/93i9GcEqbNceOnaAZQSkSf9VRT6', 'agriculteur', 1, '2026-11-26 13:07:20'),
(18, 'val_test_user', 'valtest@agrieco.tn', '$2y$10$bjO1r.Zeii/jbnBC5AK0Lep4N8SJYRYu8aNm3dzsiIoCvI2ZxWQr.', 'agriculteur', 1, '2026-12-10 14:18:46'),
(19, 'demo_farmer_1', 'demo.farmer1@agrieco.tn', '$2y$10$rMHw0qTnNENfYdDIskcTYegID6WeKsmg.BoiFrvc/t53f7Wc7AOKO', 'agriculteur', 1, '2026-12-18 20:15:24'),
(20, 'demo_client_1', 'demo.client1@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24'),
(21, 'demo_client_2', 'demo.client2@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24'),
(22, 'demo_client_3', 'demo.client3@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24'),
(23, 'demo_client_4', 'demo.client4@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24'),
(24, 'demo_client_5', 'demo.client5@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24'),
(25, 'demo_client_6', 'demo.client6@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24'),
(26, 'demo_client_7', 'demo.client7@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1, '2026-12-18 20:15:24');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `declaration_chimique`
--
ALTER TABLE `declaration_chimique`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_decl_admin` (`calcule_par`),
  ADD KEY `idx_decl_agri_date` (`id_agriculteur`,`date_declaration`),
  ADD KEY `idx_decl_statut_note` (`statut`,`note_eco`);

--
-- Index pour la table `declaration_chimique_ligne`
--
ALTER TABLE `declaration_chimique_ligne`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ligne_produit` (`produit_id`),
  ADD KEY `idx_ligne_decl` (`declaration_id`);

--
-- Index pour la table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_status_start` (`status`,`start_datetime`),
  ADD KEY `idx_events_category` (`category_id`),
  ADD KEY `fk_events_organizer` (`organizer_id`),
  ADD KEY `fk_events_reviewer` (`reviewed_by`);

--
-- Index pour la table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Index pour la table `event_participations`
--
ALTER TABLE `event_participations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_event_user` (`event_id`,`user_id`),
  ADD KEY `fk_part_user` (`user_id`);

--
-- Index pour la table `event_payments`
--
ALTER TABLE `event_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payment_participation` (`participation_id`),
  ADD KEY `idx_payments_paid_status` (`paid_at`,`payment_status`),
  ADD KEY `idx_payments_event` (`event_id`),
  ADD KEY `idx_payments_user` (`user_id`);

--
-- Index pour la table `produit_chimique`
--
ALTER TABLE `produit_chimique`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`);

--
-- Index pour la table `traitement_produit`
--
ALTER TABLE `traitement_produit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_methode_agri` (`id_agriculteur`),
  ADD KEY `idx_methode_parcelle` (`parcelle_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `declaration_chimique`
--
ALTER TABLE `declaration_chimique`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `declaration_chimique_ligne`
--
ALTER TABLE `declaration_chimique_ligne`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `event_participations`
--
ALTER TABLE `event_participations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT pour la table `event_payments`
--
ALTER TABLE `event_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT pour la table `produit_chimique`
--
ALTER TABLE `produit_chimique`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `traitement_produit`
--
ALTER TABLE `traitement_produit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `declaration_chimique`
--
ALTER TABLE `declaration_chimique`
  ADD CONSTRAINT `fk_decl_admin` FOREIGN KEY (`calcule_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_decl_user` FOREIGN KEY (`id_agriculteur`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `declaration_chimique_ligne`
--
ALTER TABLE `declaration_chimique_ligne`
  ADD CONSTRAINT `fk_ligne_decl` FOREIGN KEY (`declaration_id`) REFERENCES `declaration_chimique` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ligne_produit` FOREIGN KEY (`produit_id`) REFERENCES `produit_chimique` (`id`);

--
-- Contraintes pour la table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_category` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`),
  ADD CONSTRAINT `fk_events_organizer` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_events_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `event_participations`
--
ALTER TABLE `event_participations`
  ADD CONSTRAINT `fk_part_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_part_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `event_payments`
--
ALTER TABLE `event_payments`
  ADD CONSTRAINT `fk_payment_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payment_participation` FOREIGN KEY (`participation_id`) REFERENCES `event_participations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `traitement_produit`
--
ALTER TABLE `traitement_produit`
  ADD CONSTRAINT `fk_methode_user` FOREIGN KEY (`id_agriculteur`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
