<?php
/**
 * API d'administration
 * Accessible uniquement aux administrateurs
 */

require_once '../includes/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();

/**
 * Vérifier si l'utilisateur est administrateur
 */
function isAdmin($playerId, $pdo) {
    $stmt = $pdo->prepare("SELECT role FROM players WHERE id = ?");
    $stmt->execute([$playerId]);
    $player = $stmt->fetch();
    return $player && $player['role'] === 'admin';
}

/**
 * Vérifier l'authentification admin
 */
function checkAdminAuth($data, $pdo) {
    if (!isset($data['admin_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentification requise']);
        exit;
    }
    
    if (!isAdmin($data['admin_id'], $pdo)) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès refusé - Droits administrateur requis']);
        exit;
    }
}

switch ($method) {
    case 'GET':
        // Récupérer des données d'administration
        $action = $_GET['action'] ?? '';
        $adminId = $_GET['admin_id'] ?? null;
        
        if (!$adminId || !isAdmin($adminId, $pdo)) {
            http_response_code(403);
            echo json_encode(['error' => 'Accès refusé']);
            exit;
        }
        
        switch ($action) {
            case 'users':
                // Liste de tous les utilisateurs
                $search = $_GET['search'] ?? '';
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
                $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
                
                $query = "
                    SELECT 
                        id, username, email, role, 
                        created_at, last_activity, 
                        total_games, total_wins
                    FROM players
                    WHERE username LIKE ?
                    ORDER BY created_at DESC
                    LIMIT ? OFFSET ?
                ";
                
                $stmt = $pdo->prepare($query);
                $stmt->execute(['%' . $search . '%', $limit, $offset]);
                $users = $stmt->fetchAll();
                
                // Compter le total
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM players WHERE username LIKE ?");
                $stmt->execute(['%' . $search . '%']);
                $total = $stmt->fetch()['total'];
                
                echo json_encode([
                    'success' => true,
                    'users' => $users,
                    'total' => $total
                ]);
                break;
                
            case 'games':
                // Liste de toutes les parties
                $status = $_GET['status'] ?? 'all';
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
                $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
                
                $query = "
                    SELECT 
                        g.id, g.name, g.status, g.game_mode,
                        g.current_round, g.max_rounds,
                        g.created_at, g.finished_at,
                        (SELECT COUNT(*) FROM game_players WHERE game_id = g.id) as player_count,
                        (SELECT username FROM players WHERE id = g.winner_id) as winner_username
                    FROM games g
                    " . ($status !== 'all' ? "WHERE g.status = ?" : "") . "
                    ORDER BY g.created_at DESC
                    LIMIT ? OFFSET ?
                ";
                
                $params = $status !== 'all' ? [$status, $limit, $offset] : [$limit, $offset];
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $games = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'games' => $games
                ]);
                break;
                
            case 'game_details':
                // Détails d'une partie spécifique
                if (!isset($_GET['game_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'game_id requis']);
                    exit;
                }
                
                $gameId = $_GET['game_id'];
                
                // Informations de la partie
                $stmt = $pdo->prepare("
                    SELECT 
                        g.*,
                        (SELECT username FROM players WHERE id = g.winner_id) as winner_username
                    FROM games g
                    WHERE g.id = ?
                ");
                $stmt->execute([$gameId]);
                $game = $stmt->fetch();
                
                if (!$game) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Partie non trouvée']);
                    exit;
                }
                
                // Joueurs de la partie
                $stmt = $pdo->prepare("
                    SELECT 
                        gp.*, p.username
                    FROM game_players gp
                    JOIN players p ON gp.player_id = p.id
                    WHERE gp.game_id = ?
                    ORDER BY gp.player_order
                ");
                $stmt->execute([$gameId]);
                $game['players'] = $stmt->fetchAll();
                
                // Scores
                $stmt = $pdo->prepare("
                    SELECT 
                        s.*, p.username
                    FROM scores s
                    JOIN players p ON s.player_id = p.id
                    WHERE s.game_id = ?
                    ORDER BY s.player_id, s.category
                ");
                $stmt->execute([$gameId]);
                $game['scores'] = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'game' => $game
                ]);
                break;
                
            case 'stats':
                // Statistiques globales
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM players");
                $totalUsers = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM games");
                $totalGames = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM games WHERE status = 'playing'");
                $activeGames = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM games WHERE status = 'finished'");
                $finishedGames = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM players WHERE role = 'admin'");
                $totalAdmins = $stmt->fetch()['total'];
                
                echo json_encode([
                    'success' => true,
                    'stats' => [
                        'total_users' => $totalUsers,
                        'total_games' => $totalGames,
                        'active_games' => $activeGames,
                        'finished_games' => $finishedGames,
                        'total_admins' => $totalAdmins
                    ]
                ]);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Action invalide']);
                break;
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        checkAdminAuth($data, $pdo);
        
        $action = $data['action'] ?? '';
        
        switch ($action) {
            case 'reset_password':
                // Réinitialiser le mot de passe d'un utilisateur
                if (!isset($data['user_id']) || !isset($data['new_password'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'user_id et new_password requis']);
                    exit;
                }
                
                $userId = $data['user_id'];
                $newPassword = $data['new_password'];
                
                if (strlen($newPassword) < 6) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Le mot de passe doit contenir au moins 6 caractères']);
                    exit;
                }
                
                $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                
                $stmt = $pdo->prepare("UPDATE players SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Mot de passe réinitialisé avec succès'
                ]);
                break;
                
            case 'promote_admin':
                // Promouvoir un utilisateur en administrateur
                if (!isset($data['user_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'user_id requis']);
                    exit;
                }
                
                $stmt = $pdo->prepare("UPDATE players SET role = 'admin' WHERE id = ?");
                $stmt->execute([$data['user_id']]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Utilisateur promu administrateur'
                ]);
                break;
                
            case 'demote_admin':
                // Rétrograder un administrateur en utilisateur
                if (!isset($data['user_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'user_id requis']);
                    exit;
                }
                
                // Vérifier qu'il reste au moins un admin
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM players WHERE role = 'admin'");
                $adminCount = $stmt->fetch()['total'];
                
                if ($adminCount <= 1) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Impossible de rétrograder le dernier administrateur']);
                    exit;
                }
                
                $stmt = $pdo->prepare("UPDATE players SET role = 'user' WHERE id = ?");
                $stmt->execute([$data['user_id']]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Administrateur rétrogradé en utilisateur'
                ]);
                break;
                
            case 'suspend_user':
                // Suspendre un compte utilisateur
                if (!isset($data['user_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'user_id requis']);
                    exit;
                }
                
                $userId = $data['user_id'];
                $reason = $data['reason'] ?? 'Aucune raison spécifiée';
                $duration = $data['duration'] ?? null; // en jours, null = permanent
                
                $suspensionUntil = null;
                if ($duration !== null && $duration > 0) {
                    $suspensionUntil = date('Y-m-d H:i:s', strtotime("+{$duration} days"));
                }
                
                $stmt = $pdo->prepare("
                    UPDATE players 
                    SET is_suspended = 1, 
                        suspension_until = ?, 
                        suspension_reason = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$suspensionUntil, $reason, $userId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Compte suspendu avec succès',
                    'suspension_until' => $suspensionUntil
                ]);
                break;
                
            case 'unsuspend_user':
                // Réactiver un compte suspendu
                if (!isset($data['user_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'user_id requis']);
                    exit;
                }
                
                $stmt = $pdo->prepare("
                    UPDATE players 
                    SET is_suspended = 0, 
                        suspension_until = NULL, 
                        suspension_reason = NULL 
                    WHERE id = ?
                ");
                $stmt->execute([$data['user_id']]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Compte réactivé avec succès'
                ]);
                break;
                
            case 'update_score':
                // Rectifier un score dans une partie
                if (!isset($data['score_id']) || !isset($data['new_score'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'score_id et new_score requis']);
                    exit;
                }
                
                $scoreId = $data['score_id'];
                $newScore = intval($data['new_score']);
                
                // Mettre à jour le score
                $stmt = $pdo->prepare("UPDATE scores SET score = ? WHERE id = ?");
                $stmt->execute([$newScore, $scoreId]);
                
                // Recalculer les scores finaux de la partie
                $stmt = $pdo->prepare("SELECT game_id, player_id FROM scores WHERE id = ?");
                $stmt->execute([$scoreId]);
                $scoreInfo = $stmt->fetch();
                
                if ($scoreInfo) {
                    // Recalculer le score total du joueur
                    $stmt = $pdo->prepare("
                        SELECT SUM(score) as total 
                        FROM scores 
                        WHERE game_id = ? AND player_id = ?
                    ");
                    $stmt->execute([$scoreInfo['game_id'], $scoreInfo['player_id']]);
                    $totalScore = $stmt->fetch()['total'] ?? 0;
                    
                    // Mettre à jour le score final
                    $stmt = $pdo->prepare("
                        UPDATE game_players 
                        SET final_score = ? 
                        WHERE game_id = ? AND player_id = ?
                    ");
                    $stmt->execute([$totalScore, $scoreInfo['game_id'], $scoreInfo['player_id']]);
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Score mis à jour avec succès'
                ]);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Action invalide']);
                break;
        }
        break;
        
    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        checkAdminAuth($data, $pdo);
        
        $action = $data['action'] ?? '';
        
        switch ($action) {
            case 'delete_user':
                // Supprimer un utilisateur
                if (!isset($data['user_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'user_id requis']);
                    exit;
                }
                
                // Ne pas supprimer soi-même
                if ($data['user_id'] == $data['admin_id']) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Vous ne pouvez pas supprimer votre propre compte']);
                    exit;
                }
                
                $stmt = $pdo->prepare("DELETE FROM players WHERE id = ?");
                $stmt->execute([$data['user_id']]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Utilisateur supprimé'
                ]);
                break;
                
            case 'delete_game':
                // Supprimer une partie
                if (!isset($data['game_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'game_id requis']);
                    exit;
                }
                
                $stmt = $pdo->prepare("DELETE FROM games WHERE id = ?");
                $stmt->execute([$data['game_id']]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Partie supprimée'
                ]);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Action invalide']);
                break;
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        break;
}

