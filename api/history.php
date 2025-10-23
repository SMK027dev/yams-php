<?php
/**
 * API de gestion de l'historique des parties
 */

require_once '../includes/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();

switch ($method) {
    case 'GET':
        if (!isset($_GET['player_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'player_id requis']);
            exit;
        }
        
        $playerId = $_GET['player_id'];
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        
        // Récupérer l'historique des parties du joueur
        $stmt = $pdo->prepare("
            SELECT 
                g.id,
                g.name,
                g.game_mode,
                g.status,
                g.winner_id,
                g.created_at,
                g.finished_at,
                gp.final_score,
                gp.rank,
                (SELECT COUNT(*) FROM game_players WHERE game_id = g.id) as total_players,
                (SELECT username FROM players WHERE id = g.winner_id) as winner_username
            FROM games g
            INNER JOIN game_players gp ON g.id = gp.game_id
            WHERE gp.player_id = ? AND g.status = 'finished'
            ORDER BY g.finished_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$playerId, $limit, $offset]);
        $games = $stmt->fetchAll();
        
        // Compter le total de parties
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM games g
            INNER JOIN game_players gp ON g.id = gp.game_id
            WHERE gp.player_id = ? AND g.status = 'finished'
        ");
        $stmt->execute([$playerId]);
        $total = $stmt->fetch()['total'];
        
        echo json_encode([
            'success' => true,
            'games' => $games,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset
        ]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        break;
}

