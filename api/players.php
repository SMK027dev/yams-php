<?php
/**
 * API de gestion des joueurs avec authentification
 */

require_once '../includes/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();

switch ($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $action = $data['action'] ?? 'register';
        
        if ($action === 'register') {
            // Créer un nouveau joueur
            if (!isset($data['username']) || empty(trim($data['username']))) {
                http_response_code(400);
                echo json_encode(['error' => 'Le nom d\'utilisateur est requis']);
                exit;
            }
            
            if (!isset($data['password']) || empty(trim($data['password']))) {
                http_response_code(400);
                echo json_encode(['error' => 'Le mot de passe est requis']);
                exit;
            }
            
            $username = trim($data['username']);
            $password = trim($data['password']);
            $email = isset($data['email']) ? trim($data['email']) : null;
            
            // Validation du mot de passe
            if (strlen($password) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'Le mot de passe doit contenir au moins 6 caractères']);
                exit;
            }
            
            // Hasher le mot de passe
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            
            try {
                $stmt = $pdo->prepare("INSERT INTO players (username, password, email) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hashedPassword, $email]);
                
                $playerId = $pdo->lastInsertId();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Compte créé avec succès',
                    'player' => [
                        'id' => $playerId,
                        'username' => $username,
                        'email' => $email
                    ]
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    http_response_code(409);
                    echo json_encode(['error' => 'Ce nom d\'utilisateur existe déjà']);
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => 'Erreur lors de la création du joueur']);
                }
            }
            
        } elseif ($action === 'login') {
            // Connexion d'un joueur
            if (!isset($data['username']) || empty(trim($data['username']))) {
                http_response_code(400);
                echo json_encode(['error' => 'Le nom d\'utilisateur est requis']);
                exit;
            }
            
            if (!isset($data['password']) || empty(trim($data['password']))) {
                http_response_code(400);
                echo json_encode(['error' => 'Le mot de passe est requis']);
                exit;
            }
            
            $username = trim($data['username']);
            $password = trim($data['password']);
            
            try {
                $stmt = $pdo->prepare("SELECT id, username, password, email, total_games, total_wins, role FROM players WHERE username = ?");
                $stmt->execute([$username]);
                $player = $stmt->fetch();
                
                if (!$player) {
                    http_response_code(401);
                    echo json_encode(['error' => 'Nom d\'utilisateur ou mot de passe incorrect']);
                    exit;
                }
                
                // Vérifier le mot de passe
                if (!password_verify($password, $player['password'])) {
                    http_response_code(401);
                    echo json_encode(['error' => 'Nom d\'utilisateur ou mot de passe incorrect']);
                    exit;
                }
                
                // Vérifier si le compte est suspendu
                if ($player['is_suspended']) {
                    $now = time();
                    $suspensionUntil = $player['suspension_until'] ? strtotime($player['suspension_until']) : null;
                    
                    // Si suspension permanente OU suspension temporaire non expirée
                    if (!$suspensionUntil || $suspensionUntil > $now) {
                        $message = 'Votre compte a été suspendu.';
                        if ($player['suspension_reason']) {
                            $message .= '\n\nRaison: ' . $player['suspension_reason'];
                        }
                        if ($suspensionUntil) {
                            $message .= '\n\nExpiration: ' . date('d/m/Y à H:i', $suspensionUntil);
                        } else {
                            $message .= '\n\nSuspension permanente.';
                        }
                        http_response_code(403);
                        echo json_encode([
                            'error' => $message,
                            'suspended' => true,
                            'suspension_until' => $suspensionUntil ? date('Y-m-d H:i:s', $suspensionUntil) : null
                        ]);
                        exit;
                    } else {
                        // Suspension expirée, réactiver le compte
                        $stmt = $pdo->prepare("UPDATE players SET is_suspended = 0, suspension_until = NULL, suspension_reason = NULL WHERE id = ?");
                        $stmt->execute([$player['id']]);
                    }
                }
                
                // Mettre à jour la dernière activité
                $stmt = $pdo->prepare("UPDATE players SET last_activity = NOW() WHERE id = ?");
                $stmt->execute([$player['id']]);
                
                // Ne pas renvoyer le mot de passe
                unset($player['password']);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Connexion réussie',
                    'player' => $player
                ]);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Erreur lors de la connexion']);
            }
        }
        break;
        
    case 'GET':
        // Récupérer la liste des joueurs ou un joueur spécifique
        if (isset($_GET['id'])) {
            // Récupérer un joueur spécifique
            $stmt = $pdo->prepare("SELECT id, username, email, created_at, total_games, total_wins FROM players WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $player = $stmt->fetch();
            
            if ($player) {
                echo json_encode(['success' => true, 'player' => $player]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Joueur non trouvé']);
            }
        } elseif (isset($_GET['action']) && $_GET['action'] === 'stats' && isset($_GET['player_id'])) {
            // Récupérer les statistiques d'un joueur
            $playerId = $_GET['player_id'];
            
            $stmt = $pdo->prepare("
                SELECT 
                    p.id,
                    p.username,
                    p.role,
                    p.total_games,
                    p.total_wins,
                    ROUND((p.total_wins / NULLIF(p.total_games, 0)) * 100, 2) as win_rate,
                    (SELECT AVG(gp.final_score) FROM game_players gp WHERE gp.player_id = p.id) as avg_score,
                    (SELECT MAX(gp.final_score) FROM game_players gp WHERE gp.player_id = p.id) as best_score
                FROM players p
                WHERE p.id = ?
            ");
            $stmt->execute([$playerId]);
            $stats = $stmt->fetch();
            
            if ($stats) {
                echo json_encode(['success' => true, 'stats' => $stats]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Joueur non trouvé']);
            }
        } else {
            // Récupérer tous les joueurs actifs (dernière activité < 1h)
            $stmt = $pdo->query("
                SELECT id, username, last_activity, total_games, total_wins
                FROM players 
                WHERE last_activity > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY last_activity DESC
            ");
            $players = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'players' => $players]);
        }
        break;
        
    case 'PUT':
        // Mettre à jour l'activité d'un joueur
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'L\'ID du joueur est requis']);
            exit;
        }
        
        $stmt = $pdo->prepare("UPDATE players SET last_activity = NOW() WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        break;
}

