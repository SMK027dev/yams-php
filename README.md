# 🎲 Yams Multijoueur

Application web complète permettant de jouer au Yams (Yahtzee) entre plusieurs joueurs en ligne.

## 📋 Fonctionnalités

- **Authentification des joueurs** : Système de connexion simple avec nom d'utilisateur
- **Création de parties** : Créez vos propres parties et invitez vos amis
- **Multijoueur** : De 2 à 6 joueurs par partie
- **Jeu en temps réel** : Rafraîchissement automatique de l'état du jeu
- **Tableau des scores** : Suivi en direct des scores de tous les joueurs
- **Interface moderne** : Design responsive et intuitif
- **Règles complètes du Yams** : Toutes les catégories de score (As, Brelan, Carré, Full, Suites, Yams, Chance)

## 🛠️ Technologies utilisées

- **Backend** : PHP 7.4+
- **Base de données** : MySQL 5.7+ ou MariaDB 10.3+
- **Frontend** : HTML5, CSS3, JavaScript (Vanilla)
- **Architecture** : API REST

## 📦 Structure du projet

```
yams_php/
├── index.html                      # Page principale
├── api/                            # API REST PHP
│   ├── players.php                 # Gestion des joueurs
│   ├── games.php                   # Gestion des parties
│   └── gameplay.php                # Logique de jeu (dés, scores)
├── css/
│   └── style.css                   # Styles de l'application
├── js/
│   └── app.js                      # Logique frontend
├── includes/
│   ├── config.php                  # Configuration de la base de données
│   └── init_db.php                 # Script d'initialisation de la BDD
├── database_schema.sql             # Schéma SQL pour initialisation manuelle
├── CONFIGURATION_MYSQL.md          # Guide détaillé de configuration MySQL
├── INSTALLATION_RAPIDE.txt         # Guide d'installation rapide
└── README.md                       # Ce fichier
```

## 🚀 Installation

### Prérequis

- Serveur web avec PHP 7.4 ou supérieur (Apache, Nginx, etc.)
- MySQL 5.7+ ou MariaDB 10.3+
- Extension PHP PDO et PDO_MYSQL activées

### Installation rapide en 3 étapes

#### 1️⃣ Extraire l'archive

Décompressez le contenu dans votre répertoire web :
- **XAMPP** : `C:\xampp\htdocs\yams`
- **WAMP** : `C:\wamp64\www\yams`
- **Linux** : `/var/www/html/yams`

#### 2️⃣ Configurer la base de données

Éditez le fichier `includes/config.php` et modifiez les paramètres de connexion :

```php
define('DB_HOST', 'localhost');           // Adresse du serveur MySQL
define('DB_NAME', 'yams_game');           // Nom de la base de données
define('DB_USER', 'root');                // Utilisateur MySQL
define('DB_PASS', '');                    // Mot de passe MySQL
define('DB_PORT', '3306');                // Port MySQL
```

**Exemples de configuration :**

- **Serveur local** : `DB_HOST = 'localhost'`
- **Serveur distant** : `DB_HOST = '192.168.1.100'` ou `'mysql.example.com'`
- **Cloud** : Utilisez les identifiants fournis par votre hébergeur

#### 3️⃣ Initialiser la base de données

**Option A : Via le navigateur (Recommandé)**

Accédez à l'URL suivante :
```
http://localhost/yams/includes/init_db.php
```

Vous devriez voir :
```json
{
    "success": true,
    "message": "Base de données MySQL/MariaDB initialisée avec succès"
}
```

**Option B : Via MySQL en ligne de commande**

```bash
mysql -u root -p < database_schema.sql
```

**Option C : Via phpMyAdmin**

1. Ouvrez phpMyAdmin
2. Cliquez sur "Importer"
3. Sélectionnez `database_schema.sql`
4. Cliquez sur "Exécuter"

### ✅ Vérification de l'installation

Accédez à votre application :
```
http://localhost/yams/
```

Si tout fonctionne, vous devriez voir l'écran de connexion.

## 🎮 Comment jouer

### Connexion

1. Entrez votre nom d'utilisateur sur l'écran de connexion
2. Vous serez redirigé vers le lobby des parties

### Créer une partie

1. Cliquez sur "Créer une partie"
2. Donnez un nom à votre partie
3. Attendez que d'autres joueurs rejoignent (minimum 2 joueurs)
4. Cliquez sur "Démarrer la partie" quand vous êtes prêt

### Rejoindre une partie

1. Dans le lobby, cliquez sur une partie en attente
2. Vous rejoindrez automatiquement la partie
3. Attendez que l'hôte démarre la partie

### Jouer

1. **Lancer les dés** : Cliquez sur "Lancer les dés" (3 lancers maximum par tour)
2. **Verrouiller des dés** : Cliquez sur un dé pour le verrouiller/déverrouiller
3. **Choisir un score** : Après avoir lancé, cliquez sur une catégorie disponible dans le tableau
4. Le tour passe automatiquement au joueur suivant

### Catégories de score

- **As à Six** : Somme des dés correspondants
- **Brelan** : 3 dés identiques (somme de tous les dés)
- **Carré** : 4 dés identiques (somme de tous les dés)
- **Full** : 3 dés identiques + 2 dés identiques (25 points)
- **Petite Suite** : 4 dés consécutifs (30 points)
- **Grande Suite** : 5 dés consécutifs (40 points)
- **Yams** : 5 dés identiques (50 points)
- **Chance** : Somme de tous les dés

### Fin de partie

La partie se termine après 13 rounds (chaque joueur a rempli toutes les catégories). Le joueur avec le score le plus élevé gagne !

## 🗄️ Structure de la base de données

### Table `players`
Stocke les informations des joueurs

| Colonne | Type | Description |
|---------|------|-------------|
| id | INT | Identifiant unique (auto-incrémenté) |
| username | VARCHAR(50) | Nom d'utilisateur (unique) |
| created_at | TIMESTAMP | Date de création |
| last_activity | TIMESTAMP | Dernière activité |

### Table `games`
Stocke les informations des parties

| Colonne | Type | Description |
|---------|------|-------------|
| id | INT | Identifiant unique |
| name | VARCHAR(100) | Nom de la partie |
| status | ENUM | Statut (waiting, playing, finished) |
| current_player_id | INT | ID du joueur actuel |
| current_round | INT | Round actuel (1-13) |
| max_rounds | INT | Nombre maximum de rounds (13) |
| created_at | TIMESTAMP | Date de création |
| updated_at | TIMESTAMP | Dernière mise à jour |

### Table `game_players`
Association entre joueurs et parties

| Colonne | Type | Description |
|---------|------|-------------|
| id | INT | Identifiant unique |
| game_id | INT | ID de la partie |
| player_id | INT | ID du joueur |
| player_order | INT | Ordre du joueur (1-6) |
| joined_at | TIMESTAMP | Date de jonction |

### Table `scores`
Stocke les scores des joueurs

| Colonne | Type | Description |
|---------|------|-------------|
| id | INT | Identifiant unique |
| game_id | INT | ID de la partie |
| player_id | INT | ID du joueur |
| category | VARCHAR(20) | Catégorie de score |
| score | INT | Score obtenu |
| created_at | TIMESTAMP | Date d'enregistrement |

### Table `dice_state`
Stocke l'état actuel des dés pour chaque joueur

| Colonne | Type | Description |
|---------|------|-------------|
| id | INT | Identifiant unique |
| game_id | INT | ID de la partie |
| player_id | INT | ID du joueur |
| dice_values | VARCHAR(50) | Valeurs des dés (JSON) |
| dice_locked | VARCHAR(50) | Dés verrouillés (JSON) |
| rolls_left | INT | Lancers restants (0-3) |
| updated_at | TIMESTAMP | Dernière mise à jour |

## 🔧 Configuration avancée

### Configuration MySQL/MariaDB détaillée

Consultez le fichier **`CONFIGURATION_MYSQL.md`** pour :
- Configuration serveur distant
- Création d'utilisateur dédié
- Sécurisation de la connexion
- Dépannage des problèmes courants
- Bonnes pratiques de sécurité

### Modifier le nombre de rounds

Par défaut, une partie dure 13 rounds. Pour modifier cela, éditez la valeur `max_rounds` dans la table `games` ou modifiez la valeur par défaut dans `database_schema.sql`.

### Modifier le nombre maximum de joueurs

Le nombre maximum de joueurs est fixé à 6. Pour le modifier, éditez la condition dans `api/games.php` (ligne contenant `if ($count >= 6)`).

### Personnaliser les styles

Tous les styles sont centralisés dans `css/style.css`. Vous pouvez modifier les variables CSS au début du fichier pour changer les couleurs, polices, etc.

```css
:root {
    --primary-color: #2563eb;
    --secondary-color: #10b981;
    /* ... autres variables ... */
}
```

## 🐛 Dépannage

### Erreur de connexion à la base de données

- Vérifiez que MySQL/MariaDB est démarré
- Vérifiez les identifiants dans `includes/config.php`
- Assurez-vous que l'utilisateur MySQL a les droits nécessaires
- Vérifiez que l'extension PHP PDO_MYSQL est activée

### Les parties ne se rafraîchissent pas

- Vérifiez que JavaScript est activé dans votre navigateur
- Ouvrez la console du navigateur (F12) pour voir les erreurs éventuelles
- Vérifiez que les chemins vers les API sont corrects

### Erreur 404 sur les API

- Vérifiez que le module de réécriture d'URL est activé (mod_rewrite pour Apache)
- Vérifiez les chemins relatifs dans `js/app.js`

### Erreur "Table doesn't exist"

- Assurez-vous d'avoir exécuté le script d'initialisation
- Vérifiez que toutes les tables ont été créées : `SHOW TABLES;`

### Test de connexion MySQL

Créez un fichier `test_connection.php` :

```php
<?php
$host = 'localhost';
$db = 'yams_game';
$user = 'root';
$pass = '';
$port = '3306';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    echo "✅ Connexion réussie !";
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage();
}
?>
```

## 🔒 Sécurité

### Pour la production

1. **Créez un utilisateur MySQL dédié** (ne pas utiliser root)
2. **Utilisez des mots de passe forts**
3. **Limitez les privilèges** de l'utilisateur MySQL
4. **Activez HTTPS** sur votre serveur
5. **Désactivez l'affichage des erreurs** en production
6. **Sauvegardez régulièrement** la base de données

### Exemple de création d'utilisateur sécurisé

```sql
CREATE USER 'yams_user'@'localhost' IDENTIFIED BY 'mot_de_passe_securise';
GRANT SELECT, INSERT, UPDATE, DELETE ON yams_game.* TO 'yams_user'@'localhost';
FLUSH PRIVILEGES;
```

## 📚 Documentation supplémentaire

- **CONFIGURATION_MYSQL.md** : Guide complet de configuration MySQL/MariaDB
- **INSTALLATION_RAPIDE.txt** : Guide d'installation en 3 étapes
- **database_schema.sql** : Schéma SQL complet avec commentaires

## 🧪 Test rapide avec serveur PHP intégré

Si vous n'avez pas de serveur web configuré, vous pouvez utiliser le serveur PHP intégré pour tester :

```bash
cd yams_php
php -S localhost:8080
```

Puis ouvrez http://localhost:8080 dans votre navigateur.

**⚠️ Note** : Le serveur PHP intégré est destiné au développement uniquement, pas à la production.

## 📝 Licence

Ce projet est fourni à des fins éducatives et de démonstration. Vous êtes libre de l'utiliser et de le modifier selon vos besoins.

## 👥 Contribution

Les contributions sont les bienvenues ! N'hésitez pas à proposer des améliorations ou à signaler des bugs.

## 📧 Support

Pour toute question ou problème :
1. Consultez la section Dépannage ci-dessus
2. Consultez CONFIGURATION_MYSQL.md pour les problèmes de base de données
3. Vérifiez les logs d'erreur PHP et MySQL

---

**Bon jeu ! 🎲🎉**

