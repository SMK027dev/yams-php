# 🗄️ Configuration MySQL/MariaDB pour Yams Multijoueur

Ce guide vous explique comment configurer l'application Yams avec un serveur MySQL ou MariaDB distant ou local.

---

## 📋 Prérequis

- **MySQL 5.7+** ou **MariaDB 10.3+** installé et démarré
- **Extension PHP PDO_MYSQL** activée
- **Accès réseau** au serveur MySQL (si distant)
- **Droits suffisants** pour créer une base de données et des tables

---

## 🔧 Méthode 1 : Configuration automatique (Recommandée)

### Étape 1 : Modifier le fichier de configuration

Éditez le fichier `includes/config.php` et modifiez les paramètres suivants :

```php
define('DB_HOST', 'localhost');           // Adresse du serveur MySQL
define('DB_NAME', 'yams_game');           // Nom de la base de données
define('DB_USER', 'root');                // Nom d'utilisateur MySQL
define('DB_PASS', '');                    // Mot de passe MySQL
define('DB_PORT', '3306');                // Port MySQL (3306 par défaut)
```

### Exemples de configuration

#### Serveur local (XAMPP, WAMP, MAMP)
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'yams_game');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');
```

#### Serveur distant
```php
define('DB_HOST', '192.168.1.100');       // IP du serveur
define('DB_NAME', 'yams_game');
define('DB_USER', 'yams_user');
define('DB_PASS', 'mot_de_passe_securise');
define('DB_PORT', '3306');
```

#### Serveur cloud (AWS RDS, Google Cloud SQL, etc.)
```php
define('DB_HOST', 'mysql.example.com');   // Nom d'hôte fourni
define('DB_NAME', 'yams_game');
define('DB_USER', 'admin');
define('DB_PASS', 'votre_mot_de_passe');
define('DB_PORT', '3306');
```

### Étape 2 : Initialiser la base de données

Accédez à l'URL suivante dans votre navigateur :

```
http://votre-domaine.com/yams/includes/init_db.php
```

Vous devriez voir une réponse JSON indiquant le succès :

```json
{
    "success": true,
    "message": "Base de données MySQL/MariaDB initialisée avec succès",
    "database": "yams_game",
    "tables": [
        "players",
        "games",
        "game_players",
        "scores",
        "dice_state"
    ]
}
```

### Étape 3 : Vérifier l'installation

Accédez à votre application :

```
http://votre-domaine.com/yams/
```

Si tout fonctionne, vous devriez voir l'écran de connexion.

---

## 🗄️ Méthode 2 : Configuration manuelle via SQL

Si vous préférez créer la base de données manuellement ou si vous n'avez pas accès à `init_db.php` via le navigateur :

### Étape 1 : Créer la base de données

Connectez-vous à MySQL :

```bash
mysql -u root -p
```

Ou pour un serveur distant :

```bash
mysql -h 192.168.1.100 -u root -p
```

### Étape 2 : Exécuter le script SQL

Deux options :

**Option A : Depuis la ligne de commande MySQL**
```sql
SOURCE /chemin/vers/yams_php/database_schema.sql;
```

**Option B : Importer le fichier**
```bash
mysql -u root -p < database_schema.sql
```

**Option C : Via phpMyAdmin**
1. Ouvrez phpMyAdmin
2. Cliquez sur "Importer"
3. Sélectionnez le fichier `database_schema.sql`
4. Cliquez sur "Exécuter"

### Étape 3 : Vérifier la création

```sql
USE yams_game;
SHOW TABLES;
```

Vous devriez voir 5 tables :
- `players`
- `games`
- `game_players`
- `scores`
- `dice_state`

---

## 🔐 Création d'un utilisateur MySQL dédié (Recommandé pour la production)

Pour des raisons de sécurité, créez un utilisateur MySQL spécifique pour l'application :

```sql
-- Créer l'utilisateur
CREATE USER 'yams_user'@'localhost' IDENTIFIED BY 'mot_de_passe_securise';

-- Accorder les privilèges sur la base de données
GRANT SELECT, INSERT, UPDATE, DELETE ON yams_game.* TO 'yams_user'@'localhost';

-- Appliquer les changements
FLUSH PRIVILEGES;
```

Pour un accès distant :

```sql
-- Remplacer 'localhost' par '%' pour autoriser toutes les IP
CREATE USER 'yams_user'@'%' IDENTIFIED BY 'mot_de_passe_securise';
GRANT SELECT, INSERT, UPDATE, DELETE ON yams_game.* TO 'yams_user'@'%';
FLUSH PRIVILEGES;
```

Puis mettez à jour `includes/config.php` :

```php
define('DB_USER', 'yams_user');
define('DB_PASS', 'mot_de_passe_securise');
```

---

## 🌐 Configuration pour serveur distant

### Autoriser les connexions distantes

#### Sur le serveur MySQL

1. **Éditez le fichier de configuration MySQL** :

```bash
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf
```

2. **Modifiez ou commentez la ligne** :

```ini
# bind-address = 127.0.0.1
bind-address = 0.0.0.0
```

3. **Redémarrez MySQL** :

```bash
sudo systemctl restart mysql
```

#### Configuration du pare-feu

Autorisez le port 3306 :

```bash
# UFW (Ubuntu)
sudo ufw allow 3306/tcp

# Firewalld (CentOS/RHEL)
sudo firewall-cmd --permanent --add-port=3306/tcp
sudo firewall-cmd --reload

# iptables
sudo iptables -A INPUT -p tcp --dport 3306 -j ACCEPT
```

---

## 🧪 Test de connexion

### Via PHP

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
    echo "✅ Connexion réussie à la base de données !";
} catch (PDOException $e) {
    echo "❌ Erreur de connexion : " . $e->getMessage();
}
?>
```

### Via ligne de commande

```bash
mysql -h localhost -u root -p -e "USE yams_game; SHOW TABLES;"
```

---

## 🐛 Dépannage

### Erreur : "Access denied for user"

**Cause** : Identifiants incorrects ou utilisateur non autorisé

**Solution** :
1. Vérifiez les identifiants dans `includes/config.php`
2. Vérifiez que l'utilisateur existe : `SELECT User, Host FROM mysql.user;`
3. Vérifiez les privilèges : `SHOW GRANTS FOR 'user'@'host';`

### Erreur : "Can't connect to MySQL server"

**Cause** : Serveur non démarré ou pare-feu bloquant

**Solution** :
1. Vérifiez que MySQL est démarré : `sudo systemctl status mysql`
2. Vérifiez le pare-feu
3. Vérifiez que le port 3306 est ouvert : `netstat -tuln | grep 3306`

### Erreur : "Unknown database 'yams_game'"

**Cause** : Base de données non créée

**Solution** :
1. Accédez à `includes/init_db.php` via le navigateur
2. Ou exécutez `database_schema.sql` manuellement

### Erreur : "SQLSTATE[HY000] [2002] Connection refused"

**Cause** : MySQL n'accepte pas les connexions distantes

**Solution** :
1. Vérifiez `bind-address` dans la configuration MySQL
2. Vérifiez que l'utilisateur est autorisé depuis l'IP cliente
3. Vérifiez le pare-feu

### Erreur : "Table 'yams_game.players' doesn't exist"

**Cause** : Tables non créées

**Solution** :
Exécutez le script d'initialisation ou le fichier SQL

---

## 📊 Structure de la base de données

### Table `players`
```sql
id              INT (PK, AUTO_INCREMENT)
username        VARCHAR(50) UNIQUE
created_at      TIMESTAMP
last_activity   TIMESTAMP
```

### Table `games`
```sql
id                  INT (PK, AUTO_INCREMENT)
name                VARCHAR(100)
status              ENUM('waiting', 'playing', 'finished')
current_player_id   INT (FK → players.id)
current_round       INT (1-13)
max_rounds          INT (13)
created_at          TIMESTAMP
updated_at          TIMESTAMP
```

### Table `game_players`
```sql
id              INT (PK, AUTO_INCREMENT)
game_id         INT (FK → games.id)
player_id       INT (FK → players.id)
player_order    INT (1-6)
joined_at       TIMESTAMP
```

### Table `scores`
```sql
id          INT (PK, AUTO_INCREMENT)
game_id     INT (FK → games.id)
player_id   INT (FK → players.id)
category    VARCHAR(20)
score       INT
created_at  TIMESTAMP
```

### Table `dice_state`
```sql
id              INT (PK, AUTO_INCREMENT)
game_id         INT (FK → games.id)
player_id       INT (FK → players.id)
dice_values     VARCHAR(50) (JSON)
dice_locked     VARCHAR(50) (JSON)
rolls_left      INT (0-3)
updated_at      TIMESTAMP
```

---

## 🔒 Bonnes pratiques de sécurité

1. **Ne jamais utiliser l'utilisateur root en production**
2. **Utiliser des mots de passe forts**
3. **Limiter les privilèges** (pas de DROP, CREATE, ALTER en production)
4. **Utiliser SSL/TLS** pour les connexions distantes
5. **Sauvegarder régulièrement** la base de données
6. **Ne pas committer** `config.php` avec les identifiants

### Exemple de sauvegarde

```bash
# Sauvegarde complète
mysqldump -u root -p yams_game > yams_backup_$(date +%Y%m%d).sql

# Restauration
mysql -u root -p yams_game < yams_backup_20231023.sql
```

---

## ✅ Checklist de configuration

- [ ] MySQL/MariaDB installé et démarré
- [ ] Extension PHP PDO_MYSQL activée
- [ ] Fichier `includes/config.php` configuré
- [ ] Base de données créée (via `init_db.php` ou `database_schema.sql`)
- [ ] Tables créées et vérifiées
- [ ] Connexion testée
- [ ] Utilisateur dédié créé (production)
- [ ] Pare-feu configuré (si distant)
- [ ] Application accessible et fonctionnelle

---

## 📞 Support

Si vous rencontrez des problèmes :

1. Vérifiez les logs d'erreur PHP
2. Vérifiez les logs MySQL : `/var/log/mysql/error.log`
3. Activez le mode debug dans `includes/config.php`
4. Consultez la documentation MySQL/MariaDB

---

**Votre application est maintenant prête à utiliser MySQL/MariaDB ! 🎉**

