<?php
/**
 * Fichier de test pour vérifier la configuration de l'API
 */

// Désactiver l'affichage des erreurs
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Headers JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    // Test 1 : Vérifier que PHP fonctionne
    $tests = [
        'php_version' => PHP_VERSION,
        'php_ok' => version_compare(PHP_VERSION, '7.4.0', '>='),
    ];
    
    // Test 2 : Vérifier les extensions
    $tests['pdo_available'] = extension_loaded('pdo');
    $tests['pdo_mysql_available'] = extension_loaded('pdo_mysql');
    
    // Test 3 : Vérifier la connexion à la base de données
    require_once '../includes/config.php';
    
    try {
        $pdo = getDbConnection();
        $tests['db_connection'] = 'OK';
        
        // Vérifier que les tables existent
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $tests['tables_found'] = $tables;
        $tests['tables_count'] = count($tables);
        
        // Vérifier la table players
        if (in_array('players', $tables)) {
            $stmt = $pdo->query("DESCRIBE players");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $tests['players_columns'] = $columns;
            $tests['password_column_exists'] = in_array('password', $columns);
        } else {
            $tests['error'] = 'Table players non trouvée - exécutez includes/init_db.php';
        }
        
    } catch (Exception $e) {
        $tests['db_connection'] = 'ERREUR';
        $tests['db_error'] = $e->getMessage();
    }
    
    // Test 4 : Vérifier les permissions d'écriture
    $tests['writable'] = is_writable(__DIR__ . '/..');
    
    echo json_encode([
        'success' => true,
        'message' => 'Tests de configuration',
        'tests' => $tests
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

