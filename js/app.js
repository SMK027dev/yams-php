/**
 * Application Yams Multijoueur - JavaScript
 * Version avec authentification, mode solo et historique
 */

const API_BASE = './api';

// État de l'application
const AppState = {
    currentPlayer: null,
    currentGame: null,
    currentDice: [0, 0, 0, 0, 0],
    lockedDice: [false, false, false, false, false],
    rollsLeft: 3,
    scores: {},
    players: []
};

// Catégories de score
const CATEGORIES = {
    ones: 'As (1)',
    twos: 'Deux (2)',
    threes: 'Trois (3)',
    fours: 'Quatre (4)',
    fives: 'Cinq (5)',
    sixes: 'Six (6)',
    three_of_kind: 'Brelan',
    four_of_kind: 'Carré',
    full_house: 'Full',
    small_straight: 'Petite Suite',
    large_straight: 'Grande Suite',
    yams: 'Yams',
    chance: 'Chance'
};

/**
 * Initialisation de l'application
 */
document.addEventListener('DOMContentLoaded', () => {
    checkLogin();
});

/**
 * Vérifier si l'utilisateur est connecté
 */
function checkLogin() {
    const playerData = localStorage.getItem('playerData');
    
    if (playerData) {
        try {
            AppState.currentPlayer = JSON.parse(playerData);
            showGameLobby();
        } catch (e) {
            localStorage.removeItem('playerData');
            showLoginScreen();
        }
    } else {
        showLoginScreen();
    }
}

/**
 * Afficher l'écran de connexion/inscription
 */
function showLoginScreen() {
    document.body.innerHTML = `
        <div class="container">
            <div class="login-screen">
                <div class="login-card">
                    <h2>🎲 Yams Multijoueur</h2>
                    
                    <div id="authTabs" style="display: flex; gap: 10px; margin-bottom: 20px;">
                        <button class="btn btn-primary" onclick="showLoginForm()" id="loginTab" style="flex: 1;">Connexion</button>
                        <button class="btn btn-secondary" onclick="showRegisterForm()" id="registerTab" style="flex: 1;">Inscription</button>
                    </div>
                    
                    <div id="authForm"></div>
                </div>
            </div>
        </div>
    `;
    
    showLoginForm();
}

/**
 * Afficher le formulaire de connexion
 */
function showLoginForm() {
    document.getElementById('loginTab').className = 'btn btn-primary';
    document.getElementById('registerTab').className = 'btn btn-secondary';
    
    document.getElementById('authForm').innerHTML = `
        <form id="loginForm">
            <div class="form-group">
                <label class="form-label">Nom d'utilisateur</label>
                <input type="text" id="username" class="form-input" placeholder="Votre nom d'utilisateur" required>
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <input type="password" id="password" class="form-input" placeholder="Votre mot de passe" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Se connecter</button>
        </form>
    `;
    
    document.getElementById('loginForm').addEventListener('submit', handleLogin);
}

/**
 * Afficher le formulaire d'inscription
 */
function showRegisterForm() {
    document.getElementById('loginTab').className = 'btn btn-secondary';
    document.getElementById('registerTab').className = 'btn btn-primary';
    
    document.getElementById('authForm').innerHTML = `
        <form id="registerForm">
            <div class="form-group">
                <label class="form-label">Nom d'utilisateur</label>
                <input type="text" id="username" class="form-input" placeholder="Choisissez un nom" required>
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <input type="password" id="password" class="form-input" placeholder="Au moins 6 caractères" required minlength="6">
            </div>
            <div class="form-group">
                <label class="form-label">Email (optionnel)</label>
                <input type="email" id="email" class="form-input" placeholder="votre@email.com">
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">S'inscrire</button>
        </form>
    `;
    
    document.getElementById('registerForm').addEventListener('submit', handleRegister);
}

/**
 * Gérer la connexion
 */
async function handleLogin(e) {
    e.preventDefault();
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();
    
    if (!username || !password) return;
    
    try {
        const response = await fetch(`${API_BASE}/players.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'login', username, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            localStorage.setItem('playerData', JSON.stringify(data.player));
            AppState.currentPlayer = data.player;
            showGameLobby();
        } else {
            alert(data.error || 'Erreur lors de la connexion');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Gérer l'inscription
 */
async function handleRegister(e) {
    e.preventDefault();
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();
    const email = document.getElementById('email').value.trim();
    
    if (!username || !password) return;
    
    try {
        const response = await fetch(`${API_BASE}/players.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'register', username, password, email })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Compte créé avec succès ! Vous pouvez maintenant vous connecter.');
            showLoginForm();
        } else {
            alert(data.error || 'Erreur lors de l\'inscription');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Afficher le lobby des parties
 */
function showGameLobby() {
    document.body.innerHTML = `
        <div class="container">
            <div class="header">
                <h1>🎲 Yams Multijoueur</h1>
                <div class="user-info">
                    <span class="user-badge">${AppState.currentPlayer.username}${AppState.currentPlayer.role === 'admin' ? ' 🛡️' : ''}</span>
                    ${AppState.currentPlayer.role === 'admin' ? '<button class="btn btn-warning" onclick="goToAdmin()" style="background: #f59e0b;">🛡️ Administration</button>' : ''}
                    <button class="btn btn-secondary" onclick="showHistory()">📊 Historique</button>
                    <button class="btn btn-secondary" onclick="logout()">Déconnexion</button>
                </div>
            </div>
            
            <div class="card">
                <div class="player-stats">
                    <div class="stat-item">
                        <span class="stat-label">Parties jouées</span>
                        <span class="stat-value">${AppState.currentPlayer.total_games || 0}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Victoires</span>
                        <span class="stat-value">${AppState.currentPlayer.total_wins || 0}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Taux de victoire</span>
                        <span class="stat-value">${calculateWinRate()}%</span>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <h2 class="card-title" style="margin: 0;">Parties disponibles</h2>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-success" onclick="showCreateGameModal('solo')">🎯 Partie Solo</button>
                        <button class="btn btn-primary" onclick="showCreateGameModal('multiplayer')">👥 Partie Multijoueur</button>
                    </div>
                </div>
                <div id="gamesList">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    `;
    
    loadGames();
    setInterval(loadGames, 3000);
}

/**
 * Calculer le taux de victoire
 */
function calculateWinRate() {
    const games = AppState.currentPlayer.total_games || 0;
    const wins = AppState.currentPlayer.total_wins || 0;
    if (games === 0) return 0;
    return Math.round((wins / games) * 100);
}

/**
 * Charger la liste des parties
 */
async function loadGames() {
    try {
        const response = await fetch(`${API_BASE}/games.php`);
        const data = await response.json();
        
        if (data.success) {
            displayGames(data.games);
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

/**
 * Afficher la liste des parties
 */
function displayGames(games) {
    const container = document.getElementById('gamesList');
    
    // Filtrer uniquement les parties multijoueur
    const multiplayerGames = games.filter(g => !g.game_mode || g.game_mode === 'multiplayer');
    
    if (multiplayerGames.length === 0) {
        container.innerHTML = '<p class="text-center" style="color: var(--text-muted);">Aucune partie multijoueur disponible. Créez-en une !</p>';
        return;
    }
    
    container.innerHTML = `
        <div class="games-grid">
            ${multiplayerGames.map(game => `
                <div class="game-card" onclick="joinGame(${game.id})">
                    <div class="game-card-header">
                        <span class="game-name">${game.name}</span>
                        <span class="game-status status-${game.status}">${getStatusLabel(game.status)}</span>
                    </div>
                    <div class="game-info">
                        👥 ${game.player_count} joueur(s)
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

/**
 * Obtenir le label du statut
 */
function getStatusLabel(status) {
    const labels = {
        waiting: 'En attente',
        playing: 'En cours',
        finished: 'Terminée'
    };
    return labels[status] || status;
}

/**
 * Afficher le modal de création de partie
 */
function showCreateGameModal(mode) {
    const isSolo = mode === 'solo';
    const modal = document.createElement('div');
    modal.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 1000;';
    modal.innerHTML = `
        <div class="card" style="max-width: 400px; width: 90%;">
            <h2 class="card-title">${isSolo ? 'Créer une partie solo' : 'Créer une partie multijoueur'}</h2>
            <form id="createGameForm">
                <div class="form-group">
                    <label class="form-label">Nom de la partie</label>
                    <input type="text" id="gameName" class="form-input" placeholder="${isSolo ? 'Ma partie solo' : 'Ma partie de Yams'}" required>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Créer</button>
                    <button type="button" class="btn btn-secondary" onclick="this.closest('div').parentElement.parentElement.parentElement.remove()">Annuler</button>
                </div>
            </form>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    document.getElementById('createGameForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const gameName = document.getElementById('gameName').value.trim();
        
        try {
            const response = await fetch(`${API_BASE}/games.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name: gameName,
                    player_id: AppState.currentPlayer.id,
                    game_mode: mode
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                modal.remove();
                joinGame(data.game.id);
            } else {
                alert(data.error || 'Erreur lors de la création');
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('Erreur de connexion au serveur');
        }
    });
}

/**
 * Afficher l'historique des parties
 */
async function showHistory() {
    try {
        const response = await fetch(`${API_BASE}/history.php?player_id=${AppState.currentPlayer.id}&limit=50`);
        const data = await response.json();
        
        if (!data.success) {
            alert('Erreur lors du chargement de l\'historique');
            return;
        }
        
        document.body.innerHTML = `
            <div class="container">
                <div class="header">
                    <h1>📊 Historique des parties</h1>
                    <button class="btn btn-secondary" onclick="showGameLobby()">Retour au lobby</button>
                </div>
                
                <div class="card">
                    <h2 class="card-title">Mes parties (${data.total})</h2>
                    ${data.games.length === 0 ? '<p class="text-center" style="color: var(--text-muted);">Aucune partie terminée</p>' : `
                        <div class="history-list">
                            ${data.games.map(game => `
                                <div class="history-item" onclick="showGameDetails(${game.id})">
                                    <div class="history-header">
                                        <span class="history-name">${game.name}</span>
                                        <span class="history-mode">${game.game_mode === 'solo' ? '🎯 Solo' : '👥 Multi'}</span>
                                    </div>
                                    <div class="history-info">
                                        <span>Score: <strong>${game.final_score}</strong></span>
                                        <span>Classement: <strong>${game.rank}/${game.total_players}</strong></span>
                                        ${game.rank === 1 ? '<span style="color: var(--secondary-color);">🏆 Victoire</span>' : ''}
                                    </div>
                                    <div class="history-date">
                                        ${new Date(game.finished_at).toLocaleDateString('fr-FR', { 
                                            year: 'numeric', 
                                            month: 'long', 
                                            day: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit'
                                        })}
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `}
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Afficher les détails d'une partie terminée
 */
async function showGameDetails(gameId) {
    try {
        const [gameResponse, scoresResponse] = await Promise.all([
            fetch(`${API_BASE}/games.php?id=${gameId}`),
            fetch(`${API_BASE}/gameplay.php?game_id=${gameId}`)
        ]);
        
        const gameData = await gameResponse.json();
        const scoresData = await scoresResponse.json();
        
        if (!gameData.success || !scoresData.success) {
            alert('Erreur lors du chargement des détails');
            return;
        }
        
        const game = gameData.game;
        AppState.players = game.players;
        AppState.currentRound = game.current_round;
        AppState.scores = {};
        
        scoresData.scores.forEach(score => {
            if (!AppState.scores[score.player_id]) {
                AppState.scores[score.player_id] = {};
            }
            AppState.scores[score.player_id][score.category] = score.score;
        });
        
        document.body.innerHTML = `
            <div class="container">
                <div class="header">
                    <h1>🎲 ${game.name}</h1>
                    <button class="btn btn-secondary" onclick="showHistory()">Retour à l'historique</button>
                </div>
                
                <div class="card">
                    <h2 class="card-title">Tableau des scores</h2>
                    ${generateScoreTable(false)}
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

// [Le reste du code JavaScript reste identique - fonctions joinGame, showWaitingRoom, startGame, showGame, etc.]



/**
 * Rejoindre une partie
 */
async function joinGame(gameId) {
    try {
        const response = await fetch(`${API_BASE}/games.php?id=${gameId}`);
        const data = await response.json();
        
        if (!data.success) {
            alert(data.error || 'Partie non trouvée');
            return;
        }
        
        const game = data.game;
        const isPlayerInGame = game.players.some(p => p.id == AppState.currentPlayer.id);
        
        if (!isPlayerInGame && game.status === 'waiting' && game.game_mode !== 'solo') {
            const joinResponse = await fetch(`${API_BASE}/games.php`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    game_id: gameId,
                    player_id: AppState.currentPlayer.id,
                    action: 'join'
                })
            });
            
            const joinData = await joinResponse.json();
            
            if (!joinData.success) {
                alert(joinData.error || 'Impossible de rejoindre la partie');
                return;
            }
        }
        
        AppState.currentGame = gameId;
        
        if (game.status === 'waiting') {
            showWaitingRoom(gameId);
        } else {
            showGame(gameId);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

async function showWaitingRoom(gameId) {
    const response = await fetch(`${API_BASE}/games.php?id=${gameId}`);
    const data = await response.json();
    
    if (!data.success) return;
    
    const game = data.game;
    const isCreator = game.players[0].id == AppState.currentPlayer.id;
    
    document.body.innerHTML = `
        <div class="container">
            <div class="header">
                <h1>🎲 ${game.name}</h1>
                <button class="btn btn-secondary" onclick="showGameLobby()">Retour au lobby</button>
            </div>
            
            <div class="card">
                <h2 class="card-title">Salle d'attente</h2>
                <div class="alert alert-info">
                    En attente de joueurs... (${game.players.length}/6)
                </div>
                
                <div class="players-list" id="playersList">
                    ${game.players.map(p => `
                        <div class="player-badge">${p.username}</div>
                    `).join('')}
                </div>
                
                ${isCreator && game.players.length >= 2 ? `
                    <button class="btn btn-success" onclick="startGame(${gameId})" style="width: 100%; margin-top: 20px;">
                        Démarrer la partie
                    </button>
                ` : ''}
                
                ${!isCreator ? `
                    <p class="text-center" style="color: var(--text-muted); margin-top: 20px;">
                        En attente que l'hôte démarre la partie...
                    </p>
                ` : ''}
            </div>
        </div>
    `;
    
    const interval = setInterval(async () => {
        const response = await fetch(`${API_BASE}/games.php?id=${gameId}`);
        const data = await response.json();
        
        if (data.success) {
            if (data.game.status === 'playing') {
                clearInterval(interval);
                showGame(gameId);
            } else {
                const playersList = document.getElementById('playersList');
                if (playersList) {
                    playersList.innerHTML = data.game.players.map(p => `
                        <div class="player-badge">${p.username}</div>
                    `).join('');
                }
            }
        }
    }, 2000);
}

async function startGame(gameId) {
    try {
        const response = await fetch(`${API_BASE}/games.php`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                game_id: gameId,
                action: 'start'
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showGame(gameId);
        } else {
            alert(data.error || 'Erreur lors du démarrage');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

async function showGame(gameId) {
    document.body.innerHTML = `
        <div class="container">
            <div class="header">
                <h1 id="gameTitle">🎲 Chargement...</h1>
                <button class="btn btn-secondary" onclick="showGameLobby()">Quitter</button>
            </div>
            
            <div id="gameContent">
                <div class="spinner"></div>
            </div>
        </div>
    `;
    
    loadGameState(gameId);
    setInterval(() => loadGameState(gameId), 2000);
}

async function loadGameState(gameId) {
    try {
        const [gameResponse, scoresResponse] = await Promise.all([
            fetch(`${API_BASE}/games.php?id=${gameId}`),
            fetch(`${API_BASE}/gameplay.php?game_id=${gameId}`)
        ]);
        
        const gameData = await gameResponse.json();
        const scoresData = await scoresResponse.json();
        
        if (!gameData.success || !scoresData.success) return;
        
        const game = gameData.game;
        AppState.players = game.players;
        AppState.currentRound = game.current_round;
        AppState.scores = {};
        
        scoresData.scores.forEach(score => {
            if (!AppState.scores[score.player_id]) {
                AppState.scores[score.player_id] = {};
            }
            AppState.scores[score.player_id][score.category] = score.score;
        });
        
        const diceState = scoresData.dice_states[AppState.currentPlayer.id];
        if (diceState) {
            AppState.currentDice = JSON.parse(diceState.dice_values);
            AppState.lockedDice = JSON.parse(diceState.dice_locked);
            AppState.rollsLeft = diceState.rolls_left;
        } else {
            AppState.currentDice = [0, 0, 0, 0, 0];
            AppState.lockedDice = [false, false, false, false, false];
            AppState.rollsLeft = 3;
        }
        
        document.getElementById('gameTitle').textContent = `🎲 ${game.name} - Round ${game.current_round}/${game.max_rounds}`;
        
        if (game.status === 'finished') {
            displayGameFinished(game);
        } else {
            displayGameBoard(game);
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

function displayGameBoard(game) {
    const isMyTurn = game.current_player_id == AppState.currentPlayer.id;
    
    document.getElementById('gameContent').innerHTML = `
        <div class="card">
            <div class="players-list">
                ${AppState.players.map(p => `
                    <div class="player-badge ${p.id == game.current_player_id ? 'active' : ''}">
                        ${p.username} ${p.id == game.current_player_id ? '(En jeu)' : ''}
                    </div>
                `).join('')}
            </div>
        </div>
        
        ${isMyTurn ? `
            <div class="card">
                <h2 class="card-title text-center">C'est votre tour !</h2>
                
                ${AppState.rollsLeft < 3 ? `
                    <div class="alert alert-info" style="margin-bottom: 15px;">
                        🔒 Cliquez sur un dé pour le verrouiller/déverrouiller
                    </div>
                ` : ''}
                
                <div class="dice-container">
                    ${AppState.currentDice.map((value, index) => `
                        <div class="dice ${AppState.lockedDice[index] ? 'locked' : ''}" 
                             onclick="toggleDiceLock(${index})"
                             style="${value === 0 ? 'visibility: hidden;' : ''}${AppState.rollsLeft < 3 ? ' cursor: pointer;' : ''}">
                            ${getDiceEmoji(value)}
                            ${AppState.lockedDice[index] ? '<div style="font-size: 0.8rem; margin-top: 5px;">🔒</div>' : ''}
                        </div>
                    `).join('')}
                </div>
                
                <div class="game-controls">
                    <div class="rolls-info">
                        Lancers restants: ${AppState.rollsLeft}/3
                    </div>
                    <button class="btn btn-primary" onclick="rollDice()" ${AppState.rollsLeft <= 0 ? 'disabled' : ''}>
                        🎲 Lancer les dés ${AppState.lockedDice.some(l => l) ? '(non verrouillés)' : ''}
                    </button>
                </div>
            </div>
        ` : `
            <div class="card">
                <div class="alert alert-info text-center">
                    En attente du tour de ${AppState.players.find(p => p.id == game.current_player_id)?.username}...
                </div>
            </div>
        `}
        
        <div class="card">
            <h2 class="card-title">Tableau des scores</h2>
            ${generateScoreTable(isMyTurn)}
        </div>
    `;
}

function getDiceEmoji(value) {
    const emojis = ['', '⚀', '⚁', '⚂', '⚃', '⚄', '⚅'];
    return emojis[value] || '';
}

function toggleDiceLock(index) {
    if (AppState.rollsLeft < 3 && AppState.currentDice[index] > 0) {
        AppState.lockedDice[index] = !AppState.lockedDice[index];
        // Rafraîchir uniquement l'affichage sans recharger depuis le serveur
        const gameState = {
            current_player_id: AppState.currentPlayer.id,
            current_round: AppState.currentRound || 1,
            max_rounds: 13
        };
        displayGameBoard(gameState);
    }
}

async function rollDice() {
    if (AppState.rollsLeft <= 0) return;
    
    try {
        const response = await fetch(`${API_BASE}/gameplay.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'roll',
                game_id: AppState.currentGame,
                player_id: AppState.currentPlayer.id,
                locked_dice: AppState.lockedDice
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            AppState.currentDice = data.dice;
            AppState.rollsLeft = data.rolls_left;
            loadGameState(AppState.currentGame);
        } else {
            alert(data.error || 'Erreur lors du lancer');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

function generateScoreTable(isMyTurn) {
    const myScores = AppState.scores[AppState.currentPlayer.id] || {};
    
    let html = '<table class="score-table"><thead><tr><th>Catégorie</th>';
    
    AppState.players.forEach(player => {
        html += `<th class="text-center">${player.username}</th>`;
    });
    
    html += '</tr></thead><tbody>';
    
    Object.keys(CATEGORIES).forEach(category => {
        html += `<tr><td>${CATEGORIES[category]}</td>`;
        
        AppState.players.forEach(player => {
            const score = AppState.scores[player.id]?.[category];
            const isMe = player.id == AppState.currentPlayer.id;
            const canClick = isMe && isMyTurn && score === undefined && AppState.rollsLeft < 3;
            
            html += `<td class="score-cell ${score !== undefined ? 'filled' : ''} ${canClick ? 'clickable' : ''}"
                         ${canClick ? `onclick="selectScore('${category}')"` : ''}>
                ${score !== undefined ? score : (canClick ? '?' : '-')}
            </td>`;
        });
        
        html += '</tr>';
    });
    
    html += '<tr style="font-weight: bold; background: var(--bg-color);"><td>TOTAL</td>';
    
    AppState.players.forEach(player => {
        const scores = AppState.scores[player.id] || {};
        const total = Object.values(scores).reduce((sum, score) => sum + score, 0);
        html += `<td class="score-cell">${total}</td>`;
    });
    
    html += '</tr></tbody></table>';
    
    return html;
}

async function selectScore(category) {
    if (!confirm(`Voulez-vous enregistrer votre score dans la catégorie "${CATEGORIES[category]}" ?`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/gameplay.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'score',
                game_id: AppState.currentGame,
                player_id: AppState.currentPlayer.id,
                category: category
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            AppState.rollsLeft = 3;
            AppState.currentDice = [0, 0, 0, 0, 0];
            AppState.lockedDice = [false, false, false, false, false];
            loadGameState(AppState.currentGame);
        } else {
            alert(data.error || 'Erreur lors de l\'enregistrement du score');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

function displayGameFinished(game) {
    const scores = {};
    AppState.players.forEach(player => {
        const playerScores = AppState.scores[player.id] || {};
        scores[player.id] = {
            username: player.username,
            total: Object.values(playerScores).reduce((sum, score) => sum + score, 0)
        };
    });
    
    const sortedPlayers = Object.entries(scores).sort((a, b) => b[1].total - a[1].total);
    
    document.getElementById('gameContent').innerHTML = `
        <div class="card">
            <h2 class="card-title text-center">🏆 Partie terminée !</h2>
            
            <div style="margin: 30px 0;">
                ${sortedPlayers.map(([playerId, data], index) => `
                    <div style="background: ${index === 0 ? 'linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%)' : 'var(--bg-color)'}; 
                                padding: 20px; 
                                border-radius: 12px; 
                                margin-bottom: 15px;
                                display: flex;
                                justify-content: space-between;
                                align-items: center;
                                ${index === 0 ? 'color: white; font-size: 1.2rem;' : ''}">
                        <span style="font-weight: 600;">
                            ${index === 0 ? '🥇' : index === 1 ? '🥈' : index === 2 ? '🥉' : `${index + 1}.`}
                            ${data.username}
                        </span>
                        <span style="font-weight: 700;">${data.total} points</span>
                    </div>
                `).join('')}
            </div>
            
            <button class="btn btn-primary" onclick="showGameLobby()" style="width: 100%;">
                Retour au lobby
            </button>
        </div>
        
        <div class="card">
            <h2 class="card-title">Tableau des scores final</h2>
            ${generateScoreTable(false)}
        </div>
    `;
}

function logout() {
    if (confirm('Voulez-vous vraiment vous déconnecter ?')) {
        localStorage.removeItem('playerData');
        AppState.currentPlayer = null;
        showLoginScreen();
    }
}

function goToAdmin() {
    window.location.href = 'admin.html';
}

