-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : lun. 07 déc. 2026 à 21:34
-- Version du serveur : 8.4.7
-- Version de PHP : 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `transport-ci`
--

-- --------------------------------------------------------

--
-- Structure de la table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `record_id` int NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user_action` (`user_id`,`action`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `auth_tokens`
--

DROP TABLE IF EXISTS `auth_tokens`;
CREATE TABLE IF NOT EXISTS `auth_tokens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_auth_tokens_user_id` (`user_id`),
  KEY `idx_auth_tokens_expires_at` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=259 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `auth_tokens`
--

INSERT INTO `auth_tokens` (`id`, `user_id`, `token_hash`, `expires_at`, `created_at`) VALUES
(243, 73, 'dac68ad9f965ef230b377f0e717c86f224e0d799df1619b455ce68dfd7b1f152', '2027-01-01 23:04:27', '2026-12-02 23:04:27'),
(244, 73, '9b982ea301bf352e3ea2f81b7d0eed64acc6cb938e3a0aea1e15c4da07abdf88', '2027-01-01 23:08:30', '2026-12-02 23:08:30'),
(245, 73, '679578c7a67da3ef99564817ff221da92feb65e4db5c1b11d80ba122ea8acd95', '2027-01-01 23:09:38', '2026-12-02 23:09:38'),
(246, 73, '5cfdd5620bf6e0828de07458d4da52b84da13230093076565c6c19acb0164fb2', '2027-01-02 22:27:17', '2026-12-03 22:27:17'),
(248, 74, '7b94dd50f81ca724a2c4d8b7a01bbd52d7f19f3c5390b6e20fe06595f2a588b6', '2027-01-02 23:04:56', '2026-12-03 23:04:56'),
(249, 73, 'd126fc34b02fbfd08fa9e78163f580c3d56bc9a07d1e61d2cebfb6958cf1e156', '2027-01-02 23:20:06', '2026-12-03 23:20:06'),
(251, 75, '9784a1d602ac2cb4c290958c750b3083f32585d48e56b4beee219b6c1257dd9a', '2027-01-02 23:24:28', '2026-12-03 23:24:28'),
(252, 77, '78f4638878dc0b19b55d9be279f510c1224c7fbf161df74026c2f3ee428c0a95', '2027-01-02 23:29:50', '2026-12-03 23:29:50'),
(253, 77, '041f3a6a5776804ca77b37b58897cc65735b60116bbf95cb1741cec90122f9f5', '2027-01-02 23:45:26', '2026-12-03 23:45:26'),
(254, 73, '3dec72d6637bc234fe8cf55f9bfa20e7c9be57d57f0084a406e4f531ac5ec039', '2027-01-06 18:01:43', '2026-12-07 18:01:43'),
(256, 74, '4f002d9bfc78ed352c5fce540a312209b1d951da6d5380f1c7b2450670f5972e', '2026-12-07 21:09:19', '2026-12-07 20:39:19'),
(257, 75, 'f6906af3ff26168dd1284982789b38f10eaf3e5105d56cb2d4c1939a2ff2511d', '2026-12-07 21:10:33', '2026-12-07 20:40:33'),
(258, 77, '0ace7cb1f6926556ec0709c4b706dcc551a0dcd4eea23424cf245b4ffc5f9584', '2027-01-06 20:43:12', '2026-12-07 20:43:12');

-- --------------------------------------------------------

--
-- Structure de la table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int DEFAULT NULL,
  `trip_id` int NOT NULL,
  `departure_station_id` int DEFAULT NULL,
  `arrival_station_id` int DEFAULT NULL,
  `seat_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `passenger_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passenger_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reservation_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','paid','cancelled','used') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservation_code` (`reservation_code`),
  UNIQUE KEY `unique_seat_per_trip` (`trip_id`,`seat_number`),
  KEY `idx_bookings_client` (`client_id`,`created_at`),
  KEY `idx_bookings_trip_status` (`trip_id`,`status`),
  KEY `idx_bookings_client_created` (`client_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `bookings`
--

INSERT INTO `bookings` (`id`, `client_id`, `trip_id`, `departure_station_id`, `arrival_station_id`, `seat_number`, `passenger_name`, `passenger_phone`, `reservation_code`, `total_price`, `status`, `created_at`, `updated_at`) VALUES
(1, 8, 1, 1, 4, '1A', 'Koffi Aya', '+2250707000101', 'RES-2026-001', 5000.00, 'confirmed', '2026-10-15 00:01:15', '2026-10-15 01:01:15'),
(2, 9, 2, 2, 5, '2B', 'Assamoi Kouame', '+2250707000102', 'RES-2026-002', 5000.00, '', '2026-10-15 00:01:15', '2026-10-15 01:01:15'),
(3, 62, 14, 50, 51, '1A', 'francois kone', '2250789451230', 'TR-42C935E165', 8500.00, 'paid', '2026-11-03 17:51:39', NULL),
(4, 62, 14, 50, 51, '1B', 'francois kone', '2250789451230', 'TR-02345A7532', 8500.00, 'paid', '2026-11-04 09:52:06', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `booking_return_legs`
--

DROP TABLE IF EXISTS `booking_return_legs`;
CREATE TABLE IF NOT EXISTS `booking_return_legs` (
  `booking_id` int UNSIGNED NOT NULL,
  `trip_id` int UNSIGNED NOT NULL,
  `departure_station_id` int UNSIGNED NOT NULL,
  `arrival_station_id` int UNSIGNED NOT NULL,
  `seat_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qr_payload` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ticket_status` enum('valide','utilise','annule') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valide',
  `validated_at` datetime DEFAULT NULL,
  `validated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `qr_payload` (`qr_payload`),
  UNIQUE KEY `uq_booking_return_trip_seat` (`trip_id`,`seat_number`),
  KEY `idx_booking_return_trip` (`trip_id`,`ticket_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `buses`
--

DROP TABLE IF EXISTS `buses`;
CREATE TABLE IF NOT EXISTS `buses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `registration_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bus_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Ordinaire',
  `bus_features` text COLLATE utf8mb4_unicode_ci,
  `total_seats` int NOT NULL,
  `gold_seats` smallint UNSIGNED NOT NULL DEFAULT '0',
  `silver_seats` smallint UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_buses_registration` (`registration_number`),
  KEY `idx_buses_company_status` (`company_id`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `buses`
--

INSERT INTO `buses` (`id`, `company_id`, `registration_number`, `label`, `photo_url`, `bus_type`, `bus_features`, `total_seats`, `gold_seats`, `silver_seats`, `is_active`, `created_at`) VALUES
(1, 11, 'CI-4852-ABJ', 'Car Demo 01', NULL, 'Ordinaire', NULL, 40, 0, 0, 1, '2026-08-29 22:39:22'),
(2, 1, 'CI-4853-ABJ', 'Bus Confort Abidjan-Bouaké', NULL, 'Climatisé', NULL, 45, 0, 0, 1, '2026-08-29 23:01:41'),
(3, 20, 'CI-4854-ABJ', '', NULL, 'Climatisé', '[\"Prises USB\"]', 40, 0, 0, 1, '2026-09-28 00:56:22'),
(4, 2, 'CI-5201-ABJ', 'STIF Comfort 01', 'https://via.placeholder.com/300x200/0066CC/FFFFFF?text=Bus4', 'Climatisé', NULL, 44, 0, 0, 1, '2026-10-15 01:00:30'),
(5, 2, 'CI-5202-ABJ', 'STIF Comfort 02', 'https://via.placeholder.com/300x200/0066CC/FFFFFF?text=Bus5', 'Climatisé', NULL, 44, 0, 0, 1, '2026-10-15 01:00:30'),
(6, 3, 'CI-5301-ABJ', 'Gbaka Classique 01', 'https://via.placeholder.com/300x200/009933/FFFFFF?text=Bus6', 'Ordinaire', NULL, 50, 0, 0, 1, '2026-10-15 01:00:30'),
(7, 3, 'CI-5302-ABJ', 'Gbaka Classique 02', 'https://via.placeholder.com/300x200/009933/FFFFFF?text=Bus7', 'Ordinaire', NULL, 50, 0, 0, 1, '2026-10-15 01:00:30'),
(8, 4, 'CI-5401-ABJ', 'Ivoir Bus 01', 'https://via.placeholder.com/300x200/CC0066/FFFFFF?text=Bus8', 'Climatisé', NULL, 44, 0, 0, 1, '2026-10-15 01:00:30'),
(9, 25, 'AB 4455 CI 01', '', NULL, 'VIP', '[]', 40, 0, 0, 1, '2026-11-03 16:32:48'),
(10, 25, 'AB 7766 CI 01', '', NULL, 'Ordinaire', '[\"Bagages inclus\"]', 40, 0, 0, 1, '2026-11-03 16:35:52'),
(11, 26, 'AB 1234 CI 01', '', NULL, 'Premium', '[\"WiFi à bord\"]', 48, 24, 24, 1, '2026-11-04 22:43:08'),
(12, 26, 'AB 2233 CI 01', '', NULL, 'Ordinaire', '[\"WiFi à bord\"]', 40, 0, 0, 1, '2026-11-04 22:43:36'),
(14, 11, 'TEST-TCI-001', 'Car de test TransportCI', NULL, 'Classique', NULL, 40, 0, 0, 1, '2026-11-05 22:23:27'),
(17, 28, 'AB 1236 CI 01', '', NULL, 'VIP', '[\"WiFi à bord\",\"Prises USB\",\"Bagages inclus\"]', 40, 0, 0, 1, '2026-12-03 22:54:14'),
(18, 28, 'AB 1122 CI 01', '', NULL, 'VIP', '[\"WiFi à bord\",\"Toilettes\",\"Sièges inclinables\",\"Eau offerte\",\"Prises USB\"]', 40, 0, 0, 1, '2026-12-03 22:55:19');

-- --------------------------------------------------------

--
-- Structure de la table `bus_seats`
--

DROP TABLE IF EXISTS `bus_seats`;
CREATE TABLE IF NOT EXISTS `bus_seats` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bus_id` int NOT NULL,
  `seat_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seat_row` int DEFAULT NULL,
  `seat_column` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bus_seat` (`bus_id`,`seat_number`)
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `bus_seats`
--

INSERT INTO `bus_seats` (`id`, `bus_id`, `seat_number`, `seat_row`, `seat_column`, `is_active`) VALUES
(1, 1, '1A', 1, 'A', 1),
(2, 1, '1B', 1, 'B', 1),
(3, 1, '2A', 2, 'A', 1),
(4, 1, '2B', 2, 'B', 1),
(5, 1, '3A', 3, 'A', 1),
(6, 1, '3B', 3, 'B', 1),
(7, 1, '4A', 4, 'A', 1),
(8, 1, '4B', 4, 'B', 1),
(9, 1, '5A', 5, 'A', 1),
(10, 1, '5B', 5, 'B', 1),
(11, 1, '6A', 6, 'A', 1),
(12, 1, '6B', 6, 'B', 1),
(13, 1, '7A', 7, 'A', 1),
(14, 1, '7B', 7, 'B', 1),
(15, 1, '8A', 8, 'A', 1),
(16, 1, '8B', 8, 'B', 1),
(17, 14, '1A', 1, 'A', 1),
(18, 14, '1B', 1, 'B', 1),
(19, 14, '1C', 1, 'C', 1),
(20, 14, '1D', 1, 'D', 1),
(21, 14, '2A', 2, 'A', 1),
(22, 14, '2B', 2, 'B', 1),
(23, 14, '2C', 2, 'C', 1),
(24, 14, '2D', 2, 'D', 1),
(25, 14, '3A', 3, 'A', 1),
(26, 14, '3B', 3, 'B', 1),
(27, 14, '3C', 3, 'C', 1),
(28, 14, '3D', 3, 'D', 1),
(29, 14, '4A', 4, 'A', 1),
(30, 14, '4B', 4, 'B', 1),
(31, 14, '4C', 4, 'C', 1),
(32, 14, '4D', 4, 'D', 1),
(33, 14, '5A', 5, 'A', 1),
(34, 14, '5B', 5, 'B', 1),
(35, 14, '5C', 5, 'C', 1),
(36, 14, '5D', 5, 'D', 1),
(37, 14, '6A', 6, 'A', 1),
(38, 14, '6B', 6, 'B', 1),
(39, 14, '6C', 6, 'C', 1),
(40, 14, '6D', 6, 'D', 1),
(41, 14, '7A', 7, 'A', 1),
(42, 14, '7B', 7, 'B', 1),
(43, 14, '7C', 7, 'C', 1),
(44, 14, '7D', 7, 'D', 1),
(45, 14, '8A', 8, 'A', 1),
(46, 14, '8B', 8, 'B', 1),
(47, 14, '8C', 8, 'C', 1),
(48, 14, '8D', 8, 'D', 1),
(49, 14, '9A', 9, 'A', 1),
(50, 14, '9B', 9, 'B', 1),
(51, 14, '9C', 9, 'C', 1),
(52, 14, '9D', 9, 'D', 1),
(53, 14, '10A', 10, 'A', 1),
(54, 14, '10B', 10, 'B', 1),
(55, 14, '10C', 10, 'C', 1),
(56, 14, '10D', 10, 'D', 1);

-- --------------------------------------------------------

--
-- Structure de la table `client_wallet_transactions`
--

DROP TABLE IF EXISTS `client_wallet_transactions`;
CREATE TABLE IF NOT EXISTS `client_wallet_transactions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `counterparty_user_id` int DEFAULT NULL,
  `direction` enum('credit','debit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_type` enum('topup','transfer','booking','refund','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('pending','completed','failed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `reference` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wallet_transaction_reference` (`reference`,`direction`),
  KEY `idx_wallet_user_date` (`user_id`,`created_at`),
  KEY `idx_wallet_counterparty` (`counterparty_user_id`,`created_at`)
) ;

-- --------------------------------------------------------

--
-- Structure de la table `companies`
--

DROP TABLE IF EXISTS `companies`;
CREATE TABLE IF NOT EXISTS `companies` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sigle` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` decimal(2,1) NOT NULL DEFAULT '0.0',
  `reviews_count` int NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `contact_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `max_buses` smallint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `companies`
--

INSERT INTO `companies` (`id`, `name`, `sigle`, `logo`, `logo_url`, `rating`, `reviews_count`, `description`, `contact_email`, `contact_phone`, `is_active`, `max_buses`, `created_at`, `updated_at`) VALUES
(1, 'UTB VIP Express', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(2, 'STIF Transport', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(3, 'Gbaka Express', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(4, 'Ivoir Bus', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-21 12:48:33', '2026-08-21 13:48:33'),
(5, 'SupraTransport', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-21 12:54:10', '2026-08-21 13:54:10'),
(6, 'prepa', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-21 13:10:58', '2026-08-21 14:10:58'),
(7, 'DEMOTransport', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-21 14:06:25', '2026-08-21 15:06:25'),
(8, 'demotest', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-24 21:13:57', NULL),
(9, 'DEMOTransport', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-27 19:00:41', NULL),
(10, 'DEMOTransport', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-28 22:52:38', NULL),
(11, 'TransportCI Demo', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-29 21:34:51', NULL),
(12, 'showexpress', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-08-29 23:25:05', NULL),
(13, 'Ivoiretest', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-09-04 12:20:13', NULL),
(14, 'Test Company Demo', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-09-04 12:22:58', NULL),
(15, 'YAKAF TRANSPORT', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-09-13 14:52:16', NULL),
(16, 'TransportCI Test Express', NULL, NULL, NULL, 0.0, 0, NULL, 'test@company.test', NULL, 1, 0, '2026-09-26 17:51:26', NULL),
(17, 'Compagnie Flow 1790445326', NULL, NULL, NULL, 0.0, 0, NULL, 'flow_directeur_1790445326@test.ci', NULL, 1, 0, '2026-09-26 17:55:26', NULL),
(18, 'Compagnie Flow 1790445363', NULL, NULL, NULL, 0.0, 0, NULL, 'flow_directeur_1790445363@test.ci', NULL, 1, 0, '2026-09-26 17:56:04', NULL),
(19, 'test 1', NULL, NULL, NULL, 0.0, 0, NULL, 'demo2@transport.test', NULL, 1, 0, '2026-09-26 18:08:54', NULL),
(20, 'DAVXD PRODUCTION', NULL, NULL, NULL, 0.0, 0, NULL, 'davxd@gmail.com', NULL, 1, 3, '2026-09-27 21:24:43', NULL),
(21, 'DATO', 'D', NULL, NULL, 0.0, 0, NULL, 'konan@gmail.com', '0749523774', 1, 3, '2026-10-02 10:51:03', NULL),
(22, 'Entreprise Test 1790938969258', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-10-02 11:02:49', NULL),
(23, 'dav', NULL, NULL, NULL, 0.0, 0, NULL, NULL, NULL, 1, 0, '2026-10-05 19:56:49', NULL),
(24, 'AKS', 'A', NULL, NULL, 0.0, 0, NULL, 'flan12@gmail.com', '0700223455', 1, 0, '2026-10-19 21:25:05', NULL),
(25, 'BADO TRANSPORT', 'BT', NULL, '/public/uploads/logos/65bc6a6a3d7134b675d4b942cb0dfd78.png', 0.0, 0, NULL, 'bado11@gmail.com', '0788334212', 1, 4, '2026-11-03 12:59:10', NULL),
(26, 'KJ TRANSPORT', 'KT', NULL, '/public/uploads/logos/b78ef08b452b77fc9d69a90e3c8c85d7.png', 0.0, 0, NULL, 'marc@gmail.com', '0788443325', 1, 2, '2026-11-04 22:38:23', NULL),
(28, 'ZIPA', 'Z', NULL, NULL, 0.0, 0, NULL, 'zipa@gmail.com', '+2250710767039', 1, 2, '2026-12-02 23:03:50', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `company_activity_logs`
--

DROP TABLE IF EXISTS `company_activity_logs`;
CREATE TABLE IF NOT EXISTS `company_activity_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `actor_user_id` int DEFAULT NULL,
  `actor_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_role` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `summary` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company_activity_created` (`company_id`,`id`),
  KEY `idx_company_activity_actor` (`company_id`,`actor_user_id`,`id`),
  KEY `fk_company_activity_actor` (`actor_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `company_activity_logs`
--

INSERT INTO `company_activity_logs` (`id`, `company_id`, `actor_user_id`, `actor_name`, `actor_role`, `action`, `entity_type`, `entity_id`, `summary`, `details`, `ip_address`, `created_at`) VALUES
(1, 20, 36, 'YOKOLI FRANCOIS', 'assistant', 'bus.created', 'bus', '3', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 1234 CI 01\"}', '::1', '2026-09-28 00:56:22'),
(2, 20, 36, 'YOKOLI FRANCOIS', 'assistant', 'admin.invited', 'user', '37', 'dav yao invité(e) comme administrateur de Abidjan.', '{\"role\": \"admin_ville\", \"city_id\": 39}', '::1', '2026-09-28 01:00:58'),
(3, 20, 36, 'YOKOLI FRANCOIS', 'assistant', 'station.created', 'station', '41', 'Gare GARE DP ajoutée à Abidjan.', NULL, '::1', '2026-09-29 09:46:15'),
(4, 20, 37, 'dav yao', 'admin_ville', 'staff.invited', 'user', '38', 'fatou koné invité(e) comme chef de gare à GARE DP ANGRE.', '{\"role\": \"chef_gare\", \"station_id\": 35}', '::1', '2026-09-29 10:49:35'),
(5, 20, 37, 'dav yao', 'admin_ville', 'staff.invited', 'user', '39', 'ange kouassi invité(e) comme chef de gare à GARE DP YOP.', '{\"role\": \"chef_gare\", \"station_id\": 36}', '::1', '2026-09-29 11:03:24'),
(6, 20, 37, 'dav yao', 'admin_ville', 'staff.invited', 'user', '40', 'nana koné invité(e) comme chef de gare à GARE DP BGV.', '{\"role\": \"chef_gare\", \"station_id\": 38}', '::1', '2026-09-29 12:08:27'),
(7, 20, 37, 'dav yao', 'admin_ville', 'staff.invited', 'user', '41', 'akissi elemen invité(e) comme chef de gare à GARE DP BGV.', '{\"role\": \"chef_gare\", \"station_id\": 38}', '::1', '2026-09-29 12:11:05'),
(8, 21, 43, 'KONAN YOAN', 'assistant', 'fleet.limit.updated', 'fleet', '21', 'Limite de flotte fixée à 0 cars.', '{\"max_buses\": 0}', '::1', '2026-10-02 12:29:08'),
(9, 21, 43, 'KONAN YOAN', 'assistant', 'fleet.limit.updated', 'fleet', '21', 'Limite de flotte fixée à 3 cars.', '{\"max_buses\": 3}', '::1', '2026-10-04 11:45:32'),
(10, 21, 43, 'KONAN YOAN', 'assistant', 'fleet.limit.updated', 'fleet', '21', 'Limite de flotte fixée à 3 cars.', '{\"max_buses\": 3}', '::1', '2026-10-04 11:49:36'),
(11, 21, 43, 'KONAN YOAN', 'assistant', 'admin.invited', 'user', '44', 'Aminata Koné invité(e) comme administrateur de Abidjan.', '{\"role\": \"admin_ville\", \"city_id\": 46}', '::1', '2026-10-04 13:09:07'),
(12, 21, 44, 'Aminata Koné', 'admin_ville', 'account.password.changed', 'user', '44', 'Mot de passe modifié pour Aminata Koné.', '{\"role\": \"admin_ville\"}', '::1', '2026-10-04 13:10:05'),
(13, 21, 44, 'Aminata Koné', 'admin_ville', 'staff.invited', 'user', '47', 'soulé poto invité(e) comme chef de gare à DATO yopougon.', '{\"role\": \"chef_gare\", \"station_id\": 42}', '::1', '2026-10-05 11:30:42'),
(14, 21, 47, 'soulé poto', 'chef_gare', 'account.activated', 'user', '47', 'Compte activé pour soulé poto.', '{\"role\": \"chef_gare\"}', '::1', '2026-10-05 11:31:13'),
(15, 24, 49, 'FLAN FLAN', 'assistant', 'admin.invited', 'user', '50', 'soulé koné invité(e) comme administrateur de Bouaké.', '{\"role\": \"admin_ville\", \"city_id\": 53}', '::1', '2026-10-19 22:33:20'),
(16, 24, 50, 'soulé koné', 'admin_ville', 'account.password.changed', 'user', '50', 'Mot de passe modifié pour soulé koné.', '{\"role\": \"admin_ville\"}', '::1', '2026-10-19 23:09:57'),
(17, 24, 50, 'soulé koné', 'admin_ville', 'staff.invited', 'user', '53', 'fatou yao invité(e) comme chef de gare à 220 logement.', '{\"role\": \"chef_gare\", \"station_id\": 48}', '::1', '2026-10-19 23:13:08'),
(18, 24, 53, 'fatou yao', 'chef_gare', 'account.activated', 'user', '53', 'Compte activé pour fatou yao.', '{\"role\": \"chef_gare\"}', '::1', '2026-10-19 23:34:50'),
(19, 25, 54, 'MARC KOUADIO', 'assistant', 'fleet.limit.updated', 'fleet', '25', 'Limite de flotte fixée à 4 cars.', '{\"max_buses\": 4}', '::1', '2026-11-03 13:08:41'),
(20, 25, 54, 'MARC KOUADIO', 'assistant', 'fleet.limit.updated', 'fleet', '25', 'Limite de flotte fixée à 4 cars.', '{\"max_buses\": 4}', '::1', '2026-11-03 13:08:46'),
(21, 25, 54, 'MARC KOUADIO', 'assistant', 'bus.created', 'bus', '9', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 4455 CI 01\"}', '::1', '2026-11-03 16:32:48'),
(22, 25, 54, 'MARC KOUADIO', 'assistant', 'bus.created', 'bus', '10', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 7766 CI 01\"}', '::1', '2026-11-03 16:35:52'),
(23, 25, 54, 'MARC KOUADIO', 'assistant', 'admin.invited', 'user', '59', 'sara koné invité(e) comme administrateur de Bouaké.', '{\"role\": \"admin_ville\", \"city_id\": 56}', '::1', '2026-11-03 16:58:49'),
(24, 25, 59, 'sara koné', 'admin_ville', 'account.password.changed', 'user', '59', 'Mot de passe modifié pour sara koné.', '{\"role\": \"admin_ville\"}', '::1', '2026-11-03 16:59:16'),
(25, 25, 54, 'MARC KOUADIO', 'assistant', 'admin.invited', 'user', '60', 'imane kouassi invité(e) comme administrateur de Abidjan.', '{\"role\": \"admin_ville\", \"city_id\": 55}', '::1', '2026-11-03 17:01:25'),
(26, 25, 60, 'imane kouassi', 'admin_ville', 'account.password.changed', 'user', '60', 'Mot de passe modifié pour imane kouassi.', '{\"role\": \"admin_ville\"}', '::1', '2026-11-03 17:01:44'),
(27, 25, 60, 'imane kouassi', 'admin_ville', 'staff.invited', 'user', '61', 'fatou coulibaly invité(e) comme chef de gare à Gare centrale.', '{\"role\": \"chef_gare\", \"station_id\": 50}', '::1', '2026-11-03 17:06:57'),
(28, 25, 61, 'fatou coulibaly', 'chef_gare', 'account.activated', 'user', '61', 'Compte activé pour fatou coulibaly.', '{\"role\": \"chef_gare\"}', '::1', '2026-11-03 17:07:19'),
(29, 25, 61, 'fatou coulibaly', 'chef_gare', 'trip.created', 'trip', '14', 'Trajet #14 créé depuis Gare centrale.', '{\"status\": \"publie\", \"departure_date\": \"2026-11-04\", \"departure_time\": \"08:00\", \"arrival_station_id\": 51, \"departure_station_id\": 50}', '::1', '2026-11-03 17:08:42'),
(30, 25, 62, 'francois kone', 'client', 'booking.created', 'booking', '3', 'Réservation TR-42C935E165 confirmée pour Abidjan → Bouaké.', '{\"trip_id\": 14, \"seat_number\": \"1A\", \"return_trip_id\": null, \"arrival_station_id\": 51, \"return_seat_number\": null, \"departure_station_id\": 50}', '::1', '2026-11-03 17:51:39'),
(31, 25, 62, 'francois kone', 'client', 'booking.created', 'booking', '4', 'Réservation TR-02345A7532 confirmée pour Abidjan → Bouaké.', '{\"trip_id\": 14, \"seat_number\": \"1B\", \"return_trip_id\": null, \"arrival_station_id\": 51, \"return_seat_number\": null, \"departure_station_id\": 50}', '::1', '2026-11-04 09:52:06'),
(32, 26, 63, 'KOUASSI Marc', 'assistant', 'fleet.limit.updated', 'fleet', '26', 'Limite de flotte fixée à 2 cars.', '{\"max_buses\": 2}', '::1', '2026-11-04 22:42:30'),
(33, 26, 63, 'KOUASSI Marc', 'assistant', 'bus.created', 'bus', '11', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 1234 CI 01\"}', '::1', '2026-11-04 22:43:08'),
(34, 26, 63, 'KOUASSI Marc', 'assistant', 'bus.created', 'bus', '12', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 2233 CI 01\"}', '::1', '2026-11-04 22:43:36'),
(35, 26, 63, 'KOUASSI Marc', 'assistant', 'fleet.limit.updated', 'fleet', '26', 'Limite de flotte fixée à 3 cars.', '{\"max_buses\": 3}', '::1', '2026-11-04 22:43:44'),
(36, 26, 63, 'KOUASSI Marc', 'assistant', 'fleet.limit.updated', 'fleet', '26', 'Limite de flotte fixée à 2 cars.', '{\"max_buses\": 2}', '::1', '2026-11-04 22:43:49'),
(37, 26, 63, 'KOUASSI Marc', 'assistant', 'admin.invited', 'user', '64', 'JOSH KONE invité(e) comme administrateur de Abidjan.', '{\"role\": \"admin_ville\", \"city_id\": 60}', '::1', '2026-11-04 22:44:42'),
(38, 26, 64, 'JOSH KONE', 'admin_ville', 'account.password.changed', 'user', '64', 'Mot de passe modifié pour JOSH KONE.', '{\"role\": \"admin_ville\"}', '::1', '2026-11-04 22:45:08'),
(39, 26, 64, 'JOSH KONE', 'admin_ville', 'staff.invited', 'user', '66', 'fatou coulybaly invité(e) comme chef de gare à AJ AB.', '{\"role\": \"chef_gare\", \"station_id\": 52}', '::1', '2026-11-04 22:46:31'),
(40, 26, 66, 'fatou coulybaly', 'chef_gare', 'account.activated', 'user', '66', 'Compte activé pour fatou coulybaly.', '{\"role\": \"chef_gare\"}', '::1', '2026-11-04 22:46:58'),
(41, 26, 66, 'fatou coulybaly', 'chef_gare', 'trip.created', 'trip', '15', 'Trajet #15 créé depuis AJ AB.', '{\"status\": \"publie\", \"departure_date\": \"2026-11-05\", \"departure_time\": \"08:00\", \"arrival_station_id\": 53, \"departure_station_id\": 52}', '::1', '2026-11-04 22:48:53'),
(43, 28, 73, 'IVAN AKE', 'assistant', 'fleet.limit.updated', 'fleet', '28', 'Limite de flotte fixée à 2 cars.', '{\"max_buses\": 2}', '::1', '2026-12-03 22:49:27'),
(44, 28, 73, 'IVAN AKE', 'assistant', 'fleet.limit.updated', 'fleet', '28', 'Limite de flotte fixée à 2 cars.', '{\"max_buses\": 2}', '::1', '2026-12-03 22:49:34'),
(45, 28, 73, 'IVAN AKE', 'assistant', 'bus.created', 'bus', '17', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 1236 CI 01\"}', '::1', '2026-12-03 22:54:14'),
(46, 28, 73, 'IVAN AKE', 'assistant', 'bus.created', 'bus', '18', 'Un car a été ajouté à la flotte.', '{\"registration_number\": \"AB 1122 CI 01\"}', '::1', '2026-12-03 22:55:19'),
(47, 28, 73, 'IVAN AKE', 'assistant', 'admin.invited', 'user', '74', 'Brice KONE invité(e) comme administrateur de Abidjan.', '{\"role\": \"admin_ville\", \"city_id\": 65}', '::1', '2026-12-03 22:59:33'),
(48, 28, 74, 'Brice KONE', 'admin_ville', 'account.activated', 'user', '74', 'Compte activé pour Brice KONE.', '{\"role\": \"admin_ville\"}', '::1', '2026-12-03 23:04:13'),
(49, 28, 73, 'IVAN AKE', 'assistant', 'admin.invited', 'user', '75', 'FRANCK DJIBRI invité(e) comme administrateur de Bouaké.', '{\"role\": \"admin_ville\", \"city_id\": 66}', '::1', '2026-12-03 23:22:13'),
(50, 28, 75, 'FRANCK DJIBRI', 'admin_ville', 'account.activated', 'user', '75', 'Compte activé pour FRANCK DJIBRI.', '{\"role\": \"admin_ville\"}', '::1', '2026-12-03 23:24:09'),
(51, 28, 75, 'FRANCK DJIBRI', 'admin_ville', 'staff.invited', 'user', '76', 'IB SULO invité(e) comme chef de gare à ZIPA 3.', '{\"role\": \"chef_gare\", \"station_id\": 62}', '::1', '2026-12-03 23:26:08'),
(52, 28, 76, 'IB SULO', 'chef_gare', 'account.activated', 'user', '76', 'Compte activé pour IB SULO.', '{\"role\": \"chef_gare\"}', '::1', '2026-12-03 23:26:29'),
(53, 28, 75, 'FRANCK DJIBRI', 'admin_ville', 'staff.invited', 'user', '77', 'fati osama invité(e) comme chef de gare à ZIPA 4.', '{\"role\": \"chef_gare\", \"station_id\": 63}', '::1', '2026-12-03 23:29:03'),
(54, 28, 77, 'fati osama', 'chef_gare', 'account.activated', 'user', '77', 'Compte activé pour fati osama.', '{\"role\": \"chef_gare\"}', '::1', '2026-12-03 23:29:43'),
(55, 28, 77, 'fati osama', 'chef_gare', 'trip.created', 'trip', '18', 'Trajet #18 créé depuis ZIPA 4.', '{\"status\": \"publie\", \"departure_date\": \"2026-12-04\", \"departure_time\": \"08:00\", \"arrival_station_id\": 60, \"departure_station_id\": 63}', '::1', '2026-12-03 23:51:16'),
(56, 28, 77, 'fati osama', 'chef_gare', 'staff.invited', 'user', '78', 'marie eco invité(e) comme guichetier à ZIPA 4.', '{\"role\": \"guichetier\", \"station_id\": 63}', '::1', '2026-12-07 20:48:31'),
(57, 28, 78, 'marie eco', 'guichetier', 'account.activated', 'user', '78', 'Compte activé pour marie eco.', '{\"role\": \"guichetier\"}', '::1', '2026-12-07 20:48:58');

-- --------------------------------------------------------

--
-- Structure de la table `company_invitations`
--

DROP TABLE IF EXISTS `company_invitations`;
CREATE TABLE IF NOT EXISTS `company_invitations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `email` varchar(191) NOT NULL,
  `token` varchar(100) NOT NULL,
  `role` enum('owner','agent') DEFAULT 'agent',
  `created_by` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `accepted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `company_id` (`company_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `company_member_sessions`
--

DROP TABLE IF EXISTS `company_member_sessions`;
CREATE TABLE IF NOT EXISTS `company_member_sessions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_role` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logged_in_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_company_sessions_recent` (`company_id`,`last_seen_at`),
  KEY `idx_company_sessions_login` (`company_id`,`logged_in_at`),
  KEY `idx_company_sessions_role` (`company_id`,`actor_role`,`logged_in_at`),
  KEY `fk_company_sessions_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `company_member_sessions`
--

INSERT INTO `company_member_sessions` (`id`, `company_id`, `user_id`, `token_hash`, `actor_name`, `actor_role`, `ip_address`, `user_agent`, `logged_in_at`, `last_seen_at`, `ended_at`) VALUES
(1, 1, 15, '4ee4454600ba645a22179fb905a6d19f7be22e9bb7f78a52e225beb45bc78b28', 'Test User', 'agent', NULL, NULL, '2026-09-13 02:29:49', '2026-09-13 02:29:49', NULL),
(2, 1, 15, '9822dd215021a809de67a29cd2d17556f8889433efb427d1d4ac5faf9c358ad6', 'Test User', 'agent', NULL, NULL, '2026-09-13 02:35:04', '2026-09-13 02:35:04', NULL),
(3, 1, 15, 'ba30ebd8bf0b4c6489fdd958464f3761f654eeefbe39d2238d8f536198e0e4ca', 'Test User', 'agent', NULL, NULL, '2026-09-13 02:37:37', '2026-09-13 02:37:37', NULL),
(4, 1, 15, '3b3d5e5e7d3a0d4613ffca798e17c4317478e1d022dfe8a525ba7b3a03aad355', 'Test User', 'agent', NULL, NULL, '2026-09-13 04:13:08', '2026-09-13 04:13:08', NULL),
(5, 1, 15, 'b5f5087a84ed6ae2679f73b617c04bb7dddc76ca7a95ca310404ae4282a3539c', 'Test User', 'agent', NULL, NULL, '2026-09-13 04:13:21', '2026-09-13 04:13:21', NULL),
(6, 1, 15, '8aadc0c28290b97b9437eb71f0c8b9edf045f2c6a4a8fa4504646b19f293086a', 'Test User', 'agent', NULL, NULL, '2026-09-13 04:24:44', '2026-09-13 04:24:44', NULL),
(7, 1, 15, '2a78aa2c0f31e165f5807a090cae6585c3572e8fbddffc2d0f2e725c0b944bb7', 'Test User', 'agent', NULL, NULL, '2026-09-26 18:47:31', '2026-09-26 18:47:31', NULL),
(8, 1, 15, '9de4dde693e2fab62f9cb3b03f9854fd85ebcb786a590fa504bcaeab5db30968', 'Test User', 'agent', NULL, NULL, '2026-09-26 18:51:26', '2026-09-26 18:51:26', NULL),
(9, 1, 15, '285b77c725f17f97cccf1a7444c4973c7882bb5683a1aeba7c05dbe69366df8f', 'Test User', 'agent', NULL, NULL, '2026-09-26 18:51:26', '2026-09-26 18:51:26', NULL),
(10, 1, 27, '15b45a0713e3440a302920cc188c87b1a54f35273a5a0ede10106646ed61ffc5', 'Admin Ville', 'admin_ville', NULL, NULL, '2026-09-13 04:35:55', '2026-09-13 04:35:55', NULL),
(11, 8, 11, 'dbcd8d49239577e95b26cdd59be90afbae30a1f30368bfd2ca3f93657eac64a1', 'david david', 'assistant', NULL, NULL, '2026-09-26 19:10:22', '2026-09-26 19:10:22', NULL),
(12, 8, 11, 'e76238b424b4ee32f1639689faa5ae444f50d5895fa0528babae00b21ef97a2b', 'david david', 'assistant', NULL, NULL, '2026-09-26 19:19:36', '2026-09-26 19:19:36', NULL),
(13, 8, 11, '564c6c1fc8ad35a4368830c4b8a139d07da0c78826dd49c46e27ecf52783c246', 'david david', 'assistant', NULL, NULL, '2026-09-26 19:34:22', '2026-09-26 19:34:22', NULL),
(14, 8, 11, 'cb25c21dcdb4ac209032e758a481d2b26154ba3b2adbd925d074d10f4836d6d7', 'david david', 'assistant', NULL, NULL, '2026-09-26 20:07:27', '2026-09-26 20:07:27', NULL),
(15, 8, 11, '46f533290a4a74d2953bb0d65d0b880abf10f7159b1d71e7565b0724fdc224d6', 'david david', 'assistant', NULL, NULL, '2026-09-26 21:26:26', '2026-09-26 21:26:26', NULL),
(16, 8, 11, 'fbea2e6b55fdf68a0d9531f230d09de762e025ee1af8b1df4ab363afdfccaae0', 'david david', 'assistant', NULL, NULL, '2026-09-30 11:38:26', '2026-09-30 11:38:26', NULL),
(17, 13, 21, 'c0ea29570501a74cbec8cc5c15c10de323b03035f11350898a771644ca414540', 'yoan yokoli', 'assistant', NULL, NULL, '2026-09-04 14:33:36', '2026-09-04 14:33:36', NULL),
(18, 13, 21, '00ffc7b1a320672c42a032f9a0ca7e579e73cfda793f608140c2bb0f60dbcdab', 'yoan yokoli', 'assistant', NULL, NULL, '2026-09-04 15:21:35', '2026-09-04 15:21:35', NULL),
(19, 13, 21, 'cf465b15941ddd2d9f8e18e4ab4d61e90b030600ac95393de5b866b0707d6c93', 'yoan yokoli', 'assistant', NULL, NULL, '2026-09-04 16:47:10', '2026-09-04 16:47:10', NULL),
(20, 15, 28, 'dc73531290e8eaf7b2e577b677e0478bf2a2c948663bb049e1d2d5c786cc98f6', 'FRANCOIS YOKOLI', 'assistant', NULL, NULL, '2026-09-13 04:48:58', '2026-09-13 04:48:58', NULL),
(21, 15, 28, '71bb8f9f50675fa491e573469b9c15a136ac51fc9379fd26a185d99622797d21', 'FRANCOIS YOKOLI', 'assistant', NULL, NULL, '2026-09-13 15:51:06', '2026-09-13 15:51:06', NULL),
(22, 17, 33, '3502acfa93bacc4fea62cb9a3bc3ad90f070e585191094d69009dcca0466dbb3', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:55:26', '2026-09-26 18:55:26', NULL),
(23, 17, 33, 'd1c0b79a8b2145c446384cf07c54c284eff52b917bdc3303be3cabec7df12363', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:55:26', '2026-09-26 18:55:26', NULL),
(24, 17, 33, 'ae996587218f771714ae801a34dfb7baea9b2031a34c6033c2dcbcaa3cc374a3', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:55:26', '2026-09-26 18:55:26', NULL),
(25, 18, 34, 'bea6e3f3293335ae87eeea2224ef23a09974dbb407e532dd117f21a7af0f79b4', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:56:04', '2026-09-26 18:56:04', NULL),
(26, 18, 34, '43b4fa02f8377e046ee01f58a8e914312f44d3a274cd7d998c558015b44af029', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:56:04', '2026-09-26 18:56:04', NULL),
(27, 18, 34, '80092c0cf7798bd0ef0152791a1cc2550bd2445b2876885909c04b5928b8f69a', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:56:04', '2026-09-26 18:56:04', NULL),
(28, 18, 34, '9a1d9fe927d0dfce585fcf4965fc35219898c5c3a489fdae0f2ea23c9bbea417', 'Jean Koffi', 'assistant', NULL, NULL, '2026-09-26 18:56:04', '2026-09-26 18:56:04', NULL),
(29, 20, 36, '77d8421f6a47053ada5ca3b2415e91679a655057eb60cc73b632236b80295669', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-09-27 22:29:23', '2026-09-27 22:29:23', NULL),
(30, 20, 36, '807f5999c1aa5c1198ab3906daf33193a7a0d5c80f331726961613561cf5ffca', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-09-28 00:59:28', '2026-09-28 00:59:28', NULL),
(31, 20, 36, 'fadfa92c7d419e4bfef5bbc92da740f89b3887f150103937b3e4ae44c833afb1', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-09-28 01:03:59', '2026-09-28 01:03:59', NULL),
(32, 20, 36, '3c90acd71222214bc6fc3e3202503b3b0ca44d38c06bff160c48753f47f011f0', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-09-28 13:41:31', '2026-09-28 13:41:31', NULL),
(33, 20, 36, '539bf103e844f8e854d1bd4be79eb8a862b4a5ed7917d4d7f388b6fa4293b9bd', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-10-02 11:51:03', '2026-10-02 11:51:03', NULL),
(34, 20, 36, '7dc29a49274e30a43fbb75a4d2532a35bab6a1b955d1341c65127d373911b83a', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-10-02 11:56:33', '2026-10-02 11:56:33', NULL),
(35, 20, 36, '1baaa9cc2e680f895a1e0d6d256874ad0380474fd77b3520004a5e0aee2844e0', 'YOKOLI FRANCOIS', 'assistant', NULL, NULL, '2026-10-02 12:10:34', '2026-10-02 12:10:34', NULL),
(36, 20, 37, 'a973423adc1aed2b68b4fa00f0c1818bbd9b9e57d9822d6b02b4fe9d8ffd203e', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-28 01:37:57', '2026-09-28 01:37:57', NULL),
(37, 20, 37, '447f0107f6dfcea000b1dfcb059af5f1f2b1a5910a716bf6e42c55eb959a87fc', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-28 01:45:34', '2026-09-28 01:45:34', NULL),
(38, 20, 37, 'f0bb7eece7805bfca56bdc7ef3e187ae58cf7162ee3ace7c3c114e4c68ee88c9', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-29 10:41:51', '2026-09-29 10:41:51', NULL),
(39, 20, 37, '3626a4dbde698bd011d55b392dbbce6c3338f13b6a79ef475d560d2ee2433c07', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-29 10:59:54', '2026-09-29 10:59:54', NULL),
(40, 20, 37, 'b90154cf49c9aedc4d430edc744d49092a3c6d1f18e38518fc99c24e0f1e4157', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-29 13:32:01', '2026-09-29 13:32:01', NULL),
(41, 20, 37, '97be4c4f72e1569be818f2af2a2532b3570a05336b31f11816f7036ca17c3fb7', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-29 13:37:49', '2026-09-29 13:37:49', NULL),
(42, 20, 37, '0ac36a65a46cb244c9ea6cec9b1afbadbcd25256b78b64e4a39f9dd1a7a9e4d3', 'dav yao', 'admin_ville', NULL, NULL, '2026-09-29 13:50:05', '2026-09-29 13:50:05', NULL),
(43, 21, 43, '2d29f849b6fb344e7664f953e9769e8459307c86ec75cf8a6877a30cc2a5e80c', 'KONAN YOAN', 'assistant', NULL, NULL, '2026-10-02 12:13:00', '2026-10-02 12:13:00', NULL),
(44, 21, 43, '7b2d0b7f9ae6edb77559fcd090b4a0f866c51daa541fb9bebb1969be11280704', 'KONAN YOAN', 'assistant', NULL, NULL, '2026-10-02 12:14:36', '2026-10-04 13:10:03', NULL),
(45, 21, 43, '1262a477fb285f4521e813168c3ac1133e828f3189e90a40c77fcafc50c95e54', 'KONAN YOAN', 'assistant', NULL, NULL, '2026-10-03 11:33:05', '2026-10-06 22:21:16', NULL),
(46, 21, 43, '3a20e3a41c8519d37cdac3b4d431b01cc4372cf3531fca5a1d7f747263e4d18b', 'KONAN YOAN', 'assistant', NULL, NULL, '2026-10-03 12:10:59', '2026-10-05 20:54:14', '2026-10-05 20:54:14'),
(47, 22, 42, '0bb9f0340b6c6e30b31c3c3722437e105fd5a49dfb5442058766bb2c0ff2dbd7', 'Compte Test', 'assistant', NULL, NULL, '2026-10-02 12:02:49', '2026-10-02 12:02:49', NULL),
(48, 22, 42, '5acfca1c043c3bd6f5696282b0d893c85e65c7e0a506d49148db3cca13660738', 'Compte Test', 'assistant', NULL, NULL, '2026-10-02 12:08:42', '2026-10-02 12:08:42', NULL),
(49, 19, 35, 'bb3b3bc9ea4b2ce81817c83750cb5737f96c34bdb41f0f9d65fe95bf84f919fe', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-27 09:03:22', '2026-09-27 09:03:22', NULL),
(50, 19, 35, 'e2c6640fef57c2b488a1e13d15568a415e4a4d1cbfc4c48b2541c49e5bb610af', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-27 10:49:13', '2026-09-27 10:49:13', NULL),
(51, 19, 35, '470fa5ed1915d4399b8aa17096ee2e0d3c9e0b8e126d4a0e1f81c69626602cc4', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-27 17:09:48', '2026-09-27 17:09:48', NULL),
(52, 19, 35, '1d92783d367e2ad4f3508cdf073183c734aee5bbfed5649f894d23e05c5eef49', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-28 00:58:31', '2026-09-28 00:58:31', NULL),
(53, 19, 35, 'f237b31ab762783d594444baa3fc118eae655b237058a67565ff60298d02bf7f', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-28 00:59:04', '2026-09-28 00:59:04', NULL),
(54, 19, 35, '18bfc844654a069dcc57ecbcb6bc11214245c44913ba3d483b1c5e7568f61161', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-28 01:01:18', '2026-09-28 01:01:18', NULL),
(55, 19, 35, '632726c7386bb9e832eab2c34c47b3aa4c5db34767566fdc55aa8d4bdaf5e721', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-29 10:19:47', '2026-09-29 10:19:47', NULL),
(56, 19, 35, 'e5d104a763ec7d72e859a17b0c4c90a15109c1a20139ab32488b98b2309b6328', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-29 10:39:52', '2026-09-29 10:39:52', NULL),
(57, 19, 35, 'bb915bdb0fde4bf47bac7ab47f8ebcbb6b535d406fbc5f834256d7ef1de38a73', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-29 10:57:27', '2026-09-29 10:57:27', NULL),
(58, 19, 35, 'ba0853f6497b43772b8869289530aa9cf1ef9d39a889d3f580ce2715b045335e', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-09-29 13:35:54', '2026-09-29 13:35:54', NULL),
(59, 19, 35, '1c2abcbbdce668afca6f3594bc3bc4f198d3f88aa5efd82a79b1081ccdf958a0', 'Test local Chef de gare', 'chef_gare', NULL, NULL, '2026-10-02 12:07:58', '2026-10-02 12:07:58', NULL),
(64, 21, 44, '410fc7145fba77d43f02c6f0b5587997047611a745e2430bccfbbdced449be65', 'Aminata Koné', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.139.1 Chrome/150.0.7871.250 Electron/43.6.0 Safari/537.36', '2026-10-04 13:10:18', '2026-10-05 10:18:10', NULL),
(65, 21, 43, '0e00c7e481986d6b2a8dfa9b5a377d5964de14e2a1b927283ebc76fd5c6c008e', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.139.1 Chrome/150.0.7871.250 Electron/43.6.0 Safari/537.36', '2026-10-05 10:19:49', '2026-10-05 11:10:19', NULL),
(66, 21, 44, '684438dae7beebcab24c71c4150efde7f1a905f0dfa53135396a8a2ed20596fa', 'Aminata Koné', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.139.1 Chrome/150.0.7871.250 Electron/43.6.0 Safari/537.36', '2026-10-05 11:10:59', '2026-10-05 11:30:16', NULL),
(67, 21, 47, 'c4dbd97b7052157a00a2231f250b79957be28a84bf082862089b4e5b8ae9ddb8', 'soulé poto', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.139.1 Chrome/150.0.7871.250 Electron/43.6.0 Safari/537.36', '2026-10-05 11:31:36', '2026-10-05 12:19:36', NULL),
(68, 21, 44, '26840a851c8a143468c67504e049a17e75962799921f8b5a6480203dd0758581', 'Aminata Koné', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.139.1 Chrome/150.0.7871.250 Electron/43.6.0 Safari/537.36', '2026-10-05 12:19:53', '2026-10-05 13:57:57', NULL),
(69, 21, 43, 'd3ff1af5b7b4acc794b7a166cf37fe511844a26ccd12f2347a60279d56899edc', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.140.0 Chrome/150.0.7871.250 Electron/43.7.3 Safari/537.36', '2026-10-05 14:00:23', '2026-10-05 14:03:34', NULL),
(70, 21, 43, '7c4e787be6f18072de9acd4a1939761661612ae63b754a0611c7964ba8e7b328', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.140.0 Chrome/150.0.7871.250 Electron/43.7.3 Safari/537.36', '2026-10-05 14:05:04', '2026-10-05 14:05:04', NULL),
(71, 21, 43, 'f424d37a6af7ef284d776b6e893c25c6da523bdc1c3da6d9f4a1cc2e5da927cf', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.140.0 Chrome/150.0.7871.250 Electron/43.7.3 Safari/537.36', '2026-10-05 14:07:32', '2026-10-05 21:11:44', '2026-10-05 21:11:44'),
(72, 21, 43, 'fd0c67ab6a656c0ad4fa7137f7e6f530548c60933946c39f3b00832bad4b27b5', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-05 20:54:18', '2026-10-05 20:55:54', '2026-10-05 20:55:54'),
(73, 23, 48, '4d50ed0ec2ad928f0b064ff707a6e2c01c8b36074acb557c9d95c4ca07f976b7', 'yuio yuio', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-05 21:00:33', '2026-10-15 00:46:22', '2026-10-15 00:46:22'),
(74, 21, 47, '375c12c752940253899f2936f842770b8cd9dc2602a201d4a5c0bff766a0a898', 'soulé poto', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.140.0 Chrome/150.0.7871.250 Electron/43.7.3 Safari/537.36', '2026-10-05 21:15:36', '2026-10-06 10:46:16', NULL),
(75, 21, 43, 'f428c59b1e81c152e3c28b0e856d73e041e932322f133d3d3344e6628063027d', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.140.0 Chrome/150.0.7871.250 Electron/43.7.3 Safari/537.36', '2026-10-06 10:47:50', '2026-10-19 19:35:07', NULL),
(76, 21, 43, '39edac2c4dafab3febf4ee8fb07ea40ad60956f08c1b434244bc00f68bfc8aa6', 'KONAN YOAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-15 00:46:34', '2026-10-15 03:11:50', NULL),
(77, 24, 49, '90ccc822cc85bd2af9dcedb223966e6f0bb4a67d4afca37d97ec4da1ddfdec50', 'FLAN FLAN', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.142.0 Chrome/150.0.7871.250 Electron/43.7.7 Safari/537.36', '2026-10-19 22:30:08', '2026-10-19 23:09:34', NULL),
(78, 24, 50, '6320b25c5a4f79e936e91aeaafded0f80770c4fed5fd88aa0d2420fd9d04d73b', 'soulé koné', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.142.0 Chrome/150.0.7871.250 Electron/43.7.7 Safari/537.36', '2026-10-19 23:10:12', '2026-10-19 23:27:49', NULL),
(79, 24, 53, '53c9f7c97cc08309f4f8923a36c2e5df88b12613cb70a96c825d750f53c5195a', 'fatou yao', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.142.0 Chrome/150.0.7871.250 Electron/43.7.7 Safari/537.36', '2026-10-19 23:34:59', '2026-10-20 00:07:20', NULL),
(80, 25, 54, '8517b4eec2c746677daeb15acf7afd30e3d3c27bc2a1cc6a7259c8e4ebcca4f5', 'MARC KOUADIO', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 13:07:23', '2026-11-03 16:58:23', NULL),
(81, 25, 59, 'd7cbad473309df7677a3ddecb27d471703ccfd22ce23a66214e8eaac4dfe5ed6', 'sara koné', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 16:59:25', '2026-11-03 16:59:25', NULL),
(82, 25, 54, 'f328659879159359aac47d7bb23ef9493d84a496b34f8d4c5a2456e9946dc4c8', 'MARC KOUADIO', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 17:00:47', '2026-11-03 17:00:47', NULL),
(83, 25, 60, 'e8e18301e7863a2fe682afa876dbc684245dbaae75fe28d7eac27feaa075129d', 'imane kouassi', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 17:01:52', '2026-11-03 17:01:52', NULL),
(84, 25, 54, 'c39c9de5f8c0280e546ce596c9c968adcac5e97488592e874e6d41f30ffb59b7', 'MARC KOUADIO', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 17:03:42', '2026-11-03 17:05:52', NULL),
(85, 25, 60, '599f46304acda99adaa93d0aa030560d9d2428fbc61ee45495142a24652cef73', 'imane kouassi', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 17:06:16', '2026-11-03 17:06:16', NULL),
(86, 25, 61, 'fb66535ce44cc45996e0adb8536f343608f2d9fef2af628a92b09901f66d393c', 'fatou coulibaly', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-03 17:07:26', '2026-11-04 22:32:52', NULL),
(87, 25, 60, '9f9b0f276896ddbc45bc7d02438df3435429efead4d0c9afd432a65331f82423', 'imane kouassi', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.1 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '2026-11-04 12:27:25', '2026-11-04 12:27:25', NULL),
(88, 26, 63, 'e373593b25262a24c9ea6d82ab9c67116039d292848051fff7c9dcb69bbbb880', 'KOUASSI Marc', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-04 22:41:31', '2026-11-04 22:44:42', NULL),
(89, 26, 64, 'a793e97bd331b57d68592e978499abe4cd1c09a3ab9105239b3c8419c65bae71', 'JOSH KONE', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-04 22:45:20', '2026-11-04 22:46:31', NULL),
(90, 26, 66, 'db164e7a1c1585170d58aad0d53a7e69047dc048e26a6129587b15a8fa6dd87c', 'fatou coulybaly', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-04 22:47:06', '2026-11-05 00:07:54', NULL),
(91, 26, 64, 'b8a3636db3a487205d0d95035872a1fcb6ed2bbe4ea7d45cfbae1e0d2539c9f7', 'JOSH KONE', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 00:08:27', '2026-11-05 00:08:27', NULL),
(92, 26, 64, '4828b019ecf782a97216ec4ac9d73f025400ece69389a727170c88d2020a8704', 'JOSH KONE', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 21:26:36', '2026-11-05 21:28:46', NULL),
(93, 26, 63, '6ea3a85eff6d5b4f75ced012f20498196638e3cb0e4adbf99e4f45fb8defa022', 'KOUASSI Marc', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 21:28:57', '2026-11-05 21:30:07', NULL),
(94, 26, 66, '49fafe215acee94db93f25e93c83a250035d5f27fba56e0004471966c6ba1ab8', 'fatou coulybaly', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 21:30:36', '2026-11-05 21:30:36', NULL),
(102, 11, 67, 'c3196d8142157f0df37779c4810ff5c6e7087e628543737b6a19d401842961dd', 'Direction Démo', 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-01 03:21:16', '2026-12-01 03:37:20', '2026-12-01 03:37:20'),
(103, 28, 73, 'dac68ad9f965ef230b377f0e717c86f224e0d799df1619b455ce68dfd7b1f152', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-02 23:04:27', '2026-12-02 23:04:27', NULL),
(104, 28, 73, '9b982ea301bf352e3ea2f81b7d0eed64acc6cb938e3a0aea1e15c4da07abdf88', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-02 23:08:30', '2026-12-03 01:09:02', NULL),
(105, 28, 73, '679578c7a67da3ef99564817ff221da92feb65e4db5c1b11d80ba122ea8acd95', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-02 23:09:38', '2026-12-03 08:20:02', NULL),
(106, 28, 73, '5cfdd5620bf6e0828de07458d4da52b84da13230093076565c6c19acb0164fb2', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-03 22:27:17', '2026-12-03 23:04:20', NULL),
(107, 28, 74, '7b94dd50f81ca724a2c4d8b7a01bbd52d7f19f3c5390b6e20fe06595f2a588b6', 'Brice KONE', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-03 23:04:56', '2026-12-03 23:17:26', NULL),
(108, 28, 73, 'd126fc34b02fbfd08fa9e78163f580c3d56bc9a07d1e61d2cebfb6958cf1e156', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-03 23:20:06', '2026-12-03 23:23:26', NULL),
(109, 28, 75, '9784a1d602ac2cb4c290958c750b3083f32585d48e56b4beee219b6c1257dd9a', 'FRANCK DJIBRI', 'admin_ville', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-03 23:24:28', '2026-12-03 23:29:03', NULL),
(110, 28, 77, '78f4638878dc0b19b55d9be279f510c1224c7fbf161df74026c2f3ee428c0a95', 'fati osama', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-03 23:29:50', '2026-12-03 23:41:11', NULL),
(111, 28, 77, '041f3a6a5776804ca77b37b58897cc65735b60116bbf95cb1741cec90122f9f5', 'fati osama', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-03 23:45:26', '2026-12-04 04:27:23', NULL),
(112, 28, 73, '3dec72d6637bc234fe8cf55f9bfa20e7c9be57d57f0084a406e4f531ac5ec039', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', '2026-12-07 18:01:43', '2026-12-07 20:17:03', NULL),
(113, 28, 73, 'd694afbfb0ee3cab57f89a9fb7ad4a30b990c89cb3f2f854497cfcf195d8b919', 'IVAN AKE', 'assistant', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', '2026-12-07 20:29:00', '2026-12-07 20:42:44', '2026-12-07 20:42:44'),
(114, 28, 77, '0ace7cb1f6926556ec0709c4b706dcc551a0dcd4eea23424cf245b4ffc5f9584', 'fati osama', 'chef_gare', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', '2026-12-07 20:43:12', '2026-12-07 21:34:12', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `company_users`
--

DROP TABLE IF EXISTS `company_users`;
CREATE TABLE IF NOT EXISTS `company_users` (
  `company_id` int NOT NULL,
  `user_id` int NOT NULL,
  `role` enum('owner','agent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'agent',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`company_id`,`user_id`),
  KEY `idx_company_users_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `company_users`
--

INSERT INTO `company_users` (`company_id`, `user_id`, `role`, `created_at`) VALUES
(1, 6, 'owner', '2026-10-15 01:01:15'),
(1, 7, 'agent', '2026-10-15 01:01:15'),
(1, 15, 'agent', '2026-08-29 01:22:02'),
(1, 27, 'agent', '2026-09-13 04:35:40'),
(2, 8, 'owner', '2026-10-15 01:01:15'),
(3, 9, 'owner', '2026-10-15 01:01:15'),
(4, 10, 'owner', '2026-10-15 01:01:15'),
(8, 11, 'owner', '2026-08-24 22:13:57'),
(9, 13, 'owner', '2026-08-27 20:00:41'),
(10, 14, 'owner', '2026-08-28 23:52:38'),
(11, 18, 'owner', '2026-08-29 22:34:51'),
(11, 67, 'agent', '2026-11-05 22:23:27'),
(11, 69, 'agent', '2026-11-05 22:23:27'),
(12, 20, 'owner', '2026-08-30 00:25:05'),
(13, 21, 'owner', '2026-09-04 13:20:13'),
(13, 23, 'agent', '2026-09-04 16:38:35'),
(13, 25, 'agent', '2026-09-07 12:00:15'),
(14, 22, 'owner', '2026-09-04 13:22:58'),
(15, 28, 'owner', '2026-09-13 15:52:16'),
(15, 29, 'agent', '2026-09-13 19:09:29'),
(16, 15, 'owner', '2026-09-26 18:51:26'),
(17, 33, 'owner', '2026-09-26 18:55:26'),
(18, 34, 'owner', '2026-09-26 18:56:04'),
(19, 11, 'owner', '2026-09-26 19:08:54'),
(20, 36, 'owner', '2026-09-27 22:24:43'),
(20, 37, 'agent', '2026-09-28 01:00:58'),
(21, 36, 'owner', '2026-10-02 11:51:03'),
(21, 43, 'owner', '2026-10-02 12:12:27'),
(21, 44, 'agent', '2026-10-04 13:09:07'),
(22, 42, 'owner', '2026-10-02 12:02:49'),
(23, 48, 'owner', '2026-10-05 20:56:49'),
(24, 49, 'owner', '2026-10-19 22:25:05'),
(24, 50, 'agent', '2026-10-19 22:33:20'),
(25, 54, 'owner', '2026-11-03 12:59:10'),
(25, 59, 'agent', '2026-11-03 16:58:49'),
(25, 60, 'agent', '2026-11-03 17:01:25'),
(26, 63, 'owner', '2026-11-04 22:38:23'),
(26, 64, 'agent', '2026-11-04 22:44:42'),
(28, 73, 'owner', '2026-12-02 23:03:50'),
(28, 74, 'agent', '2026-12-03 22:59:33'),
(28, 75, 'agent', '2026-12-03 23:22:13');

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` datetime DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`,`read_at`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `read_at`, `link`, `created_at`) VALUES
(2, 54, 'Nouveau trajet planifié', 'Abidjan → Bouaké · 2026-11-04 à 08:00', 'info', 0, NULL, NULL, '2026-11-03 17:08:42'),
(3, 62, 'Réservation confirmée', 'Votre billet pour Abidjan → Bouaké a bien été enregistré.', 'info', 0, NULL, NULL, '2026-11-03 17:51:39'),
(4, 54, 'Nouvelle réservation', 'Un billet a été réservé pour Abidjan → Bouaké, siège 1A.', 'info', 0, NULL, NULL, '2026-11-03 17:51:39'),
(5, 61, 'Nouvelle réservation à votre gare', 'Un billet a été réservé pour Abidjan → Bouaké, siège 1A.', 'info', 1, NULL, NULL, '2026-11-03 17:51:39'),
(6, 62, 'Réservation confirmée', 'Votre billet pour Abidjan → Bouaké a bien été enregistré.', 'info', 0, NULL, NULL, '2026-11-04 09:52:06'),
(7, 54, 'Nouvelle réservation', 'Un billet a été réservé pour Abidjan → Bouaké, siège 1B.', 'info', 0, NULL, NULL, '2026-11-04 09:52:06'),
(8, 61, 'Nouvelle réservation à votre gare', 'Un billet a été réservé pour Abidjan → Bouaké, siège 1B.', 'info', 0, NULL, NULL, '2026-11-04 09:52:06'),
(9, 63, 'Nouveau trajet planifié', 'Abidjan → Bouaké · 2026-11-05 à 08:00', 'info', 0, NULL, NULL, '2026-11-04 22:48:53'),
(13, 73, 'Nouveau trajet planifié', 'Bouaké → Abidjan · 2026-12-04 à 08:00', 'info', 0, NULL, NULL, '2026-12-03 23:51:16');

-- --------------------------------------------------------

--
-- Structure de la table `otp_verifications`
--

DROP TABLE IF EXISTS `otp_verifications`;
CREATE TABLE IF NOT EXISTS `otp_verifications` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED DEFAULT NULL,
  `phone_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otp_phone` (`phone_number`),
  KEY `idx_otp_code` (`code`),
  KEY `idx_otp_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `otp_verifications`
--

INSERT INTO `otp_verifications` (`id`, `user_id`, `phone_number`, `email`, `code`, `expires_at`, `is_verified`, `created_at`) VALUES
(1, 30, '+2250745137328', 'jean.kouassi.test.1790437303@test.ci', '473863', '2026-09-26 15:56:43', 0, '2026-09-26 16:41:43'),
(2, 31, '+2250780619169', 'jean.kouassi.test.1790437342@test.ci', '615440', '2026-09-26 15:57:22', 1, '2026-09-26 16:42:22'),
(3, 32, '+2250732848698', 'jean.kouassi.test.1790437382@test.ci', '944788', '2026-09-26 15:58:02', 1, '2026-09-26 16:43:02'),
(4, 33, '+2250712529819', 'flow_directeur_1790445326@test.ci', '123456', '2026-09-26 19:55:26', 1, '2026-09-26 18:55:26'),
(5, 34, '+2250750779162', 'flow_directeur_1790445363@test.ci', '123456', '2026-09-26 19:56:04', 1, '2026-09-26 18:56:04'),
(6, 11, '0708454622', 'demo2@transport.test', '123456', '2026-09-26 20:08:54', 0, '2026-09-26 19:08:54'),
(7, 36, '0710767039', 'davxd@gmail.com', '123456', '2026-09-27 23:24:43', 0, '2026-09-27 22:24:43'),
(8, 42, '+2250700000001', 'testowner_1790938969257@example.com', '123456', '2026-10-02 13:02:49', 0, '2026-10-02 12:02:49'),
(9, 43, '0749523774', 'konan@gmail.com', '123456', '2026-10-02 13:12:27', 1, '2026-10-02 12:12:27'),
(10, 48, '0710554433', 'bb@gmail.com', '123456', '2026-10-05 21:56:49', 0, '2026-10-05 20:56:49'),
(11, 49, '0700223455', 'flan12@gmail.com', '123456', '2026-10-19 23:25:05', 0, '2026-10-19 22:25:05'),
(12, 54, '0788334212', 'bado11@gmail.com', '123456', '2026-11-03 13:59:10', 0, '2026-11-03 12:59:10'),
(13, 62, '+2250555755829', 'francois@gmail.com', '395495', '2026-11-03 18:04:37', 1, '2026-11-03 17:49:37'),
(14, 63, '0788443325', 'marc@gmail.com', '123456', '2026-11-04 23:38:23', 0, '2026-11-04 22:38:23'),
(15, 73, '+2250710767039', 'zipa@gmail.com', '123456', '2026-12-03 00:03:50', 1, '2026-12-02 23:03:50');

-- --------------------------------------------------------

--
-- Structure de la table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'mobile_money',
  `status` enum('pending','success','failed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `transaction_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_payments_booking` (`booking_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `amount`, `payment_method`, `status`, `transaction_id`, `paid_at`, `created_at`) VALUES
(1, 1, 5000.00, 'orange_money', 'success', 'TXN-2026-001', '2026-10-15 01:01:15', '2026-10-15 00:01:15'),
(2, 2, 5000.00, 'wave', 'success', 'TXN-2026-002', '2026-10-15 01:01:15', '2026-10-15 00:01:15'),
(3, 3, 8500.00, 'mobile_money', 'success', 'SIM-E464969A0A780349', '2026-11-03 17:51:39', '2026-11-03 17:51:39'),
(4, 4, 8500.00, 'mobile_money', 'success', 'SIM-23A49E61D30EB72E', '2026-11-04 09:52:06', '2026-11-04 09:52:06');

-- --------------------------------------------------------

--
-- Structure de la table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `client_id` int NOT NULL,
  `company_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_id` (`booking_id`),
  KEY `idx_reviews_company` (`company_id`),
  KEY `fk_reviews_client` (`client_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `reviews`
--

INSERT INTO `reviews` (`id`, `booking_id`, `client_id`, `company_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 8, 1, 5, 'Excellent service, bus confortable et départ à l\'heure!', '2026-10-15 01:01:15', '2026-10-15 01:01:15'),
(2, 2, 9, 1, 4, 'Très bon voyage, personnel accueillant.', '2026-10-15 01:01:15', '2026-10-15 01:01:15');

-- --------------------------------------------------------

--
-- Structure de la table `review_tags`
--

DROP TABLE IF EXISTS `review_tags`;
CREATE TABLE IF NOT EXISTS `review_tags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `label` (`label`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `review_tags`
--

INSERT INTO `review_tags` (`id`, `label`) VALUES
(1, 'Car propre'),
(3, 'Conduite prudente'),
(6, 'D??part ?? l???heure'),
(2, 'Départ à l’heure'),
(5, 'Panne'),
(4, 'Retard');

-- --------------------------------------------------------

--
-- Structure de la table `review_tag_assignments`
--

DROP TABLE IF EXISTS `review_tag_assignments`;
CREATE TABLE IF NOT EXISTS `review_tag_assignments` (
  `review_id` int NOT NULL,
  `tag_id` int NOT NULL,
  PRIMARY KEY (`review_id`,`tag_id`),
  KEY `fk_review_tag_tag` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `stations`
--

DROP TABLE IF EXISTS `stations`;
CREATE TABLE IF NOT EXISTS `stations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `id_ville` int UNSIGNED DEFAULT NULL,
  `quartier` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_station_company_name` (`company_id`,`name`),
  KEY `idx_stations_city` (`city`),
  KEY `idx_stations_company_city` (`company_id`,`city`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `stations`
--

INSERT INTO `stations` (`id`, `company_id`, `city`, `name`, `address`, `latitude`, `longitude`, `is_active`, `created_at`, `updated_at`, `id_ville`, `quartier`) VALUES
(1, 1, 'Abidjan', 'Gare UTB Treichville', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 1, NULL),
(2, 2, 'Abidjan', 'Gare UTB Yamoussoukro', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 1, NULL),
(3, 3, 'Abidjan', 'Gare UTB Bouaké', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 1, NULL),
(4, 1, 'Bouaké', 'Gare STIF Adjame', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 2, NULL),
(5, 2, 'Bouaké', 'Gare STIF Yamoussoukro', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 2, NULL),
(6, 3, 'Bouaké', 'Gare STIF Korhogo', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 2, NULL),
(7, 1, 'Yamoussoukro', 'Gare Gbaka Plateau', NULL, NULL, NULL, 1, '2026-08-22 15:54:03', NULL, 4, NULL),
(8, 3, 'San-Pédro', 'Gare Gbaka San-Pédro', 'Avenue du Port', 4.7475000, -6.5876000, 1, '2026-10-15 01:00:30', '2026-10-15 01:00:30', 5, 'Centre'),
(9, 4, 'Abidjan', 'Gare Ivoir Bus Yopougon', 'Boulevard de l\'Industrie', 5.3475000, -4.0476000, 1, '2026-10-15 01:00:30', '2026-10-15 01:00:30', 1, 'Yopougon'),
(10, 4, 'Daloa', 'Gare Ivoir Bus Daloa', 'Route de Bouaflé', 6.8675000, -6.4476000, 1, '2026-10-15 01:00:30', '2026-10-15 01:00:30', 6, 'Centre'),
(11, 11, 'Abidjan', 'Gare Adjamé', '', NULL, NULL, 1, '2026-08-29 22:38:22', NULL, 1, NULL),
(12, 11, 'Bouaké', 'Gare Bouaké', 'Bouaké centre', NULL, NULL, 1, '2026-08-29 22:42:21', NULL, 2, NULL),
(13, 1, 'Abidjan', 'Gare Centrale Abidjan', '10 Boulevard de la Paix, Abidjan', 5.3453190, -4.0264320, 1, '2026-08-29 23:01:41', NULL, 1, NULL),
(14, 1, 'Bouaké', 'Gare Routière Bouaké', 'Avenue de la Gare, Bouaké', 7.6949350, -5.5304800, 1, '2026-08-29 23:01:41', NULL, 2, NULL),
(15, 10, 'yamoussoukro', 'UTB', 'YOPOUGON', NULL, NULL, 1, '2026-08-29 23:22:11', NULL, 4, NULL),
(19, 8, 'abidjan', 'SBTA', 'Yopougon', NULL, NULL, 1, '2026-08-29 23:51:31', NULL, 1, NULL),
(21, 8, 'yamoussoukro', 'SBTA yakro', 'corridor', NULL, NULL, 1, '2026-08-29 23:52:43', NULL, 4, NULL),
(22, 12, 'yamoussoukro', 'AVS ABD', 'CORRIDOR SUD', NULL, NULL, 1, '2026-08-30 00:26:59', NULL, 4, NULL),
(23, 12, 'yamoussouko', 'AVS YAKRO', 'rotary', NULL, NULL, 1, '2026-08-30 00:27:57', NULL, 3, NULL),
(24, 12, 'Abidjan', 'AVS o', 'yopougon', NULL, NULL, 1, '2026-08-30 00:29:04', NULL, 1, NULL),
(25, 12, 'yamoussoukro', 'ART', 'CORRIDOR SUD', NULL, NULL, 1, '2026-08-30 09:33:27', NULL, 4, NULL),
(26, 12, 'BOUAKE', 'ART p', 'CENTRE VILLR', NULL, NULL, 1, '2026-08-30 09:34:15', NULL, 2, NULL),
(27, 16, 'Abidjan', 'Gare Adjamé Nord', 'Boulevard Nangui Abrogoua', NULL, NULL, 1, '2026-09-26 18:51:26', NULL, 1, NULL),
(28, 16, 'Bouaké', 'Gare Centrale Bouaké', 'Commerce', NULL, NULL, 1, '2026-09-26 18:51:26', NULL, 2, NULL),
(29, 17, 'Abidjan', 'Gare Adjamé Mirador', 'Adjamé Boulevard Nangui', NULL, NULL, 1, '2026-09-26 18:55:26', NULL, 1, NULL),
(30, 17, 'Yamoussoukro', 'Gare Yamoussoukro Centre', 'Centre-ville', NULL, NULL, 1, '2026-09-26 18:55:26', NULL, 4, NULL),
(31, 18, 'Abidjan', 'Gare Adjamé Mirador', 'Adjamé Boulevard Nangui', NULL, NULL, 1, '2026-09-26 18:56:04', NULL, 1, NULL),
(32, 18, 'Yamoussoukro', 'Gare Yamoussoukro Centre', 'Centre-ville', NULL, NULL, 1, '2026-09-26 18:56:04', NULL, 4, NULL),
(33, 19, 'Korhogo', 'PO', 'CENTRALE', NULL, NULL, 1, '2026-09-26 19:10:22', NULL, 37, NULL),
(34, 19, 'abidjan', 'test1', 'corridor', NULL, NULL, 1, '2026-09-27 09:26:50', NULL, 1, NULL),
(35, 20, 'Abidjan', 'GARE DP ANGRE', 'ANGRE', NULL, NULL, 1, '2026-09-27 22:29:23', NULL, 1, NULL),
(36, 20, 'Abidjan', 'GARE DP YOP', 'YOPOUGON', NULL, NULL, 1, '2026-09-27 22:29:23', NULL, 1, NULL),
(37, 20, 'Abidjan', 'GARE DP ADJ', 'Adjamé', NULL, NULL, 1, '2026-09-27 22:29:23', NULL, 1, NULL),
(38, 20, 'Abidjan', 'GARE DP BGV', 'BINGERVILLE', NULL, NULL, 1, '2026-09-27 22:29:23', NULL, 1, NULL),
(39, 20, 'Bouaké', 'GARE DP CENTRE', 'CENTRE VILLE', NULL, NULL, 1, '2026-09-27 22:29:23', NULL, 2, NULL),
(40, 20, 'Yamoussoukro', 'GARE DP CORR', 'CORRIDOR SUD', NULL, NULL, 1, '2026-09-27 22:29:23', NULL, 4, NULL),
(41, 20, 'Abidjan', 'GARE DP', 'Chateau', NULL, NULL, 1, '2026-09-29 09:46:15', NULL, NULL, 'Chateau'),
(42, 21, 'Abidjan', 'DATO yopougon', 'yopougon siporex', NULL, NULL, 1, '2026-10-02 11:51:03', NULL, 46, NULL),
(43, 21, 'Bouaké', 'DATO centre ville', 'centre ville sud', NULL, NULL, 1, '2026-10-02 11:51:03', NULL, 47, NULL),
(44, 21, 'Yamoussoukro', 'DATO 220', '220 logement', NULL, NULL, 1, '2026-10-02 12:14:36', NULL, 50, NULL),
(46, 24, 'Abidjan', 'Adjamé', 'rond point', NULL, NULL, 1, '2026-10-19 22:30:08', NULL, 52, NULL),
(47, 24, 'Abidjan', 'Abobo', 'la paix', NULL, NULL, 1, '2026-10-19 22:30:08', NULL, 52, NULL),
(48, 24, 'Bouaké', '220 logement', 'RP rotary', NULL, NULL, 1, '2026-10-19 22:30:08', NULL, 53, NULL),
(49, 24, 'Bouaké', 'soukal', 'IMM kolo', NULL, NULL, 1, '2026-10-19 22:30:08', NULL, 53, NULL),
(50, 25, 'Abidjan', 'Gare centrale', 'boulevard de la paix, Adjamé', NULL, NULL, 1, '2026-11-03 13:07:23', NULL, 55, NULL),
(51, 25, 'Bouaké', 'Gare Bado bouaké', 'route de yamoussoukro,Air France 2, Bouaké', NULL, NULL, 1, '2026-11-03 13:07:23', NULL, 56, NULL),
(52, 26, 'Abidjan', 'AJ AB', 'cosmos', NULL, NULL, 1, '2026-11-04 22:41:31', NULL, 60, NULL),
(53, 26, 'Bouaké', 'AJ BK', 'centre ville', NULL, NULL, 1, '2026-11-04 22:41:31', NULL, 61, NULL),
(56, 11, 'Abidjan', 'TransportCI Demo · Gare Abidjan', NULL, NULL, NULL, 1, '2026-11-05 22:23:27', NULL, 1, NULL),
(57, 11, 'Bouaké', 'TransportCI Demo · Gare Bouaké', NULL, NULL, NULL, 1, '2026-11-05 22:23:27', NULL, 3, NULL),
(60, 28, 'Abidjan', 'ZIPA 1', 'ADJAME', NULL, NULL, 1, '2026-12-02 23:08:30', NULL, 65, NULL),
(61, 28, 'Abidjan', 'ZIPA 2', 'ANGRE', NULL, NULL, 1, '2026-12-02 23:08:30', NULL, 65, NULL),
(62, 28, 'Bouaké', 'ZIPA 3', 'CENTRE', NULL, NULL, 1, '2026-12-02 23:08:30', NULL, 66, NULL),
(63, 28, 'Bouaké', 'ZIPA 4', 'RTARY', NULL, NULL, 1, '2026-12-02 23:08:30', NULL, 66, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `station_cash_movements`
--

DROP TABLE IF EXISTS `station_cash_movements`;
CREATE TABLE IF NOT EXISTS `station_cash_movements` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `station_id` int NOT NULL,
  `user_id` int NOT NULL,
  `direction` enum('in','out') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_station_cash_station_date` (`station_id`,`created_at`),
  KEY `fk_station_cash_user` (`user_id`)
) ;

-- --------------------------------------------------------

--
-- Structure de la table `station_trip_schedules`
--

DROP TABLE IF EXISTS `station_trip_schedules`;
CREATE TABLE IF NOT EXISTS `station_trip_schedules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `departure_station_id` int NOT NULL,
  `arrival_station_id` int NOT NULL,
  `bus_id` int DEFAULT NULL,
  `departure_time` time NOT NULL,
  `arrival_time` time NOT NULL,
  `arrival_day_offset` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `price` decimal(10,2) NOT NULL,
  `available_seats` smallint UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_station_trip_schedules_route` (`departure_station_id`,`arrival_station_id`,`is_active`),
  KEY `fk_station_trip_schedules_company` (`company_id`),
  KEY `fk_station_trip_schedules_arrival` (`arrival_station_id`),
  KEY `fk_station_trip_schedules_bus` (`bus_id`)
) ;

-- --------------------------------------------------------

--
-- Structure de la table `station_trip_schedule_departures`
--

DROP TABLE IF EXISTS `station_trip_schedule_departures`;
CREATE TABLE IF NOT EXISTS `station_trip_schedule_departures` (
  `id` int NOT NULL AUTO_INCREMENT,
  `schedule_id` int NOT NULL,
  `trip_id` int NOT NULL,
  `departure_date` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_station_schedule_departure_date` (`schedule_id`,`departure_date`),
  UNIQUE KEY `uq_station_schedule_trip` (`trip_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
CREATE TABLE IF NOT EXISTS `tickets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int DEFAULT NULL,
  `qr_payload` varchar(255) DEFAULT NULL,
  `passenger_name` varchar(100) NOT NULL,
  `seat_number` varchar(10) NOT NULL,
  `trip_id` int NOT NULL,
  `status` enum('en_attente','payé','utilisé','annulé','valide','utilise','annule') DEFAULT 'valide',
  `price` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `scanned_at` timestamp NULL DEFAULT NULL,
  `validated_at` datetime DEFAULT NULL,
  `validated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_booking` (`booking_id`),
  KEY `fk_tickets_validator` (`validated_by`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `tickets`
--

INSERT INTO `tickets` (`id`, `booking_id`, `qr_payload`, `passenger_name`, `seat_number`, `trip_id`, `status`, `price`, `created_at`, `scanned_at`, `validated_at`, `validated_by`) VALUES
(1, 1, 'QR-RES-2026-001-1A-UTB', '', '', 0, '', 0, '2026-10-15 00:01:15', NULL, NULL, NULL),
(2, 2, 'QR-RES-2026-002-2B-UTB', '', '', 0, '', 0, '2026-10-15 00:01:15', NULL, NULL, NULL),
(3, 3, 'TCI-B4819197F60DB081E0D270CB9B3DDA1A', 'francois kone', '1A', 14, 'valide', 8500, '2026-11-03 17:51:39', NULL, NULL, NULL),
(4, 4, 'TCI-B16C9F26AC91E1FC8B67863AB2DC0CD7', 'francois kone', '1B', 14, 'valide', 8500, '2026-11-04 09:52:06', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `trips`
--

DROP TABLE IF EXISTS `trips`;
CREATE TABLE IF NOT EXISTS `trips` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_id` int NOT NULL,
  `bus_id` int DEFAULT NULL,
  `departure_city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `arrival_city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `departure_station_id` int NOT NULL,
  `arrival_station_id` int NOT NULL,
  `departure_date` date NOT NULL,
  `arrival_date` date NOT NULL,
  `departure_time` time NOT NULL,
  `arrival_time` time NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total_seats` int NOT NULL,
  `available_seats` int NOT NULL,
  `created_by` int DEFAULT NULL,
  `status` enum('brouillon','publie','termine','annule') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'publie',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_trips_stations_date` (`departure_station_id`,`arrival_station_id`,`departure_date`),
  KEY `fk_trips_arrival_station` (`arrival_station_id`),
  KEY `fk_trips_bus` (`bus_id`),
  KEY `idx_departure_date` (`departure_date`,`status`),
  KEY `idx_trips_company_status` (`company_id`,`status`),
  KEY `idx_trips_departure_arrival` (`departure_station_id`,`arrival_station_id`),
  KEY `idx_trips_created_by` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `trips`
--

INSERT INTO `trips` (`id`, `company_id`, `bus_id`, `departure_city`, `arrival_city`, `departure_station_id`, `arrival_station_id`, `departure_date`, `arrival_date`, `departure_time`, `arrival_time`, `price`, `total_seats`, `available_seats`, `created_by`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Abidjan', 'Bouaké', 1, 4, '2026-08-16', '2026-08-16', '08:00:00', '11:30:00', 5000.00, 20, 12, NULL, 'publie', '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(2, 2, NULL, 'Abidjan', 'Bouaké', 2, 5, '2026-08-16', '2026-08-16', '14:00:00', '13:30:00', 4500.00, 20, 7, NULL, 'publie', '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(3, 3, NULL, 'Abidjan', 'Bouaké', 3, 6, '2026-08-16', '2026-08-16', '07:00:00', '17:30:00', 6000.00, 20, 3, NULL, 'publie', '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(4, 1, NULL, 'Abidjan', 'Yamoussoukro', 1, 7, '2026-08-16', '2026-08-16', '06:00:00', '11:00:00', 3500.00, 20, 15, NULL, 'publie', '2026-08-16 00:55:09', '2026-08-16 01:55:09'),
(5, 11, 1, '', '', 11, 12, '2026-08-30', '2026-08-30', '09:00:00', '11:30:00', 4500.00, 0, 20, NULL, 'publie', '2026-08-29 21:42:21', NULL),
(6, 1, 1, '', '', 1, 2, '2026-08-30', '2026-08-30', '07:30:00', '11:30:00', 15000.00, 0, 45, NULL, 'publie', '2026-08-29 22:01:41', NULL),
(7, 1, 1, '', '', 1, 2, '2026-08-31', '2026-08-31', '13:00:00', '17:30:00', 15000.00, 0, 45, NULL, 'publie', '2026-08-29 22:01:41', NULL),
(8, 8, NULL, '', '', 19, 21, '2026-08-30', '2026-08-30', '05:00:00', '03:00:00', 5000.00, 0, 50, NULL, 'publie', '2026-08-29 22:54:34', NULL),
(9, 12, NULL, '', '', 24, 23, '2026-08-30', '2026-08-30', '08:00:00', '06:00:00', 7000.00, 0, 60, NULL, 'publie', '2026-08-29 23:30:13', NULL),
(10, 12, NULL, '', '', 26, 25, '2026-08-30', '2026-08-30', '07:00:00', '14:00:00', 8000.00, 0, 50, NULL, 'publie', '2026-08-30 08:37:02', NULL),
(14, 25, 9, '', '', 50, 51, '2026-11-04', '2026-11-04', '08:00:00', '10:00:00', 8500.00, 0, 38, NULL, 'publie', '2026-11-03 17:08:42', NULL),
(15, 26, 12, '', '', 52, 53, '2026-11-05', '2026-11-05', '08:00:00', '10:00:00', 7991.00, 0, 40, NULL, 'publie', '2026-11-04 22:48:53', NULL),
(16, 11, 14, '', '', 56, 57, '2026-11-06', '2026-11-06', '08:00:00', '12:00:00', 8500.00, 0, 40, NULL, 'publie', '2026-11-05 22:23:27', NULL),
(18, 28, 18, '', '', 63, 60, '2026-12-04', '2026-12-04', '08:00:00', '10:00:00', 7996.00, 0, 40, NULL, 'publie', '2026-12-03 23:51:16', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `google_subject` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('assistant','admin_ville','chef_gare','guichetier','client','agent','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'client',
  `phone_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `id_ville` int UNSIGNED DEFAULT NULL,
  `id_gare` int UNSIGNED DEFAULT NULL,
  `reset_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_token_expires_at` datetime DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uq_users_google_subject` (`google_subject`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `email`, `google_subject`, `password_hash`, `first_name`, `last_name`, `role`, `phone_number`, `profile_photo_url`, `is_active`, `created_at`, `updated_at`, `id_ville`, `id_gare`, `reset_token`, `reset_token_expires_at`, `created_by`) VALUES
(1, 'admin@transportci.ci', NULL, '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Système', 'assistant', '+2250707000001', NULL, 1, '2026-10-15 00:01:15', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(2, 'admin.abidjan@transportci.ci', NULL, '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kouassi', 'Jean', 'admin_ville', '+2250707000002', NULL, 1, '2026-10-15 00:01:15', '2026-10-15 00:01:15', 1, NULL, NULL, NULL, NULL),
(3, 'admin.bouake@transportci.ci', NULL, '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yao', 'Amani', 'admin_ville', '+2250707000003', NULL, 1, '2026-10-15 00:01:15', '2026-10-15 00:01:15', 3, NULL, NULL, NULL, NULL),
(4, 'chef.treichville@transportci.ci', NULL, '$2y$10$I37ckcmWaL1CyWx4dr9l/.5fmpoNp/VXem4gpzgjVjUJ3ZvInVuWe', 'yoan', 'yokoli', 'client', NULL, NULL, 1, '2026-08-20 23:35:40', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(5, 'guichetier.treichville@transportci.ci', NULL, '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kouamé', 'Marie', 'guichetier', '+2250707000005', NULL, 1, '2026-10-15 00:01:15', '2026-10-15 00:01:15', 1, 1, NULL, NULL, NULL),
(6, 'owner@utb.ci', NULL, '$2y$10$.s.I0nwuDnXbG2HZ2EY4nudN2K19GcIUqmztH6b.CCpriGHf35blK', 'christian', 'KOUAME', 'client', NULL, NULL, 1, '2026-08-20 23:45:03', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(7, 'agent@utb.ci', NULL, '$2y$10$2VPHq1pLTcJb4W3uCqkiCuhkc1Aveedk289OFa.esidYp8wMtuHdq', 'YOKOLI', 'David', 'agent', NULL, NULL, 1, '2026-08-21 12:48:33', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(8, 'client1@gmail.com', NULL, '$2y$10$TJg/QGeU4WyXtH85lZhyBOZw8A.ZnXaUsp1zoAY2dsTsEBwdnPY8K', 'YOKOLI', 'David', 'agent', NULL, NULL, 1, '2026-08-21 12:54:10', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(9, 'client2@gmail.com', NULL, '$2y$10$IOsCfy3uejOTUq5uyvcS7eleSovLi.4cr71cC/rntbBkm2jh/MdpK', 'YOKOLI', 'David', 'agent', NULL, NULL, 1, '2026-08-21 13:10:58', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(10, 'client3@gmail.com', NULL, '$2y$10$veXyLXQRQ1v4wfsnZDLgmu58dBGVUNeiBtIJvwRuFVOlq4nOHVlie', 'YOKOLI', 'David', 'agent', NULL, NULL, 1, '2026-08-21 14:06:25', '2026-10-15 00:01:15', NULL, NULL, NULL, NULL, NULL),
(11, 'demo2@transport.test', NULL, '$2y$10$tlItyFSZ6aYY6S6T4VMj8O84/E9yk5OyPE8USiHwCHQ5jSneyWKvC', 'david', 'david', 'assistant', '0708454622', NULL, 1, '2026-08-24 21:13:57', '2026-09-26 18:08:54', NULL, NULL, NULL, NULL, NULL),
(12, 'tonemail@gmail.com', NULL, '', 'Prénom', 'Nom', 'agent', NULL, NULL, 1, '2026-08-27 18:55:33', '2026-08-27 18:55:33', NULL, NULL, NULL, NULL, NULL),
(13, 'yoanyokoli11@gmail.com', NULL, '$2y$10$O37hMSf.Q8WVjwzV/cEm/u3GLYQcypkZfoSuRq0ZqqHtCKkwEbJuS', 'YOKOLI', 'David', 'agent', NULL, NULL, 1, '2026-08-27 19:00:41', '2026-08-27 19:00:41', NULL, NULL, NULL, NULL, NULL),
(14, 'demoof@transport.test', NULL, '$2y$10$B452MPvFgLrN5CHOmLyCfOgJKoMKZmxxM9oyoyWT9CnqnkDaCDCSq', 'YOKOLI', 'David', 'agent', NULL, NULL, 1, '2026-08-28 22:52:38', '2026-08-28 22:52:38', NULL, NULL, NULL, NULL, NULL),
(15, 'test@company.test', NULL, '$2y$10$a4XM1o9KdAPsWFg3wn9FweMmrfQ3w5sXZzqQoLdHMiV/idLShVxIC', 'Test', 'User', 'agent', NULL, NULL, 1, '2026-08-29 00:22:02', '2026-09-13 01:29:49', NULL, NULL, NULL, NULL, NULL),
(16, 'testclient@example.com', NULL, '$2y$10$TD.Z.3t2DnDfyOT4c9WFXenb0acij4W2Lzmnja8BJ6dm6yhys5/.O', 'Test', 'Client', 'client', NULL, NULL, 1, '2026-08-29 20:42:32', '2026-08-29 20:42:32', NULL, NULL, NULL, NULL, NULL),
(17, 'vtest@gmail.com', NULL, '$2y$10$QogJTH8TVx45RTlt/qCTb.9wJC5RawQKZBj.Hxw2RksWfWpiLG69K', 'Vraitest', 'Vrai', 'client', NULL, NULL, 1, '2026-08-29 20:46:43', '2026-08-29 20:46:43', NULL, NULL, NULL, NULL, NULL),
(18, 'demo.company@transportci.test', NULL, '$2y$10$X85ekmkRsCCT1wSVcF45yuBmnFypIFQVQzW7RtJ89y83pB3vhXosu', 'Alice', 'Kouassi', 'agent', NULL, NULL, 1, '2026-08-29 21:34:51', '2026-08-29 21:34:51', NULL, NULL, NULL, NULL, NULL),
(19, 'test@example.com', NULL, '$2y$10$mXUUtu/Isa3AdMJ2Ug.X8uTpgCwsU7gQYPHfhbJday4w0PI52Uz.u', 'Test', 'User', 'client', NULL, NULL, 1, '2026-08-29 21:58:33', '2026-08-29 21:58:33', NULL, NULL, NULL, NULL, NULL),
(20, 'show@compagnie.ci', NULL, '$2y$10$7.d.jHhWRbT6.oepV0oxrOhUdxbJhf4GZm74kIj0DhhcTqSkUT.me', 'ivoirian', 'vlog', 'agent', NULL, NULL, 1, '2026-08-29 23:25:05', '2026-08-29 23:25:05', NULL, NULL, NULL, NULL, NULL),
(21, 'ivoiretest@gmail.com', NULL, '$2y$10$.XTRp4tWHb2ZAWxZ5wv5CunCbihauLbpXi5bgjjbVZAjdIQlTgxBy', 'yoan', 'yokoli', 'agent', NULL, NULL, 1, '2026-09-04 12:20:13', '2026-09-04 12:20:13', NULL, NULL, NULL, NULL, NULL),
(22, 'demo.company.2026@test.com', NULL, '$2y$10$yEy1yUAH2srujlewbsR//e7Gfs9T6illtPHvRabOCxdyedWi.0Y8C', 'Test', 'Compagnie', 'agent', NULL, NULL, 1, '2026-09-04 12:22:58', '2026-09-04 12:22:58', NULL, NULL, NULL, NULL, NULL),
(23, 'admin.ville@compagnie.ci', NULL, '', 'KOFFI', 'YAO', 'admin_ville', NULL, NULL, 1, '2026-09-04 15:38:35', '2026-09-04 15:38:35', 25, NULL, '6815ba78e62c163fdd4d94f70378d0af0e001f9ab679270da2c2404e678eb08f', '2026-09-05 15:38:35', 21),
(25, 'admin.ville2@compagnie.ci', NULL, '', 'DAVXD', 'PROD', 'admin_ville', NULL, NULL, 1, '2026-09-07 11:00:15', '2026-09-07 11:00:15', 25, NULL, '3262d6717f8600f3af48628d306b85561073fa0b22ce6767d2e064601bfc755d', '2026-09-08 11:00:15', 21),
(26, 'croyao@gmail.com', NULL, '$2y$10$d/8hbHHpL3/0UbRIHl0YuuR4NqyUwi1V/dEDEpuOl/xem5ZDvrPY2', 'Serena', 'Yao', 'client', NULL, NULL, 1, '2026-09-07 13:05:42', '2026-09-07 13:05:42', NULL, NULL, NULL, NULL, NULL),
(27, 'admin.abidjan@transportci.local', NULL, '$2y$10$l91Mb9Gp6qGrUYnjqg0PG.Mg8MDpqsfQoOxVoRRnZtmYm.6TsdoPu', 'Admin', 'Ville', 'admin_ville', NULL, NULL, 1, '2026-09-13 03:11:14', '2026-09-13 03:35:40', 1, NULL, NULL, NULL, NULL),
(28, 'yokolif@compagnie.ci', NULL, '$2y$10$9psXU8oViRUa8Pufir/dvuh6UbaaCZ2.okkVJPGQ4NQ98VJuOnWPe', 'FRANCOIS', 'YOKOLI', 'assistant', NULL, NULL, 1, '2026-09-13 03:48:51', '2026-09-13 03:48:51', NULL, NULL, NULL, NULL, NULL),
(29, 'koffi.ville@compagnie.ci', NULL, '', 'KOFFI', 'ZIDANE', 'admin_ville', NULL, NULL, 1, '2026-09-13 18:09:29', '2026-09-13 18:09:29', 27, NULL, 'de8206dd1724a660a77d7c2ae53fca241b2c7952d84dfbac15b0d84a53b42d1d', '2026-09-14 18:09:29', 28),
(30, 'jean.kouassi.test.1790437303@test.ci', NULL, '$2y$10$uQVz8LxRVJOQX9nexEvqVOZg9qXlybozVrgbBYdcXhmw.YGGHJAzy', 'Jean', 'Kouassi', 'client', '+2250745137328', NULL, 1, '2026-09-26 15:41:43', '2026-09-26 15:41:43', NULL, NULL, NULL, NULL, NULL),
(31, 'jean.kouassi.test.1790437342@test.ci', NULL, '$2y$10$GXyFDprklREUkTCDHfGnae4JkkQ6xJDITGQIm.35WwA1IoOT8rrw6', 'Jean', 'Kouassi', 'client', '+2250780619169', NULL, 1, '2026-09-26 15:42:22', '2026-09-26 15:42:22', NULL, NULL, NULL, NULL, NULL),
(32, 'jean.kouassi.test.1790437382@test.ci', NULL, '$2y$10$fJ2uNeUiiPahLqW74L/nlu5EGFqudM1SCbvD4OrjHL2gngj6eC56i', 'Jean', 'Kouassi', 'client', '+2250732848698', NULL, 1, '2026-09-26 15:43:02', '2026-09-26 15:43:02', NULL, NULL, NULL, NULL, NULL),
(33, 'flow_directeur_1790445326@test.ci', NULL, '$2y$10$IQQCJ5mZMjY5WM2WOMDtFuE/nHMVhjNkKg9jpkzSAtkgDCz1CiAim', 'Jean', 'Koffi', 'assistant', '+2250712529819', NULL, 1, '2026-09-26 17:55:26', '2026-09-26 17:55:26', NULL, NULL, NULL, NULL, NULL),
(34, 'flow_directeur_1790445363@test.ci', NULL, '$2y$10$v37IXoSDDN1uexu1pPGUpOPAEXi0PY9mgyV0IMtgp4VOT2jeZ5P7a', 'Jean', 'Koffi', 'assistant', '+2250750779162', NULL, 1, '2026-09-26 17:56:04', '2026-09-26 17:56:04', NULL, NULL, NULL, NULL, NULL),
(35, 'local-test-chef-gare-33@transportci.test', NULL, '$2y$10$kVnran6KPYSHVaWgLxMFq.5GozrA7bj4dxn7X/qhB9e6Fp2t/YJHe', 'Test local', 'Chef de gare', 'chef_gare', NULL, NULL, 1, '2026-09-27 08:03:22', '2026-09-27 08:03:22', NULL, 33, NULL, NULL, NULL),
(36, 'davxd@gmail.com', NULL, '$2y$10$KtIWpxgIOAVZ0PDVb6pOkeBfAgZ4KIVRty/NtZzdsdYs1SiBhdgqO', 'YOKOLI', 'FRANCOIS', 'assistant', '0710767039', NULL, 1, '2026-09-27 21:24:43', '2026-09-27 21:24:43', NULL, NULL, NULL, NULL, NULL),
(37, 'yao@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$eDg5eHRCL2dIUlIxQThkTQ$C6BL510W0oOYAjynPnPytV2mGdju+WnbRuGzVtop7yI', 'dav', 'yao', 'admin_ville', NULL, NULL, 1, '2026-09-28 00:00:58', '2026-09-28 00:33:30', 39, NULL, NULL, NULL, 36),
(38, 'fatou@gmail.com', NULL, '', 'fatou', 'koné', 'chef_gare', NULL, NULL, 0, '2026-09-29 09:49:35', '2026-09-29 09:49:35', NULL, 35, '293393b467f5b4be6bea977fe2d4876a5ce90e91dc126e9096395d6a2ce6de71', '2026-09-30 09:49:35', 37),
(39, 'ange@gmail.com', NULL, '', 'ange', 'kouassi', 'chef_gare', NULL, NULL, 0, '2026-09-29 10:03:24', '2026-09-29 10:03:24', NULL, 36, '6bfb5882bd31104dc9bf3967c4d18eed9d527a20b34326ebe0668448065d2ade', '2026-09-30 10:03:24', 37),
(40, 'nana@gmail.com', NULL, '', 'nana', 'koné', 'chef_gare', NULL, NULL, 0, '2026-09-29 11:08:27', '2026-09-29 11:08:27', NULL, 38, 'df1758d5948839b9eeeb260805950a642951200e613d095eca144db9331374a3', '2026-09-30 11:08:27', 37),
(41, 'akisssi@gmail.com', NULL, '', 'akissi', 'elemen', 'chef_gare', NULL, NULL, 0, '2026-09-29 11:11:05', '2026-09-29 11:11:05', NULL, 38, '43293edc734059a575529ba5b69a6382c7f1fb09133b870e2ae7e675abc43e33', '2026-09-30 11:11:05', 37),
(42, 'testowner_1790938969257@example.com', NULL, '$2y$10$d0wFXxRzAz3Z3wzl/k5Xbe8wBvLjN0VvzAbf7dnObsi42FF/uKX3G', 'Compte', 'Test', 'assistant', '+2250700000001', NULL, 1, '2026-10-02 11:02:49', '2026-10-02 11:02:49', NULL, NULL, NULL, NULL, NULL),
(43, 'konan@gmail.com', NULL, '$2y$10$g9oue0TdDDcUYGZpmMs0w.23k6oxO0OjfFivxIpJgkuq0ody1gM8G', 'KONAN', 'YOAN', 'assistant', '0749523774', NULL, 1, '2026-10-02 11:12:27', '2026-10-02 11:12:27', NULL, NULL, NULL, NULL, NULL),
(44, 'amina@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$ZkpaZ0d5U2hzWWlaeTdPdA$f+mVgA6N9THMLsExGz4No5ufp8BZxmrB7+vtJzr++AI', 'Aminata', 'Koné', 'admin_ville', NULL, NULL, 1, '2026-10-04 12:09:07', '2026-10-04 12:10:05', 46, NULL, NULL, NULL, 43),
(47, 'soule@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$SDdlWUFHSW0wREtVa2ROYQ$/YBEFmIXNlSU6rMa6YchtP8892o1jrYZmuJ+u2kF96I', 'soulé', 'poto', 'chef_gare', NULL, NULL, 1, '2026-10-05 10:30:42', '2026-10-05 10:31:13', NULL, 42, NULL, NULL, 44),
(48, 'bb@gmail.com', NULL, '$2y$10$0oS2d45fJz3/Ms796fngoODeDJo.fwbP3lyhjejgcNPVSJByRNM5C', 'yuio', 'yuio', 'assistant', '0710554433', NULL, 1, '2026-10-05 19:56:49', '2026-10-05 19:56:49', NULL, NULL, NULL, NULL, NULL),
(49, 'flan12@gmail.com', NULL, '$2y$10$bJ9n5TYwRLiQX1cvo9rDYescFCm1Ko1k9h/5XqH4wG1S.OxSUOPDm', 'FLAN', 'FLAN', 'assistant', '0700223455', NULL, 1, '2026-10-19 21:25:05', '2026-10-19 21:25:05', NULL, NULL, NULL, NULL, NULL),
(50, 'kone2@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$WmIwM2hNcGM4cWx5STRQbQ$iT4tJn5TlDEjL3C5zk+C7gxfJOvteL4BYAW51qgxWzQ', 'soulé', 'koné', 'admin_ville', NULL, NULL, 1, '2026-10-19 21:33:20', '2026-10-19 22:09:57', 53, NULL, NULL, NULL, 49),
(53, 'yaho@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$OGZzeU11bG1BLnREWVBURg$Gft6TTW/CvZXOei5buplv3TL97wIKWgyYBn9AvDuuw4', 'fatou', 'yao', 'chef_gare', NULL, NULL, 1, '2026-10-19 22:13:08', '2026-10-19 22:34:50', NULL, 48, NULL, NULL, 50),
(54, 'bado11@gmail.com', NULL, '$2y$10$Mx/Vwv7tfrJ8bD29URtwd.KbS.yDCQg1rqOUQQjssfq.X5QCooZ0a', 'MARC', 'KOUADIO', 'assistant', '0788334212', NULL, 1, '2026-11-03 12:59:10', '2026-11-03 12:59:10', NULL, NULL, NULL, NULL, NULL),
(59, 'amin@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$SktJSTViZVN1czUzYTFYMQ$A9D3GHXRXivpO6TCe9xAkAAuTyEnCNrCmBJUO8WdxKg', 'sara', 'koné', 'admin_ville', NULL, NULL, 1, '2026-11-03 16:58:49', '2026-11-03 16:59:16', 56, NULL, NULL, NULL, 54),
(60, 'imane@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$aEtVRFJ5TzBiNXJub1ZMVQ$C7Uym1jiAXZyc2FRoQ3dlgQksbIAwIrX7JPZA80JyP0', 'imane', 'kouassi', 'admin_ville', NULL, NULL, 1, '2026-11-03 17:01:25', '2026-11-03 17:01:44', 55, NULL, NULL, NULL, 54),
(61, 'couli@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$RFZPYU9iZzhKaW9zaGVEcg$rv2jU9otC/gKmLnLf1OdGvCu7Sc3sToVM9egRJfZMdo', 'fatou', 'coulibaly', 'chef_gare', NULL, NULL, 1, '2026-11-03 17:06:57', '2026-11-03 17:07:19', NULL, 50, NULL, NULL, 60),
(62, 'francois@gmail.com', NULL, '$2y$10$vKxPKk7x6M2h5WnXE3SAz.3V1JPgNw91I89Ztbb8brL1yPoB6mLXm', 'francois', 'kone', 'client', '+2250555755829', NULL, 1, '2026-11-03 17:49:37', '2026-11-03 17:49:37', NULL, NULL, NULL, NULL, NULL),
(63, 'marc@gmail.com', NULL, '$2y$10$o3Psd2BOmeto.ZW3n/84feqT7mJC29Ke5YypV4ELT.wcnN/JjlSRq', 'KOUASSI', 'Marc', 'assistant', '0788443325', NULL, 1, '2026-11-04 22:38:23', '2026-11-04 22:38:23', NULL, NULL, NULL, NULL, NULL),
(64, 'JOSH@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$b3FYN3gyNjJNWUJ0bmNRRg$3E3CG2vK0dXSm3+PKh7wbwaXO9GLRi25JYHOCcJK628', 'JOSH', 'KONE', 'admin_ville', NULL, NULL, 1, '2026-11-04 22:44:42', '2026-11-04 22:45:08', 60, NULL, NULL, NULL, 63),
(66, 'fatoi@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$T1kxRE1ZeFRhQzlySUNlaw$tFsqaEDqXDsS/In5Bg4fQNsWRRWCQXkx44+6wk03MiU', 'fatou', 'coulybaly', 'chef_gare', NULL, NULL, 1, '2026-11-04 22:46:31', '2026-11-04 22:46:58', NULL, 52, NULL, NULL, 64),
(67, 'direction@transportci.test', NULL, '$2y$10$pdBVy8B05z9.JR4OFuyUxODX3DQGv8/jZxjuhFWV95y23y/9Tz1KK', 'Direction', 'Démo', 'admin', '+2250100000101', NULL, 1, '2026-11-05 22:23:27', '2026-11-05 23:06:25', NULL, NULL, NULL, NULL, NULL),
(68, 'gare@transportci.test', NULL, '$2y$10$UTf5dy1WlWaSLYICfyX06uT9fCfX7E3w6yY4EhdlA1vdGFOr.LqnC', 'Chef', 'Démo', 'chef_gare', '+2250100000102', NULL, 1, '2026-11-05 22:23:27', '2026-11-05 23:06:25', NULL, 56, NULL, NULL, NULL),
(69, 'agent@transportci.test', NULL, '$2y$10$YP3cT5BqMYXFVqhYb0qUoen908CO23KdgsnE4qKW77bPnpl51VEHG', 'Agent', 'Démo', 'agent', '+2250100000103', NULL, 1, '2026-11-05 22:23:27', '2026-11-05 23:06:25', NULL, 56, NULL, NULL, NULL),
(70, 'client@transportci.test', NULL, '$2y$10$1bvG/qAMNFZAY.dQ69FjGe2mklYx8LaO6ukps77DdyqMPFmD0XrRW', 'Client', 'Démo', 'client', '+2250100000104', NULL, 1, '2026-11-05 22:23:27', '2026-11-05 23:06:26', NULL, NULL, NULL, NULL, NULL),
(73, 'zipa@gmail.com', NULL, '$2y$10$fgFQAMx7ythXoexpLB99IeIHk7lnncNEIPsFfvkRPmIkgKrZbX08S', 'IVAN', 'AKE', 'assistant', '+2250710767039', NULL, 1, '2026-12-02 23:03:50', '2026-12-02 23:03:50', NULL, NULL, NULL, NULL, NULL),
(74, 'brice@gmai.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$c0IwMUdrT2paaC82L0EvYQ$kLNq/9UKpmutTU3vDaSCo1bKg867ITeCHy3WWgiYyBs', 'Brice', 'KONE', 'admin_ville', NULL, NULL, 1, '2026-12-03 22:59:33', '2026-12-03 23:04:13', 65, NULL, NULL, NULL, 73),
(75, 'franck@gmai.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$ZEVKWWZqV3NOTWsyTjh6ZQ$rNHZkh9KdOb9BoMy/E1FNqfusmmmg9C7MlQ1yKyLPc0', 'FRANCK', 'DJIBRI', 'admin_ville', NULL, NULL, 1, '2026-12-03 23:22:13', '2026-12-03 23:24:09', 66, NULL, NULL, NULL, 73),
(76, 'ib@gmail.cm', NULL, '$argon2id$v=19$m=65536,t=4,p=1$RHlSekRtQ1pxL1dmM0duRg$JaCoFduQRtRVv5DwarppDzQ2Cdo8bk4VcPpLkuDb7no', 'IB', 'SULO', 'chef_gare', NULL, NULL, 1, '2026-12-03 23:26:08', '2026-12-03 23:26:29', NULL, 62, NULL, NULL, 75),
(77, 'fati@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$cWdwSldHczNLZUgzdEluYw$SRic5HEn6bR5LMpZs7jDL/Pqf/yft9WorY6D+iPM0ds', 'fati', 'osama', 'chef_gare', NULL, NULL, 1, '2026-12-03 23:29:03', '2026-12-03 23:29:43', NULL, 63, NULL, NULL, 75),
(78, 'eco@gmail.com', NULL, '$argon2id$v=19$m=65536,t=4,p=1$YTJTVEZCSzR6MDM0SUNpZw$1WurEIMoMUvUUD4qj06cY0fQ7iOl1TpKk6CeGmi21D8', 'marie', 'eco', 'guichetier', NULL, NULL, 1, '2026-12-07 20:48:31', '2026-12-07 20:48:58', NULL, 63, NULL, NULL, 77);

-- --------------------------------------------------------

--
-- Structure de la table `villes`
--

DROP TABLE IF EXISTS `villes`;
CREATE TABLE IF NOT EXISTS `villes` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` int UNSIGNED DEFAULT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `region` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_villes_company_nom` (`company_id`,`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `villes`
--

INSERT INTO `villes` (`id`, `company_id`, `nom`, `region`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Abidjan', NULL, 1, '2026-09-04 14:30:12', '2026-09-04 14:30:12'),
(2, NULL, 'Yamoussoukro', NULL, 1, '2026-09-04 14:30:12', '2026-10-15 01:00:30'),
(3, NULL, 'Bouaké', NULL, 1, '2026-09-04 14:30:12', '2026-10-15 01:00:30'),
(4, NULL, 'Korhogo', NULL, 1, '2026-09-04 14:30:12', '2026-10-15 01:00:30'),
(5, NULL, 'San-Pédro', 'Bas-Sassandra', 1, '2026-10-15 01:00:30', '2026-10-15 01:00:30'),
(6, NULL, 'Daloa', 'Sassandra-Marahoué', 1, '2026-10-15 01:00:30', '2026-10-15 01:00:30'),
(25, 13, 'Abidjan', 'Lagunes', 1, '2026-09-04 16:33:10', '2026-09-04 16:33:10'),
(26, 13, 'BOUAKE', NULL, 1, '2026-09-04 16:36:43', '2026-09-04 16:36:43'),
(27, 15, 'ABIDJAN', NULL, 1, '2026-09-13 19:06:50', '2026-09-13 19:06:50'),
(28, 15, 'BOUAKE', NULL, 1, '2026-09-13 19:07:00', '2026-09-13 19:07:00'),
(29, 15, 'YAMOUSSOUKRO', NULL, 1, '2026-09-13 19:07:08', '2026-09-13 19:07:08'),
(30, 16, 'Abidjan', NULL, 1, '2026-09-26 18:51:26', '2026-09-26 18:51:26'),
(31, 16, 'Bouaké', NULL, 1, '2026-09-26 18:51:26', '2026-09-26 18:51:26'),
(32, 16, 'Yamoussoukro', NULL, 1, '2026-09-26 18:51:26', '2026-09-26 18:51:26'),
(33, 17, 'Abidjan', NULL, 1, '2026-09-26 18:55:26', '2026-09-26 18:55:26'),
(34, 17, 'Yamoussoukro', NULL, 1, '2026-09-26 18:55:26', '2026-09-26 18:55:26'),
(35, 18, 'Abidjan', NULL, 1, '2026-09-26 18:56:04', '2026-09-26 18:56:04'),
(36, 18, 'Yamoussoukro', NULL, 1, '2026-09-26 18:56:04', '2026-09-26 18:56:04'),
(37, 19, 'Korhogo', NULL, 1, '2026-09-26 19:10:22', '2026-09-26 19:10:22'),
(38, 19, 'Bondoukou', NULL, 1, '2026-09-26 19:10:22', '2026-09-26 19:10:22'),
(39, 20, 'Abidjan', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(40, 20, 'Bouaké', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(41, 20, 'Yamoussoukro', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(42, 20, 'Korhogo', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(43, 20, 'San-Pédro', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(44, 20, 'Daloa', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(45, 20, 'Man', NULL, 1, '2026-09-27 22:29:23', '2026-09-27 22:29:23'),
(46, 21, 'Abidjan', NULL, 1, '2026-10-02 11:51:03', '2026-10-02 11:51:03'),
(47, 21, 'Bouaké', NULL, 1, '2026-10-02 11:51:03', '2026-10-02 11:51:03'),
(50, 21, 'Yamoussoukro', NULL, 1, '2026-10-02 12:14:36', '2026-10-02 12:14:36'),
(52, 24, 'Abidjan', NULL, 1, '2026-10-19 22:30:08', '2026-10-19 22:30:08'),
(53, 24, 'Bouaké', NULL, 1, '2026-10-19 22:30:08', '2026-10-19 22:30:08'),
(54, 24, 'Yamoussoukro', NULL, 1, '2026-10-19 22:30:08', '2026-10-19 22:30:08'),
(55, 25, 'Abidjan', NULL, 1, '2026-11-03 13:07:23', '2026-11-03 13:07:23'),
(56, 25, 'Bouaké', NULL, 1, '2026-11-03 13:07:23', '2026-11-03 13:07:23'),
(57, 25, 'Yamoussoukro', NULL, 1, '2026-11-03 13:07:23', '2026-11-03 13:07:23'),
(58, 25, 'Korhogo', NULL, 1, '2026-11-03 13:07:23', '2026-11-03 13:07:23'),
(59, 25, 'San-Pédro', NULL, 1, '2026-11-03 13:07:23', '2026-11-03 13:07:23'),
(60, 26, 'Abidjan', NULL, 1, '2026-11-04 22:41:31', '2026-11-04 22:41:31'),
(61, 26, 'Bouaké', NULL, 1, '2026-11-04 22:41:31', '2026-11-04 22:41:31'),
(62, 26, 'Yamoussoukro', NULL, 1, '2026-11-04 22:41:31', '2026-11-04 22:41:31'),
(63, 26, 'Korhogo', NULL, 1, '2026-11-04 22:41:31', '2026-11-04 22:41:31'),
(64, 26, 'San-Pédro', NULL, 1, '2026-11-04 22:41:31', '2026-11-04 22:41:31'),
(65, 28, 'Abidjan', NULL, 1, '2026-12-02 23:08:30', '2026-12-02 23:08:30'),
(66, 28, 'Bouaké', NULL, 1, '2026-12-02 23:08:30', '2026-12-02 23:08:30');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `buses`
--
ALTER TABLE `buses`
  ADD CONSTRAINT `fk_buses_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `bus_seats`
--
ALTER TABLE `bus_seats`
  ADD CONSTRAINT `fk_bus_seats_bus` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `client_wallet_transactions`
--
ALTER TABLE `client_wallet_transactions`
  ADD CONSTRAINT `fk_wallet_transaction_counterparty` FOREIGN KEY (`counterparty_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_wallet_transaction_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `company_activity_logs`
--
ALTER TABLE `company_activity_logs`
  ADD CONSTRAINT `fk_company_activity_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_company_activity_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `company_invitations`
--
ALTER TABLE `company_invitations`
  ADD CONSTRAINT `company_invitations_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `company_invitations_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `company_member_sessions`
--
ALTER TABLE `company_member_sessions`
  ADD CONSTRAINT `fk_company_sessions_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_company_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `company_users`
--
ALTER TABLE `company_users`
  ADD CONSTRAINT `fk_company_users_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_company_users_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `review_tag_assignments`
--
ALTER TABLE `review_tag_assignments`
  ADD CONSTRAINT `fk_review_tag_review` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_review_tag_tag` FOREIGN KEY (`tag_id`) REFERENCES `review_tags` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `stations`
--
ALTER TABLE `stations`
  ADD CONSTRAINT `fk_stations_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `station_cash_movements`
--
ALTER TABLE `station_cash_movements`
  ADD CONSTRAINT `fk_station_cash_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_station_cash_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `station_trip_schedules`
--
ALTER TABLE `station_trip_schedules`
  ADD CONSTRAINT `fk_station_trip_schedules_arrival` FOREIGN KEY (`arrival_station_id`) REFERENCES `stations` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_station_trip_schedules_bus` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_station_trip_schedules_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_station_trip_schedules_departure` FOREIGN KEY (`departure_station_id`) REFERENCES `stations` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `station_trip_schedule_departures`
--
ALTER TABLE `station_trip_schedule_departures`
  ADD CONSTRAINT `fk_station_schedule_departures_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `station_trip_schedules` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_station_schedule_departures_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `fk_tickets_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tickets_validator` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `fk_trips_arrival_station` FOREIGN KEY (`arrival_station_id`) REFERENCES `stations` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_trips_bus` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_trips_departure_station` FOREIGN KEY (`departure_station_id`) REFERENCES `stations` (`id`) ON DELETE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
