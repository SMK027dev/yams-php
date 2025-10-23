-- ============================================================
-- Script SQL pour l'initialisation de la base de données Yams
-- Compatible MySQL 5.7+ et MariaDB 10.3+
-- Version avec authentification et historique
-- ============================================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS `yams_game` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Utiliser la base de données
USE `yams_game`;

-- ============================================================
-- Table: players
-- Description: Stocke les informations des joueurs avec authentification
-- ============================================================
CREATE TABLE IF NOT EXISTS `players` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Nom d\'utilisateur unique',
    `password` VARCHAR(255) NOT NULL COMMENT 'Mot de passe hashé (bcrypt)',
    `email` VARCHAR(100) DEFAULT NULL COMMENT 'Email du joueur (optionnel)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création du compte',
    `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Dernière activité du joueur',
    `total_games` INT DEFAULT 0 COMMENT 'Nombre total de parties jouées',
    `total_wins` INT DEFAULT 0 COMMENT 'Nombre total de victoires',
    `role` ENUM('user', 'admin') DEFAULT 'user' COMMENT 'Rôle de l\'utilisateur',
    `is_suspended` BOOLEAN DEFAULT FALSE COMMENT 'Compte suspendu',
    `suspension_until` TIMESTAMP NULL DEFAULT NULL COMMENT 'Date de fin de suspension (NULL = permanent)',
    `suspension_reason` TEXT DEFAULT NULL COMMENT 'Raison de la suspension',
    INDEX `idx_last_activity` (`last_activity`),
    INDEX `idx_username` (`username`),
    INDEX `idx_role` (`role`),
    INDEX `idx_is_suspended` (`is_suspended`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Table des joueurs enregistrés avec authentification';

-- ============================================================
-- Table: games
-- Description: Stocke les informations des parties
-- ============================================================
CREATE TABLE IF NOT EXISTS `games` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL COMMENT 'Nom de la partie',
    `status` ENUM('waiting', 'playing', 'finished') DEFAULT 'waiting' COMMENT 'Statut de la partie',
    `game_mode` ENUM('multiplayer', 'solo') DEFAULT 'multiplayer' COMMENT 'Mode de jeu',
    `current_player_id` INT DEFAULT NULL COMMENT 'ID du joueur dont c\'est le tour',
    `current_round` INT DEFAULT 1 COMMENT 'Round actuel (1-13)',
    `max_rounds` INT DEFAULT 13 COMMENT 'Nombre maximum de rounds',
    `winner_id` INT DEFAULT NULL COMMENT 'ID du gagnant (NULL si pas terminé)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création de la partie',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Dernière mise à jour',
    `finished_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Date de fin de partie',
    INDEX `idx_status` (`status`),
    INDEX `idx_game_mode` (`game_mode`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_winner_id` (`winner_id`),
    FOREIGN KEY (`current_player_id`) REFERENCES `players`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`winner_id`) REFERENCES `players`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Table des parties de Yams';

-- ============================================================
-- Table: game_players
-- Description: Association entre les joueurs et les parties
-- ============================================================
CREATE TABLE IF NOT EXISTS `game_players` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `game_id` INT NOT NULL COMMENT 'ID de la partie',
    `player_id` INT NOT NULL COMMENT 'ID du joueur',
    `player_order` INT NOT NULL COMMENT 'Ordre de jeu du joueur (1-6)',
    `final_score` INT DEFAULT 0 COMMENT 'Score final du joueur',
    `rank` INT DEFAULT NULL COMMENT 'Classement final (1=gagnant)',
    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de jonction à la partie',
    UNIQUE KEY `unique_game_player` (`game_id`, `player_id`),
    INDEX `idx_game_id` (`game_id`),
    INDEX `idx_player_id` (`player_id`),
    INDEX `idx_rank` (`rank`),
    FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`player_id`) REFERENCES `players`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Association joueurs-parties avec scores finaux';

-- ============================================================
-- Table: scores
-- Description: Stocke les scores enregistrés par les joueurs
-- ============================================================
CREATE TABLE IF NOT EXISTS `scores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `game_id` INT NOT NULL COMMENT 'ID de la partie',
    `player_id` INT NOT NULL COMMENT 'ID du joueur',
    `category` VARCHAR(20) NOT NULL COMMENT 'Catégorie de score (ones, twos, brelan, etc.)',
    `score` INT NOT NULL COMMENT 'Score obtenu',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date d\'enregistrement du score',
    UNIQUE KEY `unique_game_player_category` (`game_id`, `player_id`, `category`),
    INDEX `idx_game_id` (`game_id`),
    INDEX `idx_player_id` (`player_id`),
    FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`player_id`) REFERENCES `players`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Scores enregistrés par les joueurs';

-- ============================================================
-- Table: dice_state
-- Description: État actuel des dés pour chaque joueur
-- ============================================================
CREATE TABLE IF NOT EXISTS `dice_state` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `game_id` INT NOT NULL COMMENT 'ID de la partie',
    `player_id` INT NOT NULL COMMENT 'ID du joueur',
    `dice_values` VARCHAR(50) NOT NULL COMMENT 'Valeurs des 5 dés (format JSON)',
    `dice_locked` VARCHAR(50) NOT NULL COMMENT 'État de verrouillage des dés (format JSON)',
    `rolls_left` INT DEFAULT 3 COMMENT 'Nombre de lancers restants (0-3)',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Dernière mise à jour',
    UNIQUE KEY `unique_game_player_dice` (`game_id`, `player_id`),
    INDEX `idx_game_id` (`game_id`),
    INDEX `idx_player_id` (`player_id`),
    FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`player_id`) REFERENCES `players`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='État actuel des dés pour chaque joueur';

-- ============================================================
-- Fin du script
-- ============================================================

-- Afficher les tables créées
SHOW TABLES;

-- Afficher la structure de chaque table
DESCRIBE players;
DESCRIBE games;
DESCRIBE game_players;
DESCRIBE scores;
DESCRIBE dice_state;

