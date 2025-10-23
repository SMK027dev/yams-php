<?php
/**
 * Configuration de la base de données pour l'application Yams Multijoueur
 * Supporte MySQL/MariaDB et SQLite
 */

// ============================================================
// CONFIGURATION - Choisissez votre type de base de données
// ============================================================

// Type de base de données : 'mysql' ou 'sqlite'
define('DB_TYPE', 'mysql');  // Changez en 'mysql' pour utiliser MySQL/MariaDB

// Configuration MySQL/MariaDB (utilisée si DB_TYPE = 'mysql')
define('DB_HOST', 'localhost');           // Adresse du serveur MySQL
define('DB_NAME', 'yams_game');           // Nom de la base de données
define('DB_USER', 'root');                // Nom d'utilisateur MySQL
define('DB_PASS', '');                    // Mot de passe MySQL
define('DB_PORT', '3306');                // Port MySQL (3306 par défaut)
define('DB_CHARSET', 'utf8mb4');          // Encodage des caractères

// Configuration SQLite (utilisée si DB_TYPE = 'sqlite')
define('SQLITE_DB_PATH', __DIR__ . '/../yams_game.db');

// ============================================================
// CONFIGURATION GÉNÉRALE
// ============================================================

// Fuseau horaire
date_default_timezone_set('UTC');

// Gestion des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 0);  // Désactivé pour éviter d'interférer avec JSON
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../error.log');

// Headers CORS pour les requêtes AJAX
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Gérer les requêtes OPTIONS (preflight CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Connexion à la base de données (MySQL ou SQLite)
 * @return PDO Instance PDO connectée à la base de données
 */
function getDbConnection() {
    try {
        if (DB_TYPE === 'mysql') {
            // Connexion MySQL/MariaDB
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            return new PDO($dsn, DB_USER, DB_PASS, $options);
        } else {
            // Connexion SQLite
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ];
            $pdo = new PDO('sqlite:' . SQLITE_DB_PATH, null, null, $options);
            
            // Activer les clés étrangères pour SQLite
            $pdo->exec('PRAGMA foreign_keys = ON');
            
            return $pdo;
        }
    } catch (PDOException $e) {
        // Logger l'erreur
        error_log('DB Connection Error: ' . $e->getMessage());
        
        http_response_code(500);
        
        $errorMessage = [
            'success' => false,
            'error' => 'Erreur de connexion à la base de données',
            'db_type' => DB_TYPE
        ];
        
        if (DB_TYPE === 'mysql') {
            $errorMessage['message'] = $e->getMessage();
            $errorMessage['details'] = 'Vérifiez que MySQL est démarré et que les paramètres dans includes/config.php sont corrects';
            $errorMessage['help'] = [
                'Vérifiez que MySQL/MariaDB est démarré',
                'Vérifiez DB_HOST, DB_USER, DB_PASS dans config.php',
                'Exécutez includes/init_db.php pour créer la base de données',
                'Ou changez DB_TYPE à "sqlite" pour utiliser SQLite'
            ];
        } else {
            $errorMessage['message'] = $e->getMessage();
            $errorMessage['details'] = 'Vérifiez que le répertoire est accessible en écriture';
            $errorMessage['db_path'] = SQLITE_DB_PATH;
            $errorMessage['help'] = [
                'Vérifiez que le répertoire est accessible en écriture',
                'Exécutez includes/init_db.php pour créer la base de données SQLite',
                'Ou changez DB_TYPE à "mysql" pour utiliser MySQL/MariaDB'
            ];
        }
        
        echo json_encode($errorMessage, JSON_PRETTY_PRINT);
        exit;
    }
}

