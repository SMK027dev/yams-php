<?php
/**
 * API de gestion du gameplay (lancer de dés, scores)
 */

require_once '../includes/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();

// Catégories de score du Yams
$CATEGORIES = [
    'ones' => 'As',
    'twos' => 'Deux',
    'threes' => 'Trois',
    'fours' => 'Quatre',
    'fives' => 'Cinq',
    'sixes' => 'Six',
    'three_of_kind' => 'Brelan',
    'four_of_kind' => 'Carré',
    'full_house' => 'Full',
    'small_straight' => 'Petite Suite',
    'large_straight' => 'Grande Suite',
    'yams' => 'Yams',
    'chance' => 'Chance'
];

switch ($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $action = $data['action'] ?? '';
        
        if ($action === 'roll') {
            // Lancer les dés
            if (!isset($data['game_id']) || !isset($data['player_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'game_id et player_id requis']);
                exit;
            }
            
            $gameId = $data['game_id'];
            $playerId = $data['player_id'];
            $lockedDice = $data['locked_dice'] ?? [false, false, false, false, false];
            
            // Vérifier que c'est le tour du joueur
            $stmt = $pdo->prepare("SELECT current_player_id, status FROM games WHERE id = ?");
            $stmt->execute([$gameId]);
            $game = $stmt->fetch();
            
            if (!$game || $game['status'] !== 'playing') {
                http_response_code(400);
                echo json_encode(['error' => 'Partie non valide']);
                exit;
            }
            
            if ($game['current_player_id'] != $playerId) {
                http_response_code(403);
                echo json_encode(['error' => 'Ce n\'est pas votre tour']);
                exit;
            }
            
            // Récupérer l'état actuel des dés
            $stmt = $pdo->prepare("SELECT * FROM dice_state WHERE game_id = ? AND player_id = ?");
            $stmt->execute([$gameId, $playerId]);
            $diceState = $stmt->fetch();
            
            if ($diceState && $diceState['rolls_left'] <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Vous n\'avez plus de lancers disponibles']);
                exit;
            }
            
            // Générer les nouveaux dés
            $currentDice = $diceState ? json_decode($diceState['dice_values'], true) : [0, 0, 0, 0, 0];
            $newDice = [];
            
            for ($i = 0; $i < 5; $i++) {
                if ($lockedDice[$i]) {
                    $newDice[] = $currentDice[$i];
                } else {
                    $newDice[] = rand(1, 6);
                }
            }
            
            $rollsLeft = $diceState ? $diceState['rolls_left'] - 1 : 2;
            
            // Sauvegarder l'état
            if ($diceState) {
                $stmt = $pdo->prepare("
                    UPDATE dice_state 
                    SET dice_values = ?, dice_locked = ?, rolls_left = ? 
                    WHERE game_id = ? AND player_id = ?
                ");
                $stmt->execute([
                    json_encode($newDice),
                    json_encode($lockedDice),
                    $rollsLeft,
                    $gameId,
                    $playerId
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO dice_state (game_id, player_id, dice_values, dice_locked, rolls_left) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $gameId,
                    $playerId,
                    json_encode($newDice),
                    json_encode($lockedDice),
                    $rollsLeft
                ]);
            }
            
            echo json_encode([
                'success' => true,
                'dice' => $newDice,
                'rolls_left' => $rollsLeft
            ]);
            
        } elseif ($action === 'score') {
            // Enregistrer un score
            if (!isset($data['game_id']) || !isset($data['player_id']) || !isset($data['category'])) {
                http_response_code(400);
                echo json_encode(['error' => 'game_id, player_id et category requis']);
                exit;
            }
            
            $gameId = $data['game_id'];
            $playerId = $data['player_id'];
            $category = $data['category'];
            
            // Vérifier que c'est le tour du joueur
            $stmt = $pdo->prepare("SELECT current_player_id FROM games WHERE id = ?");
            $stmt->execute([$gameId]);
            $game = $stmt->fetch();
            
            if ($game['current_player_id'] != $playerId) {
                http_response_code(403);
                echo json_encode(['error' => 'Ce n\'est pas votre tour']);
                exit;
            }
            
            // Récupérer les dés actuels
            $stmt = $pdo->prepare("SELECT dice_values FROM dice_state WHERE game_id = ? AND player_id = ?");
            $stmt->execute([$gameId, $playerId]);
            $diceState = $stmt->fetch();
            
            if (!$diceState) {
                http_response_code(400);
                echo json_encode(['error' => 'Vous devez lancer les dés d\'abord']);
                exit;
            }
            
            $dice = json_decode($diceState['dice_values'], true);
            $score = calculateScore($dice, $category);
            
            try {
                $pdo->beginTransaction();
                
                // Enregistrer le score
                $stmt = $pdo->prepare("
                    INSERT INTO scores (game_id, player_id, category, score) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$gameId, $playerId, $category, $score]);
                
                // Réinitialiser l'état des dés
                $stmt = $pdo->prepare("DELETE FROM dice_state WHERE game_id = ? AND player_id = ?");
                $stmt->execute([$gameId, $playerId]);
                
                // Passer au joueur suivant
                $stmt = $pdo->prepare("
                    SELECT gp.player_id, gp.player_order 
                    FROM game_players gp 
                    WHERE gp.game_id = ? 
                    ORDER BY gp.player_order
                ");
                $stmt->execute([$gameId]);
                $players = $stmt->fetchAll();
                
                $currentIndex = -1;
                foreach ($players as $index => $p) {
                    if ($p['player_id'] == $playerId) {
                        $currentIndex = $index;
                        break;
                    }
                }
                
                $nextIndex = ($currentIndex + 1) % count($players);
                $nextPlayerId = $players[$nextIndex]['player_id'];
                
                // Si on revient au premier joueur, incrémenter le round
                $incrementRound = $nextIndex === 0;
                
                if ($incrementRound) {
                    $stmt = $pdo->prepare("
                        UPDATE games 
                        SET current_player_id = ?, current_round = current_round + 1 
                        WHERE id = ?
                    ");
                    $stmt->execute([$nextPlayerId, $gameId]);
                    
                    // Vérifier si la partie est terminée
                    $stmt = $pdo->prepare("SELECT current_round, max_rounds FROM games WHERE id = ?");
                    $stmt->execute([$gameId]);
                    $gameInfo = $stmt->fetch();
                    
                    if ($gameInfo['current_round'] > $gameInfo['max_rounds']) {
                        // Partie terminée - calculer les scores finaux et le gagnant
                        
                        // Calculer les scores finaux pour chaque joueur
                        $stmt = $pdo->prepare("
                            SELECT player_id, SUM(score) as total_score
                            FROM scores
                            WHERE game_id = ?
                            GROUP BY player_id
                            ORDER BY total_score DESC
                        ");
                        $stmt->execute([$gameId]);
                        $finalScores = $stmt->fetchAll();
                        
                        $winnerId = null;
                        $rank = 1;
                        
                        foreach ($finalScores as $score) {
                            if ($rank === 1) {
                                $winnerId = $score['player_id'];
                            }
                            
                            // Mettre à jour le score final et le classement
                            $stmt = $pdo->prepare("
                                UPDATE game_players 
                                SET final_score = ?, rank = ? 
                                WHERE game_id = ? AND player_id = ?
                            ");
                            $stmt->execute([$score['total_score'], $rank, $gameId, $score['player_id']]);
                            
                            $rank++;
                        }
                        
                        // Mettre à jour la partie
                        $stmt = $pdo->prepare("
                            UPDATE games 
                            SET status = 'finished', winner_id = ?, finished_at = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$winnerId, $gameId]);
                        
                        // Mettre à jour les statistiques des joueurs
                        foreach ($finalScores as $score) {
                            $isWinner = ($score['player_id'] == $winnerId) ? 1 : 0;
                            $stmt = $pdo->prepare("
                                UPDATE players 
                                SET total_games = total_games + 1, total_wins = total_wins + ? 
                                WHERE id = ?
                            ");
                            $stmt->execute([$isWinner, $score['player_id']]);
                        }
                    }
                } else {
                    $stmt = $pdo->prepare("UPDATE games SET current_player_id = ? WHERE id = ?");
                    $stmt->execute([$nextPlayerId, $gameId]);
                }
                
                $pdo->commit();
                
                echo json_encode([
                    'success' => true,
                    'score' => $score,
                    'next_player_id' => $nextPlayerId
                ]);
            } catch (PDOException $e) {
                $pdo->rollBack();
                if ($e->getCode() == 23000) {
                    http_response_code(409);
                    echo json_encode(['error' => 'Cette catégorie a déjà été utilisée']);
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => 'Erreur lors de l\'enregistrement du score']);
                }
            }
        }
        break;
        
    case 'GET':
        // Récupérer les scores d'une partie
        if (!isset($_GET['game_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'game_id requis']);
            exit;
        }
        
        $gameId = $_GET['game_id'];
        
        // Récupérer tous les scores
        $stmt = $pdo->prepare("
            SELECT s.*, p.username 
            FROM scores s 
            JOIN players p ON s.player_id = p.id 
            WHERE s.game_id = ? 
            ORDER BY s.player_id, s.category
        ");
        $stmt->execute([$gameId]);
        $scores = $stmt->fetchAll();
        
        // Récupérer l'état des dés pour chaque joueur
        $stmt = $pdo->prepare("
            SELECT player_id, dice_values, dice_locked, rolls_left 
            FROM dice_state 
            WHERE game_id = ?
        ");
        $stmt->execute([$gameId]);
        $diceStates = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE);
        
        echo json_encode([
            'success' => true,
            'scores' => $scores,
            'dice_states' => $diceStates
        ]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        break;
}

/**
 * Calcule le score pour une combinaison de dés et une catégorie
 */
function calculateScore($dice, $category) {
    $counts = array_count_values($dice);
    arsort($counts);
    $values = array_keys($counts);
    $maxCount = reset($counts);
    
    switch ($category) {
        case 'ones':
            return array_sum(array_filter($dice, fn($d) => $d === 1));
        case 'twos':
            return array_sum(array_filter($dice, fn($d) => $d === 2));
        case 'threes':
            return array_sum(array_filter($dice, fn($d) => $d === 3));
        case 'fours':
            return array_sum(array_filter($dice, fn($d) => $d === 4));
        case 'fives':
            return array_sum(array_filter($dice, fn($d) => $d === 5));
        case 'sixes':
            return array_sum(array_filter($dice, fn($d) => $d === 6));
        case 'three_of_kind':
            return $maxCount >= 3 ? array_sum($dice) : 0;
        case 'four_of_kind':
            return $maxCount >= 4 ? array_sum($dice) : 0;
        case 'full_house':
            $counts_sorted = array_values($counts);
            return (count($counts) === 2 && $counts_sorted[0] === 3 && $counts_sorted[1] === 2) ? 25 : 0;
        case 'small_straight':
            $sorted = array_unique($dice);
            sort($sorted);
            $str = implode('', $sorted);
            return (strpos($str, '1234') !== false || strpos($str, '2345') !== false || strpos($str, '3456') !== false) ? 30 : 0;
        case 'large_straight':
            $sorted = array_unique($dice);
            sort($sorted);
            $str = implode('', $sorted);
            return ($str === '12345' || $str === '23456') ? 40 : 0;
        case 'yams':
            return $maxCount === 5 ? 50 : 0;
        case 'chance':
            return array_sum($dice);
        default:
            return 0;
    }
}

