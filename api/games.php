<?php
/**
 * API de gestion des parties
 */

require_once '../includes/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();

switch ($method) {
    case 'POST':
        // Créer une nouvelle partie
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['name']) || empty(trim($data['name']))) {
            http_response_code(400);
            echo json_encode(['error' => 'Le nom de la partie est requis']);
            exit;
        }

        if (!isset($data['player_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'L\'ID du joueur est requis']);
            exit;
        }

        $playerId = $data['player_id'];

        // Vérification de suspension
        $stmt = $pdo->prepare("SELECT is_suspended, suspension_until, suspension_reason FROM players WHERE id = ?");
        $stmt->execute([$playerId]);
        $player = $stmt->fetch();

        if ($player && $player['is_suspended']) {
            $now = time();
            $suspensionUntil = $player['suspension_until'] ? strtotime($player['suspension_until']) : null;

            // Si suspension permanente OU suspension temporaire non expirée
            if (!$suspensionUntil || $suspensionUntil > $now) {
                $message = 'Votre compte a été suspendu. Vous ne pouvez pas créer de partie.';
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
                    'suspended' => true
                ]);
                exit;
            }
        }

        $name = trim($data['name']);
        $gameMode = isset($data['game_mode']) ? $data['game_mode'] : 'multiplayer';

        // Valider le mode de jeu
        if (!in_array($gameMode, ['multiplayer', 'solo'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Mode de jeu invalide']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Créer la partie
            $stmt = $pdo->prepare("INSERT INTO games (name, status, game_mode) VALUES (?, 'waiting', ?)");
            $stmt->execute([$name, $gameMode]);
            $gameId = $pdo->lastInsertId();

            // Ajouter le créateur comme premier joueur
            $stmt = $pdo->prepare("INSERT INTO game_players (game_id, player_id, player_order) VALUES (?, ?, 1)");
            $stmt->execute([$gameId, $playerId]);

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'game' => [
                    'id' => $gameId,
                    'name' => $name,
                    'status' => 'waiting',
                    'game_mode' => $gameMode
                ]
            ]);

            // Si mode solo, démarrer automatiquement
            if ($gameMode === 'solo') {
                $stmt = $pdo->prepare("
                    UPDATE games 
                    SET status = 'playing', current_player_id = ?, current_round = 1 
                    WHERE id = ?
                ");
                $stmt->execute([$playerId, $gameId]);
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la création de la partie']);
        }
        break;

    case 'GET':
        if (isset($_GET['id'])) {
            // Récupérer une partie spécifique avec ses joueurs
            $stmt = $pdo->prepare("
                SELECT g.*, 
                       GROUP_CONCAT(
                           CONCAT(p.id, ':', p.username, ':', gp.player_order) 
                           ORDER BY gp.player_order 
                           SEPARATOR ','
                       ) as players
                FROM games g
                LEFT JOIN game_players gp ON g.id = gp.game_id
                LEFT JOIN players p ON gp.player_id = p.id
                WHERE g.id = ?
                GROUP BY g.id
            ");
            $stmt->execute([$_GET['id']]);
            $game = $stmt->fetch();

            if ($game) {
                // Parser les joueurs
                $players = [];
                if ($game['players']) {
                    foreach (explode(',', $game['players']) as $playerStr) {
                        list($id, $username, $order) = explode(':', $playerStr);
                        $players[] = [
                            'id' => (int)$id,
                            'username' => $username,
                            'order' => (int)$order
                        ];
                    }
                }
                $game['players'] = $players;

                echo json_encode(['success' => true, 'game' => $game]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Partie non trouvée']);
            }
        } elseif (isset($_GET['action']) && $_GET['action'] === 'current_game' && isset($_GET['player_id'])) {
            // Récupérer la partie en cours du joueur
            $playerId = $_GET['player_id'];

            $stmt = $pdo->prepare("
                SELECT g.id, g.name, g.status, g.game_mode
                FROM games g
                JOIN game_players gp ON g.id = gp.game_id
                WHERE gp.player_id = ? AND g.status = 'playing'
                ORDER BY g.updated_at DESC
                LIMIT 1
            ");
            $stmt->execute([$playerId]);
            $game = $stmt->fetch();

            if ($game) {
                echo json_encode(['success' => true, 'game' => $game]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Aucune partie en cours trouvée']);
            }
        } else {
            // Récupérer toutes les parties disponibles
            $stmt = $pdo->query("
                SELECT g.*, COUNT(gp.player_id) as player_count
                FROM games g
                LEFT JOIN game_players gp ON g.id = gp.game_id
                WHERE g.status IN ('waiting', 'playing')
                GROUP BY g.id
                ORDER BY g.created_at DESC
            ");
            $games = $stmt->fetchAll();

            echo json_encode(['success' => true, 'games' => $games]);
        }
        break;

    case 'PUT':
        // Rejoindre une partie ou démarrer une partie
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['game_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'L\'ID de la partie est requis']);
            exit;
        }

        $gameId = $data['game_id'];

        if (isset($data["action"]) && $data["action"] === "join") {
            // Rejoindre une partie
            if (!isset($data["player_id"])) {
                http_response_code(400);
                echo json_encode(["error" => "L'ID du joueur est requis"]);
                exit;
            }

            $playerId = $data["player_id"];

            // Vérification de suspension
            $stmt = $pdo->prepare("SELECT is_suspended, suspension_until, suspension_reason FROM players WHERE id = ?");
            $stmt->execute([$playerId]);
            $player = $stmt->fetch();

            if ($player && $player["is_suspended"]) {
                $now = time();
                $suspensionUntil = $player["suspension_until"] ? strtotime($player["suspension_until"]) : null;

                if (!$suspensionUntil || $suspensionUntil > $now) {
                    $message = 'Votre compte a été suspendu. Vous ne pouvez pas rejoindre de partie.';
                    if ($player["suspension_reason"]) {
                        $message .= '\n\nRaison: ' . $player["suspension_reason"];
                    }
                    if ($suspensionUntil) {
                        $message .= '\n\nExpiration: ' . date('d/m/Y à H:i', $suspensionUntil);
                    } else {
                        $message .= '\n\nSuspension permanente.';
                    }
                    http_response_code(403);
                    echo json_encode([
                        "error" => $message,
                        "suspended" => true
                    ]);
                    exit;
                }
            }


            try {
                // Vérifier que la partie est en attente
                $stmt = $pdo->prepare("SELECT status FROM games WHERE id = ?");
                $stmt->execute([$gameId]);
                $game = $stmt->fetch();

                if (!$game) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Partie non trouvée']);
                    exit;
                }

                if ($game['status'] !== 'waiting') {
                    http_response_code(400);
                    echo json_encode(['error' => 'Cette partie a déjà commencé']);
                    exit;
                }

                // Compter les joueurs actuels
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM game_players WHERE game_id = ?");
                $stmt->execute([$gameId]);
                $count = $stmt->fetch()['count'];

                if ($count >= 6) {
                    http_response_code(400);
                    echo json_encode(['error' => 'La partie est complète (maximum 6 joueurs)']);
                    exit;
                }

                // Ajouter le joueur
                $stmt = $pdo->prepare("INSERT INTO game_players (game_id, player_id, player_order) VALUES (?, ?, ?)");
                $stmt->execute([$gameId, $playerId, $count + 1]);

                echo json_encode(['success' => true, 'message' => 'Vous avez rejoint la partie']);
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    http_response_code(409);
                    echo json_encode(['error' => 'Vous êtes déjà dans cette partie']);
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => 'Erreur lors de la jonction à la partie']);
                }
            }
        } elseif (isset($data['action']) && $data['action'] === 'start') {
            // Démarrer une partie
            try {
                // Vérifier qu'il y a au moins 2 joueurs
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM game_players WHERE game_id = ?");
                $stmt->execute([$gameId]);
                $count = $stmt->fetch()['count'];

                if ($count < 2) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Il faut au moins 2 joueurs pour démarrer']);
                    exit;
                }

                // Récupérer le premier joueur
                $stmt = $pdo->prepare("
                    SELECT player_id 
                    FROM game_players 
                    WHERE game_id = ? 
                    ORDER BY player_order 
                    LIMIT 1
                ");
                $stmt->execute([$gameId]);
                $firstPlayer = $stmt->fetch()['player_id'];

                // Démarrer la partie
                $stmt = $pdo->prepare("
                    UPDATE games 
                    SET status = 'playing', current_player_id = ?, current_round = 1 
                    WHERE id = ?
                ");
                $stmt->execute([$firstPlayer, $gameId]);

                echo json_encode(['success' => true, 'message' => 'La partie a commencé']);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Erreur lors du démarrage de la partie']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Action non reconnue']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        break;
}

