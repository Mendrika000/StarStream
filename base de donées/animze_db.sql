-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 11 sep. 2025 à 19:30
-- Version du serveur : 8.0.31
-- Version de PHP : 8.0.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `animze_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `comments`
--

DROP TABLE IF EXISTS `comments`;
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `video_id` int NOT NULL,
  `user_id` int NOT NULL,
  `comment_text` text NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `parent_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `video_id` (`video_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `comments`
--

INSERT INTO `comments` (`id`, `video_id`, `user_id`, `comment_text`, `created_at`, `parent_id`) VALUES
(5, 18, 2, 'c\'est bien', '2025-08-13 15:48:27', NULL),
(6, 36, 2, 'bien', '2025-08-14 10:52:38', NULL),
(7, 20, 2, 'c\'est bien', '2025-08-16 08:35:08', NULL),
(8, 43, 2, 'super', '2025-08-16 18:34:08', NULL),
(9, 42, 2, 'c\'est bien', '2025-08-18 14:38:43', NULL),
(10, 14, 2, 'cool', '2025-09-06 13:39:03', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `comment_reactions`
--

DROP TABLE IF EXISTS `comment_reactions`;
CREATE TABLE IF NOT EXISTS `comment_reactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `comment_id` int NOT NULL,
  `type` enum('like','dislike') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reacted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_comment_reaction` (`user_id`,`comment_id`),
  KEY `fk_comment_reaction_comment` (`comment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `comment_reactions`
--

INSERT INTO `comment_reactions` (`id`, `user_id`, `comment_id`, `type`, `reacted_at`) VALUES
(4, 4, 5, 'like', '2025-08-13 15:49:29'),
(5, 3, 5, 'like', '2025-08-13 15:50:03'),
(7, 4, 8, 'like', '2025-08-16 18:34:42'),
(8, 3, 8, 'like', '2025-08-16 18:35:10'),
(10, 2, 8, 'like', '2025-08-18 10:11:45'),
(11, 2, 9, 'like', '2025-08-18 14:38:59'),
(12, 2, 6, 'like', '2025-09-06 14:44:12'),
(13, 2, 10, 'like', '2025-09-07 21:00:21'),
(14, 2, 5, 'like', '2025-09-07 21:11:25');

-- --------------------------------------------------------

--
-- Structure de la table `genres`
--

DROP TABLE IF EXISTS `genres`;
CREATE TABLE IF NOT EXISTS `genres` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `genres`
--

INSERT INTO `genres` (`id`, `name`) VALUES
(19, 'Anime'),
(16, 'Film'),
(20, 'Film Animation'),
(18, 'Gasy'),
(13, 'Musique'),
(14, 'Serie');

-- --------------------------------------------------------

--
-- Structure de la table `reactions`
--

DROP TABLE IF EXISTS `reactions`;
CREATE TABLE IF NOT EXISTS `reactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `video_id` int NOT NULL,
  `user_id` int NOT NULL,
  `type` varchar(50) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `video_id` (`video_id`,`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `reactions`
--

INSERT INTO `reactions` (`id`, `video_id`, `user_id`, `type`, `created_at`) VALUES
(29, 14, 4, 'like', '2025-06-27 18:26:00'),
(30, 14, 3, 'like', '2025-06-27 18:26:33'),
(31, 16, 2, 'like', '2025-06-29 13:26:30'),
(32, 18, 2, 'like', '2025-06-29 13:26:49'),
(33, 17, 2, 'like', '2025-06-29 13:27:01'),
(34, 18, 4, 'like', '2025-06-29 14:27:34'),
(37, 20, 2, 'like', '2025-07-09 22:17:27'),
(38, 20, 4, 'like', '2025-07-09 23:30:08'),
(39, 24, 2, 'like', '2025-07-11 08:38:47'),
(40, 26, 2, 'like', '2025-08-07 22:36:47'),
(41, 35, 4, 'like', '2025-08-11 10:12:48'),
(44, 26, 4, 'like', '2025-08-11 10:50:07'),
(45, 34, 4, 'like', '2025-08-11 13:18:23'),
(46, 36, 2, 'like', '2025-08-14 10:52:31'),
(47, 43, 2, 'like', '2025-08-16 18:33:52'),
(48, 43, 4, 'like', '2025-08-16 18:34:37'),
(49, 43, 3, 'like', '2025-08-16 18:35:05'),
(50, 42, 2, 'like', '2025-08-18 14:38:28'),
(51, 23, 2, 'like', '2025-08-29 15:23:34'),
(52, 14, 2, 'like', '2025-09-06 13:38:53'),
(53, 45, 2, 'like', '2025-09-06 13:52:29'),
(54, 48, 2, 'like', '2025-09-09 08:57:55'),
(55, 55, 2, 'like', '2025-09-09 10:14:35');

-- --------------------------------------------------------

--
-- Structure de la table `series`
--

DROP TABLE IF EXISTS `series`;
CREATE TABLE IF NOT EXISTS `series` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `series`
--

INSERT INTO `series` (`id`, `name`, `description`, `created_at`) VALUES
(3, 'daredevil born again', 'Matt murdock, avocat aveugle doté de capacité exceptionnelles, lutte pour la justice à l\'aide de son cabinet florisant, tandis que wilson fisk, ancien chef de la mafia, poursuit ses ambitions politique sur New York. Lorsque leaurs veritables identité passées refont surface, les deux hommes se retrouvent une trajectoire de collision inévitable', '2025-08-07 22:50:20'),
(4, 'Takopi Original sin', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '2025-08-14 10:57:52'),
(5, 'The defenders', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '2025-09-09 08:50:40');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `profile_picture` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`, `profile_picture`) VALUES
(2, 'admin', 'admin@gmail.com', '$2y$10$iirqglS.KanLJcJ1EC8yH.DMUI.VTHdxQr74YPSg2VRrGGdJFyy8.', 'admin', '2025-06-24 18:52:16', '68b1ae60317c3.png'),
(3, 'mendrika', 'rinjaniainamendrika@gmail.com', '$2y$10$BbH/3Djo41CVGgDiA9nMc.15ucWoIkhf43az/zA0sTcM4RnjEDGRy', 'user', '2025-06-25 16:35:53', '6863a0b196979.jpg'),
(4, 'blase', 'blase@gmail.com', '$2y$10$LDuclFbMEV5v/uWWwZTweuGo8GBlwspfUa/Zc9SoyX1Xo0Fh0ID7C', 'user', '2025-06-25 16:37:34', '685ce972943d4.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `user_favorites`
--

DROP TABLE IF EXISTS `user_favorites`;
CREATE TABLE IF NOT EXISTS `user_favorites` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `video_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`,`video_id`),
  KEY `video_id` (`video_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `user_favorites`
--

INSERT INTO `user_favorites` (`id`, `user_id`, `video_id`, `created_at`) VALUES
(10, 4, 18, '2025-06-29 14:27:36'),
(11, 3, 18, '2025-07-01 10:46:22'),
(12, 4, 20, '2025-07-09 23:30:10'),
(13, 2, 43, '2025-08-16 18:33:56'),
(14, 2, 23, '2025-08-29 15:23:35'),
(15, 2, 36, '2025-09-01 09:26:18'),
(18, 2, 18, '2025-09-07 21:11:36');

-- --------------------------------------------------------

--
-- Structure de la table `user_history`
--

DROP TABLE IF EXISTS `user_history`;
CREATE TABLE IF NOT EXISTS `user_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `video_id` int NOT NULL,
  `viewed_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`,`video_id`),
  KEY `video_id` (`video_id`)
) ENGINE=InnoDB AUTO_INCREMENT=436 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `user_history`
--

INSERT INTO `user_history` (`id`, `user_id`, `video_id`, `viewed_at`) VALUES
(129, 4, 14, '2025-08-12 15:44:09'),
(131, 3, 14, '2025-06-27 18:27:22'),
(148, 4, 18, '2025-08-13 15:49:17'),
(151, 3, 18, '2025-08-13 15:49:50'),
(153, 4, 17, '2025-07-01 10:50:15'),
(196, 4, 20, '2025-08-12 15:53:49'),
(199, 3, 20, '2025-07-09 23:31:14'),
(229, 2, 20, '2025-08-16 08:34:50'),
(230, 2, 19, '2025-07-11 08:20:38'),
(231, 2, 18, '2025-09-07 21:10:59'),
(232, 2, 15, '2025-07-11 08:17:05'),
(237, 2, 17, '2025-07-11 08:17:12'),
(238, 2, 16, '2025-07-11 08:20:28'),
(244, 2, 24, '2025-08-07 22:31:57'),
(246, 2, 26, '2025-08-18 10:18:59'),
(249, 2, 25, '2025-08-07 22:35:08'),
(251, 2, 22, '2025-08-07 22:38:14'),
(253, 2, 27, '2025-09-09 10:15:04'),
(254, 2, 35, '2025-09-09 10:14:56'),
(256, 4, 35, '2025-08-12 16:08:12'),
(259, 4, 26, '2025-08-11 11:52:47'),
(274, 4, 34, '2025-08-12 09:34:42'),
(288, 4, 15, '2025-08-11 14:55:01'),
(293, 4, 33, '2025-08-11 15:10:44'),
(295, 2, 34, '2025-08-12 09:34:10'),
(301, 4, 25, '2025-08-12 12:45:47'),
(337, 2, 36, '2025-09-07 21:12:43'),
(339, 2, 37, '2025-08-14 11:10:59'),
(342, 2, 43, '2025-08-29 15:25:06'),
(343, 4, 43, '2025-08-16 18:34:26'),
(344, 3, 43, '2025-08-16 18:34:58'),
(397, 2, 41, '2025-08-18 10:10:34'),
(400, 2, 42, '2025-08-18 15:07:07'),
(405, 2, 23, '2025-09-07 21:11:52'),
(416, 2, 44, '2025-09-06 14:43:52'),
(418, 2, 14, '2025-09-07 21:00:12'),
(422, 2, 48, '2025-09-09 10:13:32'),
(423, 2, 55, '2025-09-09 10:14:08'),
(425, 2, 49, '2025-09-09 10:13:38'),
(426, 2, 50, '2025-09-09 10:13:40'),
(427, 2, 51, '2025-09-09 10:13:43'),
(428, 2, 52, '2025-09-09 10:13:45'),
(429, 2, 53, '2025-09-09 10:13:51'),
(430, 2, 54, '2025-09-09 10:13:55'),
(431, 2, 33, '2025-09-09 10:13:59'),
(435, 4, 36, '2025-09-10 13:38:04');

-- --------------------------------------------------------

--
-- Structure de la table `videos`
--

DROP TABLE IF EXISTS `videos`;
CREATE TABLE IF NOT EXISTS `videos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text,
  `filename` varchar(255) NOT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `duration` int DEFAULT NULL,
  `views` int DEFAULT '0',
  `uploaded_by` int DEFAULT NULL,
  `uploaded_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `series_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `filename` (`filename`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `fk_series` (`series_id`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `videos`
--

INSERT INTO `videos` (`id`, `title`, `description`, `filename`, `thumbnail`, `duration`, `views`, `uploaded_by`, `uploaded_at`, `series_id`) VALUES
(14, 'k pop demon hunter (vf)', 'Les membre d\'un groupe de K-Pop doivent concilier leur vie sous les feux de la rampe et leur identité secrète de chasseuse de démon, le tout baignant dans u décor coloré de mode, de cuisine, de style et du mouvement musical le plus populaire de la génération actuelle', '685ec5b9dc76d-KPop_Demon_Hunters_[Version_française]_1080P.mp4', '685ec5b9e0817-FB_IMG_17510376287948058.jpg', NULL, 4, 2, '2025-06-27 18:24:25', NULL),
(15, 'huntrix golden lyrics', 'music 2025', '686121fee0ade-huntrix golden lyrics .mp4', '686121fee90ed-golden.PNG', NULL, 600000, 2, '2025-06-29 13:22:39', NULL),
(16, 'huntrix takedown lyrics', 'music 2025', '68612234e3169-huntrix takedown lyrics .mp4', '68612234e3a4e-takedown.PNG', NULL, 0, 2, '2025-06-29 13:23:32', NULL),
(17, 'huntrix what it sound like lyrics', 'music 2025', '6861227a8cb96-huntrix what it sound like.mp4', '6861227a8e4c5-what it sounds like.PNG', NULL, 0, 2, '2025-06-29 13:24:42', NULL),
(18, 'huntrix how it\'s done lyrics', 'music 2025', 'video_686ea9f907ca23.24475790.mp4', '686122bbdedd7-done.PNG', NULL, 1, 2, '2025-06-29 13:25:47', NULL),
(19, 'K/DA  POP/STAR lyrics', 'music 2022', '686ebf4975d50-KDA  POP STAR (Lyrics) ft. Madison Beer.mp4', '686ebf497697a-Capture.PNG', NULL, 99000, 2, '2025-07-09 21:13:13', NULL),
(20, 'K/DA VILLAIN lyrics', 'music 2022', '686ebf827c260-KDA  VILLAIN (Lyrics) ft. Madison Beer, Kim Petras.mp4', '686ebf827cc62-Capture1.PNG', NULL, 0, 2, '2025-07-09 21:14:10', NULL),
(21, 'lisa rockstar lyrics', 'music 2023', '6870aefcd172d-lisa_rockstar_lyrics_h264_61707.mp4', '6870aefcd1da1-file-942476-44030.png', NULL, 0, 2, '2025-07-11 08:28:12', NULL),
(22, 'skillet resistance lyrics', 'music 2010', '6870af356b73b-skillet-resistance_lyrics_video_h264_56242.mp4', '6870af35715c8-star_stream_logo.png', NULL, 0, 2, '2025-07-11 08:29:09', NULL),
(23, 'skillet legendary lyrics', 'music 2010', '6870af75085fc-skillet_legendary_lyrics_h264_55566.mp4', '6870af750ba48-FB_IMG_1703270566861 - Copie.jpg', NULL, 1, 2, '2025-07-11 08:30:13', NULL),
(24, 'vinland saga ending 2 full', 'music 2020', '6870afaa27ef5-vinland saga ending 2 full lyrics.mp4', '6870afaa284c6-FB_IMG_1725025060108.jpg', NULL, 0, 2, '2025-07-11 08:31:06', NULL),
(25, 'loveless middle of night lyrics', 'music 2015', '6870b0140cf4f-loveless_middle_of_the_night_lyrics_h264_66287.mp4', '6870b0140d499-FB_IMG_1703270577757.jpg', NULL, 0, 2, '2025-07-11 08:32:52', NULL),
(26, 'all good things survivor', 'music 2011', '6870b06b0cd4e-all_good_things_survivor_fan_letra_espanol_lyrics_h264_62601.mp4', '6870b06b0d311-FB_IMG_1716128078677.jpg', NULL, 0, 2, '2025-07-11 08:34:19', NULL),
(27, 'daredevil born again', 'episode 1', '68951219aefa1-Daredevil_Born_Again_[Version_française]_480P_S01_EP01.mp4', '68951219af8d8-Capture2.PNG', NULL, 1, 2, '2025-08-07 22:52:41', 3),
(28, 'daredevil born again', 'episode 2', '6895124cddae8-Daredevil_Born_Again_[Version_française]_480P_S01_EP02.mp4', '6895124ce1c74-Capture2.PNG', NULL, 0, 2, '2025-08-07 22:53:32', 3),
(29, 'daredevil born again', 'episode 3', '6895128f9703d-Daredevil_Born_Again_[Version_française]_480P_S01_EP03.mp4', '6895128fd1a3a-Capture2.PNG', NULL, 0, 2, '2025-08-07 22:54:39', 3),
(30, 'daredevil born again', 'episode 4', '689512c5c92d9-Daredevil_Born_Again_[Version_française]_480P_S01_EP04.mp4', '689512c5c99d5-Capture2.PNG', NULL, 0, 2, '2025-08-07 22:55:33', 3),
(31, 'daredevil born again', 'episode 5', '68951303428a9-Daredevil_Born_Again_[Version_française]_480P_S01_EP05.mp4', '68951303430a9-Capture2.PNG', NULL, 0, 2, '2025-08-07 22:56:35', 3),
(32, 'daredevil born again', 'episode 6', '68951331be233-Daredevil_Born_Again_[Version_française]_480P_S01_EP06.mp4', '68951331beb23-Capture2.PNG', NULL, 0, 2, '2025-08-07 22:57:21', 3),
(33, 'daredevil born again', 'episode 7', '6895136b47832-Daredevil_Born_Again_[Version_française]_480P_S01_EP07.mp4', '6895136b7e65a-Capture2.PNG', NULL, 1, 2, '2025-08-07 22:58:19', 3),
(34, 'daredevil born again', 'episode 8', '689513a1bdebb-Daredevil_Born_Again_[Version_française]_480P_S01_EP08.mp4', '689513a1be4f6-Capture2.PNG', NULL, 0, 2, '2025-08-07 22:59:13', 3),
(35, 'daredevil born again', 'episode 9', '689513cf5e015-Daredevil_Born_Again_[Version_française]_480P_S01_EP09.mp4', '689513cf5e62f-Capture2.PNG', NULL, 150001, 2, '2025-08-07 22:59:59', 3),
(36, 'Jumanji : Next Level (2019)', 'L’équipe est de retour, mais le jeu a changé. Alors qu’ils retournent dans Jumanji pour secourir l’un des leurs, ils découvrent un monde totalement inattendu. Des déserts arides aux montagnes enneigées, les joueurs vont devoir braver des espaces inconnus et inexplorés, afin de sortir du jeu le plus dangereux du monde.', '689da38d0d2f6-Jumanji_The_Next_Level_[Version_française]_480P.mp4', '689da38d2f65f-jumanji.png', NULL, 2500007, 2, '2025-08-14 10:51:25', NULL),
(37, 'Takopi\'s Original Sin episode 1 vostfr', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '689da5866031c-Takopi_01_VOSTFR.mp4', '689da586a8e37-takopi.png', NULL, 90000, 2, '2025-08-14 10:59:50', 4),
(38, 'Takopi\'s Original Sin episode 2 vostfr', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '689da5b02b3e1-Takopi_02_VOSTFR.mp4', '689da5b02bc56-takopi.png', NULL, 0, 2, '2025-08-14 11:00:32', 4),
(39, 'Takopi\'s Original Sin episode 3 vostfr', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '689da5f27deaf-Takopi_03_VOSTFR.mp4', '689da5f27e94f-takopi.png', NULL, 0, 2, '2025-08-14 11:01:38', 4),
(40, 'Takopi\'s Original Sin episode 4 vostfr', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '689da642de1f4-Takopi_04_VOSTFR.mp4', '689da642e04e1-takopi.png', NULL, 0, 2, '2025-08-14 11:02:58', 4),
(41, 'Takopi\'s Original Sin episode 5 vostfr', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '689da790aedf6-Takopi_05_VOSTFR.mp4', '689da790af802-takopi.png', NULL, 0, 2, '2025-08-14 11:08:32', 4),
(42, 'Takopi\'s Original Sin episode 6 vostfr', 'Takopi, un petit extraterrestre, débarque sur Terre avec une mission : répandre le bonheur ! Lorsqu\'il rencontre Shizuka, une élève au visage infiniment triste, il se jure de lui redonner le sourire à l\'aide de ses “happy gadgets”. Mais le petit alien est loin d’imaginer la noirceur de l’environnement dans lequel évolue l’écolière et il lui faudra plus que des gadgets pour l’aider à trouver le bonheur', '689da81a1c7c6-Takopi_06_VOSTFR.mp4', '689da81a1d51a-takopi.png', NULL, 110000, 2, '2025-08-14 11:10:50', 4),
(43, 'K/DA  MORE lyrics', 'Music 2021', '68a0b2c36fe26-K_DA MORE Lyrics (Madison Beer, (G)I-DLE, Lexie Liu, Jaira Burns, Seraphine) (Co.mp4', '68a0b2c3755f3-more.PNG', NULL, 2000000, 2, '2025-08-16 18:33:07', NULL),
(44, 'Karate Kid : Legends (2025)', 'Li Fong, un adolescent qui fréquente l\'école de kung-fu de M. Han en Chine, doit déménager à New York avec sa mère. Celle-ci souhaite que son fils intègre une école prestigieuse et qu\'il mette de côté son sport de combat. À son arrivée dans sa nouvelle ville, Li rencontre Mia, une camarade de classe, ainsi que le père de celle-ci avec lesquels il se lie d\'amitié. Li se retrouve ensuite entraîné dans une compétition d\'arts martiaux où il doit affronter un redoutable champion de karaté.', '68a3131e653b1-Karate_Kid_Legends_[Version_française]_480P.mp4', '68a3131e8c306-5.jpg', NULL, 100001, 2, '2025-08-18 13:48:47', NULL),
(45, 'play boys 1', 'Sarimihetsika malagasy mampihomehy', '68bc20098c349-play1.mp4', '68bc20098cd42-play1.jpg', NULL, 1, 2, '2025-09-06 13:50:33', NULL),
(46, 'play boys 2', 'Sarimihetsika malagasy mampihomehy', '68bc20376d244-play2.mp4', '68bc20376d8eb-play2.jpg', NULL, 0, 2, '2025-09-06 13:51:19', NULL),
(47, 'Volomborona', 'Sarimihetsika malagasy mampihomehy', '68bc2066465ba-vol.mp4', '68bc206646c12-vol.jpg', NULL, 0, 2, '2025-09-06 13:52:06', NULL),
(48, 'The defenders épisode 01', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfce827dcbe-The_Defenders_[Version_française]_480P_S01_EP01.mp4', '68bfce828a47d-def.jpg', NULL, 2, 2, '2025-09-09 08:51:46', 5),
(49, 'The defenders épisode 02', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfceb970ec5-The_Defenders_[Version_française]_480P_S01_EP02.mp4', '68bfceb971556-def.jpg', NULL, 1, 2, '2025-09-09 08:52:41', 5),
(50, 'The defenders épisode 03', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfcee62b551-The_Defenders_[Version_française]_480P_S01_EP03.mp4', '68bfcee62bc7c-def.jpg', NULL, 1, 2, '2025-09-09 08:53:26', 5),
(51, 'The defenders épisode 04', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfcf107f1d2-The_Defenders_[Version_française]_480P_S01_EP04.mp4', '68bfcf1080b76-def.jpg', NULL, 1, 2, '2025-09-09 08:54:08', 5),
(52, 'The defenders épisode 05', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfcf33cf4df-The_Defenders_[Version_française]_480P_S01_EP05.mp4', '68bfcf33cfe4b-def.jpg', NULL, 1, 2, '2025-09-09 08:54:43', 5),
(53, 'The defenders épisode 06', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfcf7502ea2-The_Defenders_[Version_française]_480P_S01_EP06.mp4', '68bfcf750353a-def.jpg', NULL, 1, 2, '2025-09-09 08:55:49', 5),
(54, 'The defenders épisode 07', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfcf9f3b786-The_Defenders_[Version_française]_480P_S01_EP07.mp4', '68bfcf9f3c013-def.jpg', NULL, 1, 2, '2025-09-09 08:56:31', 5),
(55, 'The defenders épisode 08', 'Prenant place quelques mois après la deuxième saison de Daredevil, et un mois après les événements de Iron Fist, les justiciers Daredevil, Jessica Jones, Luke Cage, et Iron Fist font équipe à New York pour battre un ennemi commun: La Main.', '68bfcfcdce31c-The_Defenders_[Version_française]_480P_S01_EP08.mp4', '68bfcfcdcebbf-def.jpg', NULL, 3, 2, '2025-09-09 08:57:17', 5);

-- --------------------------------------------------------

--
-- Structure de la table `video_genres`
--

DROP TABLE IF EXISTS `video_genres`;
CREATE TABLE IF NOT EXISTS `video_genres` (
  `video_id` int NOT NULL,
  `genre_id` int NOT NULL,
  PRIMARY KEY (`video_id`,`genre_id`),
  KEY `genre_id` (`genre_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `video_genres`
--

INSERT INTO `video_genres` (`video_id`, `genre_id`) VALUES
(15, 13),
(16, 13),
(17, 13),
(18, 13),
(19, 13),
(20, 13),
(21, 13),
(22, 13),
(23, 13),
(24, 13),
(25, 13),
(26, 13),
(43, 13),
(27, 14),
(28, 14),
(29, 14),
(30, 14),
(31, 14),
(32, 14),
(33, 14),
(34, 14),
(35, 14),
(48, 14),
(49, 14),
(50, 14),
(51, 14),
(52, 14),
(53, 14),
(54, 14),
(55, 14),
(36, 16),
(44, 16),
(45, 18),
(46, 18),
(47, 18),
(37, 19),
(38, 19),
(39, 19),
(40, 19),
(41, 19),
(42, 19),
(14, 20);

-- --------------------------------------------------------

--
-- Structure de la table `video_ratings`
--

DROP TABLE IF EXISTS `video_ratings`;
CREATE TABLE IF NOT EXISTS `video_ratings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `video_id` int NOT NULL,
  `rating` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`,`video_id`),
  KEY `video_id` (`video_id`)
) ENGINE=MyISAM AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `video_ratings`
--

INSERT INTO `video_ratings` (`id`, `user_id`, `video_id`, `rating`, `created_at`) VALUES
(1, 2, 13, 3, '2025-06-26 07:19:23'),
(2, 4, 13, 5, '2025-06-26 07:21:43'),
(3, 2, 9, 5, '2025-06-26 07:23:29'),
(4, 2, 14, 5, '2025-06-27 16:25:20'),
(5, 4, 14, 5, '2025-06-27 16:26:03'),
(6, 3, 14, 4, '2025-06-27 16:26:35'),
(7, 2, 16, 5, '2025-06-29 11:26:28'),
(8, 2, 18, 5, '2025-06-29 11:26:48'),
(9, 4, 18, 4, '2025-07-01 08:45:04'),
(10, 3, 18, 5, '2025-07-01 08:46:00'),
(11, 2, 20, 5, '2025-07-09 21:05:41'),
(12, 4, 20, 4, '2025-07-09 21:30:06'),
(13, 2, 24, 5, '2025-07-11 06:38:49'),
(14, 2, 26, 4, '2025-08-07 20:36:44'),
(15, 4, 35, 4, '2025-08-11 08:12:53'),
(16, 4, 26, 4, '2025-08-11 08:50:01'),
(17, 4, 34, 4, '2025-08-11 11:18:26'),
(18, 2, 34, 5, '2025-08-11 13:13:58'),
(19, 2, 36, 5, '2025-08-14 08:52:33'),
(20, 2, 43, 5, '2025-08-16 16:34:00'),
(21, 4, 43, 5, '2025-08-16 16:34:39'),
(22, 3, 43, 5, '2025-08-16 16:35:07'),
(23, 2, 42, 5, '2025-08-18 12:38:31'),
(24, 2, 23, 5, '2025-08-29 13:23:37'),
(25, 2, 45, 5, '2025-09-06 11:52:32'),
(26, 2, 48, 5, '2025-09-09 06:58:02'),
(27, 2, 55, 5, '2025-09-09 08:14:38'),
(28, 4, 36, 5, '2025-09-10 11:38:31');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `comment_reactions`
--
ALTER TABLE `comment_reactions`
  ADD CONSTRAINT `fk_comment_reaction_comment` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comment_reaction_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reactions`
--
ALTER TABLE `reactions`
  ADD CONSTRAINT `reactions_ibfk_1` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_favorites`
--
ALTER TABLE `user_favorites`
  ADD CONSTRAINT `user_favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_favorites_ibfk_2` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_history`
--
ALTER TABLE `user_history`
  ADD CONSTRAINT `user_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_history_ibfk_2` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `videos`
--
ALTER TABLE `videos`
  ADD CONSTRAINT `fk_series` FOREIGN KEY (`series_id`) REFERENCES `series` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `videos_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
