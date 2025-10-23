<?php
/**
 * Script d'initialisation de la base de données
 * Supporte MySQL/MariaDB et SQLite
 */

require_once 'config.php';

// Headers JSON
header('Content-Type: application/json; charset=utf-8');

try {
    if (DB_TYPE === 'mysql') {
        // ============================================================
        // INITIALISATION MYSQL/MARIADB
        // ============================================================
        
        // Connexion au serveur MySQL sans spécifier la base de données
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Créer la base de données si elle n'existe pas
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // Sélectionner la base de données
        $pdo->exec("USE `" . DB_NAME . "`");
        
        // Table des joueurs avec authentification
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `players` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `username` VARCHAR(50) NOT NULL UNIQUE,
                `password` VARCHAR(255) NOT NULL,
                `email` VARCHAR(100) DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `total_games` INT DEFAULT 0,
                `total_wins` INT DEFAULT 0,
                `role` ENUM('user', 'admin') DEFAULT 'user',
                `is_suspended` BOOLEAN DEFAULT FALSE,
                `suspension_until` TIMESTAMP NULL DEFAULT NULL,
                `suspension_reason` TEXT DEFAULT NULL,
                INDEX `idx_last_activity` (`last_activity`),
                INDEX `idx_username` (`username`),
                INDEX `idx_role` (`role`),
                INDEX `idx_is_suspended` (`is_suspended`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Table des parties avec mode solo et gagnant
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `games` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(100) NOT NULL,
                `status` ENUM('waiting', 'playing', 'finished') DEFAULT 'waiting',
                `game_mode` ENUM('multiplayer', 'solo') DEFAULT 'multiplayer',
                `current_player_id` INT DEFAULT NULL,
                `current_round` INT DEFAULT 1,
                `max_rounds` INT DEFAULT 13,
                `winner_id` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `finished_at` TIMESTAMP NULL DEFAULT NULL,
                INDEX `idx_status` (`status`),
                INDEX `idx_game_mode` (`game_mode`),
                INDEX `idx_created_at` (`created_at`),
                INDEX `idx_winner_id` (`winner_id`),
                FOREIGN KEY (`current_player_id`) REFERENCES `players`(`id`) ON DELETE SET NULL,
                FOREIGN KEY (`winner_id`) REFERENCES `players`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Table des joueurs dans les parties avec score final et classement
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `game_players` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `game_id` INT NOT NULL,
                `player_id` INT NOT NULL,
                `player_order` INT NOT NULL,
                `final_score` INT DEFAULT 0,
                `rank` INT DEFAULT NULL,
                `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `unique_game_player` (`game_id`, `player_id`),
                INDEX `idx_game_id` (`game_id`),
                INDEX `idx_player_id` (`player_id`),
                INDEX `idx_rank` (`rank`),
                FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
                FOREIGN KEY (`player_id`) REFERENCES `players`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Table des scores
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `scores` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `game_id` INT NOT NULL,
                `player_id` INT NOT NULL,
                `category` VARCHAR(20) NOT NULL,
                `score` INT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `unique_game_player_category` (`game_id`, `player_id`, `category`),
                INDEX `idx_game_id` (`game_id`),
                INDEX `idx_player_id` (`player_id`),
                FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
                FOREIGN KEY (`player_id`) REFERENCES `players`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Table de l'état actuel des dés
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `dice_state` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `game_id` INT NOT NULL,
                `player_id` INT NOT NULL,
                `dice_values` VARCHAR(50) NOT NULL,
                `dice_locked` VARCHAR(50) NOT NULL,
                `rolls_left` INT DEFAULT 3,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `unique_game_player_dice` (`game_id`, `player_id`),
                INDEX `idx_game_id` (`game_id`),
                INDEX `idx_player_id` (`player_id`),
                FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
                FOREIGN KEY (`player_id`) REFERENCES `players`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
    } else {
        // ============================================================
        // INITIALISATION SQLITE
        // ============================================================
        
        $pdo = getDbConnection();
        
        // Table des joueurs
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS players (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                email TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
                total_games INTEGER DEFAULT 0,
                total_wins INTEGER DEFAULT 0,
                role TEXT DEFAULT 'user' CHECK(role IN ('user', 'admin')),
                is_suspended INTEGER DEFAULT 0,
                suspension_until TEXT DEFAULT NULL,
                suspension_reason TEXT DEFAULT NULL
            )
        ");
        
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_players_username ON players(username)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_players_last_activity ON players(last_activity)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_players_role ON players(role)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_players_suspended ON players(is_suspended)");
        
        // Table des parties
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS games (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                status TEXT DEFAULT 'waiting' CHECK(status IN ('waiting', 'playing', 'finished')),
                game_mode TEXT DEFAULT 'multiplayer' CHECK(game_mode IN ('multiplayer', 'solo')),
                current_player_id INTEGER DEFAULT NULL,
                current_round INTEGER DEFAULT 1,
                max_rounds INTEGER DEFAULT 13,
                winner_id INTEGER DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                finished_at DATETIME DEFAULT NULL,
                FOREIGN KEY (current_player_id) REFERENCES players(id) ON DELETE SET NULL,
                FOREIGN KEY (winner_id) REFERENCES players(id) ON DELETE SET NULL
            )
        ");
        
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_games_status ON games(status)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_games_mode ON games(game_mode)");
        
        // Table des joueurs dans les parties
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS game_players (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                game_id INTEGER NOT NULL,
                player_id INTEGER NOT NULL,
                player_order INTEGER NOT NULL,
                final_score INTEGER DEFAULT 0,
                rank INTEGER DEFAULT NULL,
                joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(game_id, player_id),
                FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
                FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
            )
        ");
        
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_game_players_game ON game_players(game_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_game_players_player ON game_players(player_id)");
        
        // Table des scores
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS scores (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                game_id INTEGER NOT NULL,
                player_id INTEGER NOT NULL,
                category TEXT NOT NULL,
                score INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(game_id, player_id, category),
                FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
                FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
            )
        ");
        
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_scores_game ON scores(game_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_scores_player ON scores(player_id)");
        
        // Table de l'état des dés
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS dice_state (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                game_id INTEGER NOT NULL,
                player_id INTEGER NOT NULL,
                dice_values TEXT NOT NULL,
                dice_locked TEXT NOT NULL,
                rolls_left INTEGER DEFAULT 3,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(game_id, player_id),
                FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
                FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
            )
        ");
        
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_dice_state_game ON dice_state(game_id)");
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Base de données initialisée avec succès',
        'db_type' => DB_TYPE,
        'db_info' => DB_TYPE === 'mysql' ? 'MySQL/MariaDB - ' . DB_NAME : 'SQLite - ' . SQLITE_DB_PATH,
        'tables' => [
            'players (avec authentification)',
            'games (avec mode solo et historique)',
            'game_players (avec scores finaux)',
            'scores',
            'dice_state'
        ],
        'features' => [
            'Authentification par mot de passe',
            'Mode solo',
            'Historique des parties',
            'Statistiques des joueurs'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors de l\'initialisation de la base de données',
        'db_type' => DB_TYPE,
        'message' => $e->getMessage(),
        'help' => DB_TYPE === 'mysql' ? [
            'Vérifiez que MySQL/MariaDB est démarré',
            'Vérifiez les identifiants dans includes/config.php',
            'Ou changez DB_TYPE à "sqlite" dans config.php'
        ] : [
            'Vérifiez que le répertoire est accessible en écriture',
            'Vérifiez le chemin : ' . SQLITE_DB_PATH
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

