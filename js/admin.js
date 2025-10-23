/**
 * Interface d'administration pour Yams Multijoueur
 */

const API_BASE = './api';

// État de l'application admin
const AdminState = {
    currentAdmin: null,
    currentView: 'dashboard',
    users: [],
    games: [],
    stats: {}
};

/**
 * Initialisation de l'application
 */
document.addEventListener('DOMContentLoaded', () => {
    checkAdminAuth();
});

/**
 * Vérifier l'authentification admin
 */
function checkAdminAuth() {
    const playerData = localStorage.getItem('playerData');
    
    if (!playerData) {
        window.location.href = 'index.html';
        return;
    }
    
    const player = JSON.parse(playerData);
    
    if (player.role !== 'admin') {
        alert('Accès refusé - Droits administrateur requis');
        window.location.href = 'index.html';
        return;
    }
    
    AdminState.currentAdmin = player;
    initAdminInterface();
}

/**
 * Initialiser l'interface d'administration
 */
async function initAdminInterface() {
    showDashboard();
}

/**
 * Afficher le tableau de bord
 */
async function showDashboard() {
    AdminState.currentView = 'dashboard';
    
    document.getElementById('app').innerHTML = `
        <div class="admin-container">
            <div class="admin-header">
                <h1>🛡️ Espace d'administration</h1>
                <p>Bienvenue, ${AdminState.currentAdmin.username}</p>
            </div>
            
            <div class="admin-nav">
                <button class="admin-nav-btn active" onclick="showDashboard()">📊 Tableau de bord</button>
                <button class="admin-nav-btn" onclick="showUsers()">👥 Utilisateurs</button>
                <button class="admin-nav-btn" onclick="showGames()">🎲 Parties</button>
                <button class="btn btn-secondary" onclick="backToApp()">← Retour à l'application</button>
            </div>
            
            <div id="dashboard-content">
                <div class="loading">
                    <div class="spinner-large"></div>
                    <p>Chargement des statistiques...</p>
                </div>
            </div>
        </div>
    `;
    
    await loadStats();
}

/**
 * Charger les statistiques
 */
async function loadStats() {
    try {
        const response = await fetch(`${API_BASE}/admin.php?action=stats&admin_id=${AdminState.currentAdmin.id}`);
        const data = await response.json();
        
        if (data.success) {
            AdminState.stats = data.stats;
            displayStats();
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

/**
 * Afficher les statistiques
 */
function displayStats() {
    document.getElementById('dashboard-content').innerHTML = `
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-label">Utilisateurs</div>
                <div class="stat-card-value">${AdminState.stats.total_users || 0}</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Parties totales</div>
                <div class="stat-card-value">${AdminState.stats.total_games || 0}</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Parties en cours</div>
                <div class="stat-card-value">${AdminState.stats.active_games || 0}</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Parties terminées</div>
                <div class="stat-card-value">${AdminState.stats.finished_games || 0}</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Administrateurs</div>
                <div class="stat-card-value">${AdminState.stats.total_admins || 0}</div>
            </div>
        </div>
        
        <div class="card">
            <h2 class="card-title">Actions rapides</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
                <button class="btn btn-primary" onclick="showUsers()">
                    👥 Gérer les utilisateurs
                </button>
                <button class="btn btn-primary" onclick="showGames()">
                    🎲 Gérer les parties
                </button>
                <button class="btn btn-secondary" onclick="backToApp()">
                    ← Retour à l'application
                </button>
            </div>
        </div>
    `;
}

/**
 * Afficher la gestion des utilisateurs
 */
async function showUsers() {
    AdminState.currentView = 'users';
    
    document.getElementById('app').innerHTML = `
        <div class="admin-container">
            <div class="admin-header">
                <h1>👥 Gestion des utilisateurs</h1>
                <p>Gérer les comptes utilisateurs</p>
            </div>
            
            <div class="admin-nav">
                <button class="admin-nav-btn" onclick="showDashboard()">📊 Tableau de bord</button>
                <button class="admin-nav-btn active" onclick="showUsers()">👥 Utilisateurs</button>
                <button class="admin-nav-btn" onclick="showGames()">🎲 Parties</button>
                <button class="btn btn-secondary" onclick="backToApp()">← Retour</button>
            </div>
            
            <div class="admin-section">
                <div class="admin-section-header">
                    <h2 class="admin-section-title">Liste des utilisateurs</h2>
                </div>
                
                <div class="search-box">
                    <input type="text" class="search-input" id="userSearch" placeholder="Rechercher un utilisateur...">
                    <button class="btn btn-primary" onclick="searchUsers()">🔍 Rechercher</button>
                </div>
                
                <div id="users-content">
                    <div class="loading">
                        <div class="spinner-large"></div>
                        <p>Chargement des utilisateurs...</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    await loadUsers();
}

/**
 * Charger les utilisateurs
 */
async function loadUsers(search = '') {
    try {
        const response = await fetch(`${API_BASE}/admin.php?action=users&admin_id=${AdminState.currentAdmin.id}&search=${encodeURIComponent(search)}`);
        const data = await response.json();
        
        if (data.success) {
            AdminState.users = data.users;
            displayUsers();
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

/**
 * Afficher les utilisateurs
 */
function displayUsers() {
    if (AdminState.users.length === 0) {
        document.getElementById('users-content').innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">👤</div>
                <div class="empty-state-text">Aucun utilisateur trouvé</div>
            </div>
        `;
        return;
    }
    
    document.getElementById('users-content').innerHTML = `
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom d'utilisateur</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th>Parties</th>
                    <th>Victoires</th>
                    <th>Inscription</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                ${AdminState.users.map(user => `
                    <tr>
                        <td>${user.id}</td>
                        <td><strong>${user.username}</strong></td>
                        <td>${user.email || '-'}</td>
                        <td>
                            <span class="badge ${user.role === 'admin' ? 'badge-admin' : 'badge-user'}">
                                ${user.role === 'admin' ? '🛡️ Admin' : '👤 User'}
                            </span>
                        </td>
                        <td>
                            ${user.is_suspended ? `
                                <span class="badge badge-danger" title="${user.suspension_reason || 'Suspendu'}">
                                    ⛔ Suspendu
                                </span>
                            ` : `
                                <span class="badge" style="background: #10b981; color: white;">
                                    ✅ Actif
                                </span>
                            `}
                        </td>
                        <td>${user.total_games}</td>
                        <td>${user.total_wins}</td>
                        <td>${new Date(user.created_at).toLocaleDateString('fr-FR')}</td>
                        <td>
                            <div class="action-buttons">
                                ${user.is_suspended ? `
                                    <button class="btn btn-small" style="background: #10b981; color: white;" onclick="unsuspendUser(${user.id}, '${user.username}')">
                                        ✅ Réactiver
                                    </button>
                                ` : `
                                    <button class="btn btn-small btn-danger" onclick="showSuspendModal(${user.id}, '${user.username}')" ${user.id === AdminState.currentAdmin.id ? 'disabled' : ''}>
                                        ⛔ Suspendre
                                    </button>
                                `}
                                <button class="btn btn-small btn-warning" onclick="showResetPasswordModal(${user.id}, '${user.username}')">
                                    🔑 Mot de passe
                                </button>
                                ${user.role === 'admin' ? `
                                    <button class="btn btn-small btn-info" onclick="demoteAdmin(${user.id})" ${user.id === AdminState.currentAdmin.id ? 'disabled' : ''}>
                                        ⬇️ Rétrograder
                                    </button>
                                ` : `
                                    <button class="btn btn-small btn-info" onclick="promoteAdmin(${user.id})">
                                        ⬆️ Promouvoir
                                    </button>
                                `}
                                <button class="btn btn-small btn-danger" onclick="deleteUser(${user.id}, '${user.username}')" ${user.id === AdminState.currentAdmin.id ? 'disabled' : ''}>
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
}

/**
 * Rechercher des utilisateurs
 */
function searchUsers() {
    const search = document.getElementById('userSearch').value;
    loadUsers(search);
}

/**
 * Afficher le modal de réinitialisation de mot de passe
 */
function showResetPasswordModal(userId, username) {
    const modal = document.createElement('div');
    modal.className = 'modal active';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">🔑 Réinitialiser le mot de passe</h2>
                <button class="modal-close" onclick="this.closest('.modal').remove()">×</button>
            </div>
            <div class="modal-body">
                <p>Réinitialiser le mot de passe de <strong>${username}</strong></p>
                <div class="form-group">
                    <label class="form-label">Nouveau mot de passe</label>
                    <input type="password" class="form-input" id="newPassword" placeholder="Minimum 6 caractères">
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmer le mot de passe</label>
                    <input type="password" class="form-input" id="confirmPassword" placeholder="Confirmer">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Annuler</button>
                <button class="btn btn-warning" onclick="resetPassword(${userId})">Réinitialiser</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

/**
 * Réinitialiser le mot de passe
 */
async function resetPassword(userId) {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (!newPassword || newPassword.length < 6) {
        alert('Le mot de passe doit contenir au moins 6 caractères');
        return;
    }
    
    if (newPassword !== confirmPassword) {
        alert('Les mots de passe ne correspondent pas');
        return;
    }
    
    if (!confirm('Confirmer la réinitialisation du mot de passe ?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'reset_password',
                admin_id: AdminState.currentAdmin.id,
                user_id: userId,
                new_password: newPassword
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Mot de passe réinitialisé avec succès');
            document.querySelector('.modal').remove();
        } else {
            alert(data.error || 'Erreur lors de la réinitialisation');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Promouvoir un utilisateur en administrateur
 */
async function promoteAdmin(userId) {
    if (!confirm('Promouvoir cet utilisateur en administrateur ?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'promote_admin',
                admin_id: AdminState.currentAdmin.id,
                user_id: userId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Utilisateur promu administrateur');
            loadUsers();
        } else {
            alert(data.error || 'Erreur lors de la promotion');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Rétrograder un administrateur
 */
async function demoteAdmin(userId) {
    if (!confirm('Rétrograder cet administrateur en utilisateur normal ?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'demote_admin',
                admin_id: AdminState.currentAdmin.id,
                user_id: userId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Administrateur rétrogradé');
            loadUsers();
        } else {
            alert(data.error || 'Erreur lors de la rétrogradation');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Supprimer un utilisateur
 */
async function deleteUser(userId, username) {
    if (!confirm(`Supprimer l'utilisateur "${username}" ?\n\nCette action est irréversible et supprimera toutes ses données.`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_user',
                admin_id: AdminState.currentAdmin.id,
                user_id: userId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Utilisateur supprimé');
            loadUsers();
        } else {
            alert(data.error || 'Erreur lors de la suppression');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}



/**
 * Afficher la gestion des parties
 */
async function showGames() {
    AdminState.currentView = 'games';
    
    document.getElementById('app').innerHTML = `
        <div class="admin-container">
            <div class="admin-header">
                <h1>🎲 Gestion des parties</h1>
                <p>Gérer les parties en cours et terminées</p>
            </div>
            
            <div class="admin-nav">
                <button class="admin-nav-btn" onclick="showDashboard()">📊 Tableau de bord</button>
                <button class="admin-nav-btn" onclick="showUsers()">👥 Utilisateurs</button>
                <button class="admin-nav-btn active" onclick="showGames()">🎲 Parties</button>
                <button class="btn btn-secondary" onclick="backToApp()">← Retour</button>
            </div>
            
            <div class="admin-section">
                <div class="admin-section-header">
                    <h2 class="admin-section-title">Liste des parties</h2>
                </div>
                
                <div class="search-box">
                    <select class="search-input" id="gameStatusFilter" onchange="filterGames()">
                        <option value="all">Toutes les parties</option>
                        <option value="waiting">En attente</option>
                        <option value="playing">En cours</option>
                        <option value="finished">Terminées</option>
                    </select>
                </div>
                
                <div id="games-content">
                    <div class="loading">
                        <div class="spinner-large"></div>
                        <p>Chargement des parties...</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    await loadGames();
}

/**
 * Charger les parties
 */
async function loadGames(status = 'all') {
    try {
        const response = await fetch(`${API_BASE}/admin.php?action=games&admin_id=${AdminState.currentAdmin.id}&status=${status}`);
        const data = await response.json();
        
        if (data.success) {
            AdminState.games = data.games;
            displayGames();
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

/**
 * Afficher les parties
 */
function displayGames() {
    if (AdminState.games.length === 0) {
        document.getElementById('games-content').innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">🎲</div>
                <div class="empty-state-text">Aucune partie trouvée</div>
            </div>
        `;
        return;
    }
    
    document.getElementById('games-content').innerHTML = `
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Mode</th>
                    <th>Statut</th>
                    <th>Joueurs</th>
                    <th>Round</th>
                    <th>Gagnant</th>
                    <th>Créée le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                ${AdminState.games.map(game => `
                    <tr>
                        <td>${game.id}</td>
                        <td><strong>${game.name}</strong></td>
                        <td>
                            <span class="badge ${game.game_mode === 'solo' ? 'badge-solo' : 'badge-multiplayer'}">
                                ${game.game_mode === 'solo' ? '🎯 Solo' : '👥 Multi'}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-${game.status}">
                                ${game.status === 'waiting' ? '⏳ Attente' : game.status === 'playing' ? '▶️ En cours' : '✅ Terminée'}
                            </span>
                        </td>
                        <td>${game.player_count}</td>
                        <td>${game.current_round}/${game.max_rounds}</td>
                        <td>${game.winner_username || '-'}</td>
                        <td>${new Date(game.created_at).toLocaleDateString('fr-FR')}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-small btn-info" onclick="showGameDetails(${game.id})">
                                    👁️ Détails
                                </button>
                                ${game.status === 'finished' ? `
                                    <button class="btn btn-small btn-warning" onclick="showEditScoresModal(${game.id}, '${game.name.replace(/'/g, "\\'")}')">  
                                        ✏️ Rectifier
                                    </button>
                                ` : ''}
                                <button class="btn btn-small btn-danger" onclick="deleteGame(${game.id}, '${game.name}')">
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
}

/**
 * Filtrer les parties
 */
function filterGames() {
    const status = document.getElementById('gameStatusFilter').value;
    loadGames(status);
}

/**
 * Afficher les détails d'une partie
 */
async function showGameDetails(gameId) {
    try {
        const response = await fetch(`${API_BASE}/admin.php?action=game_details&admin_id=${AdminState.currentAdmin.id}&game_id=${gameId}`);
        const data = await response.json();
        
        if (data.success) {
            displayGameDetailsModal(data.game);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors du chargement des détails');
    }
}

/**
 * Afficher le modal des détails de partie
 */
function displayGameDetailsModal(game) {
    // Organiser les scores par joueur
    const scoresByPlayer = {};
    game.scores.forEach(score => {
        if (!scoresByPlayer[score.player_id]) {
            scoresByPlayer[score.player_id] = {
                username: score.username,
                scores: {},
                total: 0
            };
        }
        scoresByPlayer[score.player_id].scores[score.category] = score.score;
        scoresByPlayer[score.player_id].total += score.score;
    });
    
    const modal = document.createElement('div');
    modal.className = 'modal active';
    modal.innerHTML = `
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2 class="modal-title">🎲 Détails de la partie</h2>
                <button class="modal-close" onclick="this.closest('.modal').remove()">×</button>
            </div>
            <div class="modal-body">
                <h3>${game.name}</h3>
                <p>
                    <span class="badge badge-${game.status}">${game.status}</span>
                    <span class="badge ${game.game_mode === 'solo' ? 'badge-solo' : 'badge-multiplayer'}">
                        ${game.game_mode === 'solo' ? 'Solo' : 'Multijoueur'}
                    </span>
                </p>
                <p><strong>Round:</strong> ${game.current_round}/${game.max_rounds}</p>
                <p><strong>Créée le:</strong> ${new Date(game.created_at).toLocaleString('fr-FR')}</p>
                ${game.finished_at ? `<p><strong>Terminée le:</strong> ${new Date(game.finished_at).toLocaleString('fr-FR')}</p>` : ''}
                ${game.winner_username ? `<p><strong>Gagnant:</strong> 🏆 ${game.winner_username}</p>` : ''}
                
                <h4 style="margin-top: 20px;">Joueurs (${game.players.length})</h4>
                <ul>
                    ${game.players.map(p => `
                        <li>
                            ${p.username} 
                            ${p.final_score > 0 ? `- ${p.final_score} points` : ''}
                            ${p.rank ? `(${p.rank === 1 ? '🥇' : p.rank === 2 ? '🥈' : p.rank === 3 ? '🥉' : p.rank + 'ème'})` : ''}
                        </li>
                    `).join('')}
                </ul>
                
                ${Object.keys(scoresByPlayer).length > 0 ? `
                    <h4 style="margin-top: 20px;">Tableau des scores</h4>
                    <div style="overflow-x: auto;">
                        <table class="admin-table" style="font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th>Catégorie</th>
                                    ${Object.values(scoresByPlayer).map(p => `<th>${p.username}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody>
                                ${['ones', 'twos', 'threes', 'fours', 'fives', 'sixes', 'three_kind', 'four_kind', 'full_house', 'small_straight', 'large_straight', 'yams', 'chance'].map(cat => `
                                    <tr>
                                        <td>${getCategoryName(cat)}</td>
                                        ${Object.values(scoresByPlayer).map(p => `<td>${p.scores[cat] !== undefined ? p.scores[cat] : '-'}</td>`).join('')}
                                    </tr>
                                `).join('')}
                                <tr style="font-weight: bold;">
                                    <td>TOTAL</td>
                                    ${Object.values(scoresByPlayer).map(p => `<td>${p.total}</td>`).join('')}
                                </tr>
                            </tbody>
                        </table>
                    </div>
                ` : '<p>Aucun score enregistré</p>'}
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Fermer</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

/**
 * Obtenir le nom d'une catégorie
 */
function getCategoryName(category) {
    const names = {
        'ones': 'As (1)',
        'twos': 'Deux (2)',
        'threes': 'Trois (3)',
        'fours': 'Quatre (4)',
        'fives': 'Cinq (5)',
        'sixes': 'Six (6)',
        'three_kind': 'Brelan',
        'four_kind': 'Carré',
        'full_house': 'Full',
        'small_straight': 'Petite suite',
        'large_straight': 'Grande suite',
        'yams': 'Yams',
        'chance': 'Chance'
    };
    return names[category] || category;
}

/**
 * Supprimer une partie
 */
async function deleteGame(gameId, gameName) {
    if (!confirm(`Supprimer la partie "${gameName}" ?\n\nCette action est irréversible et supprimera tous les scores associés.`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_game',
                admin_id: AdminState.currentAdmin.id,
                game_id: gameId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Partie supprimée');
            loadGames();
        } else {
            alert(data.error || 'Erreur lors de la suppression');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Retourner à l'application
 */
function backToApp() {
    window.location.href = 'index.html';
}



/**
 * Afficher le modal de suspension
 */
function showSuspendModal(userId, username) {
    const modal = document.createElement('div');
    modal.className = 'modal active';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">⛔ Suspendre le compte</h2>
                <button class="modal-close" onclick="this.closest('.modal').remove()">×</button>
            </div>
            <div class="modal-body">
                <p>Suspendre le compte de <strong>${username}</strong></p>
                <div class="form-group">
                    <label class="form-label">Raison de la suspension</label>
                    <textarea class="form-input" id="suspensionReason" rows="3" placeholder="Ex: Comportement inapproprié, triche, spam..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Durée de la suspension</label>
                    <select class="form-input" id="suspensionDuration">
                        <option value="1">1 jour</option>
                        <option value="3">3 jours</option>
                        <option value="7">7 jours</option>
                        <option value="14">14 jours</option>
                        <option value="30">30 jours</option>
                        <option value="90">90 jours</option>
                        <option value="">Permanente</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Annuler</button>
                <button class="btn btn-danger" onclick="suspendUser(${userId})">⛔ Suspendre</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

/**
 * Suspendre un utilisateur
 */
async function suspendUser(userId) {
    const reason = document.getElementById('suspensionReason').value.trim();
    const duration = document.getElementById('suspensionDuration').value;
    
    if (!reason) {
        alert('Veuillez indiquer une raison pour la suspension');
        return;
    }
    
    if (!confirm('Confirmer la suspension de ce compte ?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'suspend_user',
                admin_id: AdminState.currentAdmin.id,
                user_id: userId,
                reason: reason,
                duration: duration ? parseInt(duration) : null
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Compte suspendu avec succès');
            document.querySelector('.modal').remove();
            loadUsers();
        } else {
            alert(data.error || 'Erreur lors de la suspension');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Réactiver un utilisateur suspendu
 */
async function unsuspendUser(userId, username) {
    if (!confirm(`Réactiver le compte de "${username}" ?`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/admin.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'unsuspend_user',
                admin_id: AdminState.currentAdmin.id,
                user_id: userId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Compte réactivé avec succès');
            loadUsers();
        } else {
            alert(data.error || 'Erreur lors de la réactivation');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

/**
 * Afficher le modal de rectification des scores
 */
function showEditScoresModal(gameId, gameName) {
    // Charger les scores de la partie
    fetch(`${API_BASE}/admin.php?action=game_details&admin_id=${AdminState.currentAdmin.id}&game_id=${gameId}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert('Erreur lors du chargement des scores');
                return;
            }
            
            const game = data.game;
            const scoresByPlayer = {};
            
            game.scores.forEach(score => {
                if (!scoresByPlayer[score.player_id]) {
                    scoresByPlayer[score.player_id] = {
                        username: score.username,
                        scores: []
                    };
                }
                scoresByPlayer[score.player_id].scores.push(score);
            });
            
            const modal = document.createElement('div');
            modal.className = 'modal active';
            modal.innerHTML = `
                <div class="modal-content" style="max-width: 900px;">
                    <div class="modal-header">
                        <h2 class="modal-title">✏️ Rectifier les scores</h2>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">×</button>
                    </div>
                    <div class="modal-body">
                        <h3>${gameName}</h3>
                        <p style="color: var(--text-muted); margin-bottom: 20px;">
                            Cliquez sur un score pour le modifier
                        </p>
                        
                        <div style="overflow-x: auto;">
                            <table class="admin-table" style="font-size: 0.9rem;">
                                <thead>
                                    <tr>
                                        <th>Catégorie</th>
                                        ${Object.values(scoresByPlayer).map(p => `<th>${p.username}</th>`).join('')}
                                    </tr>
                                </thead>
                                <tbody>
                                    ${['ones', 'twos', 'threes', 'fours', 'fives', 'sixes', 'three_kind', 'four_kind', 'full_house', 'small_straight', 'large_straight', 'yams', 'chance'].map(cat => {
                                        const categoryName = getCategoryName(cat);
                                        return `
                                            <tr>
                                                <td><strong>${categoryName}</strong></td>
                                                ${Object.entries(scoresByPlayer).map(([playerId, playerData]) => {
                                                    const scoreEntry = playerData.scores.find(s => s.category === cat);
                                                    if (scoreEntry) {
                                                        return `
                                                            <td>
                                                                <input type="number" 
                                                                       class="form-input" 
                                                                       value="${scoreEntry.score}" 
                                                                       data-score-id="${scoreEntry.id}"
                                                                       style="width: 80px; padding: 4px 8px;"
                                                                       onchange="markScoreChanged(this)">
                                                            </td>
                                                        `;
                                                    } else {
                                                        return '<td>-</td>';
                                                    }
                                                }).join('')}
                                            </tr>
                                        `;
                                    }).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Annuler</button>
                        <button class="btn btn-primary" onclick="saveScoreChanges()">💾 Enregistrer les modifications</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors du chargement des scores');
        });
}

/**
 * Marquer un score comme modifié
 */
function markScoreChanged(input) {
    input.style.background = '#fef3c7';
    input.style.borderColor = '#f59e0b';
}

/**
 * Sauvegarder les modifications de scores
 */
async function saveScoreChanges() {
    const inputs = document.querySelectorAll('input[data-score-id]');
    const changes = [];
    
    inputs.forEach(input => {
        if (input.style.background === 'rgb(254, 243, 199)') { // Modifié
            changes.push({
                score_id: input.dataset.scoreId,
                new_score: parseInt(input.value)
            });
        }
    });
    
    if (changes.length === 0) {
        alert('Aucune modification à enregistrer');
        return;
    }
    
    if (!confirm(`Enregistrer ${changes.length} modification(s) ?`)) {
        return;
    }
    
    try {
        // Enregistrer chaque modification
        for (const change of changes) {
            const response = await fetch(`${API_BASE}/admin.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update_score',
                    admin_id: AdminState.currentAdmin.id,
                    score_id: change.score_id,
                    new_score: change.new_score
                })
            });
            
            const data = await response.json();
            if (!data.success) {
                throw new Error(data.error || 'Erreur lors de la mise à jour');
            }
        }
        
        alert('Scores mis à jour avec succès');
        document.querySelector('.modal').remove();
        loadGames();
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors de la sauvegarde: ' + error.message);
    }
}

