# 🚀 Démarrage Rapide - Yams Multijoueur

## Installation en 2 minutes

### Étape 1 : Extraire l'archive

Décompressez `yams_multijoueur_v2.zip` dans votre répertoire web.

### Étape 2 : Initialiser la base de données

**Option A : Via le navigateur (Recommandé)**

Accédez à : `http://localhost/yams/includes/init_db.php`

Vous devriez voir :
```json
{
  "success": true,
  "message": "Base de données initialisée avec succès"
}
```

**Option B : Via ligne de commande**

```bash
cd yams_php
php includes/init_db.php
```

### Étape 3 : Accéder à l'application

Ouvrez : `http://localhost/yams/`

C'est tout ! 🎉

---

## Configuration de la base de données

Par défaut, l'application utilise **SQLite** (aucune configuration nécessaire).

### Pour utiliser MySQL/MariaDB

1. Ouvrez `includes/config.php`
2. Changez la ligne 11 :
   ```php
   define('DB_TYPE', 'mysql');  // Changé de 'sqlite' à 'mysql'
   ```
3. Configurez les paramètres MySQL (lignes 14-19) :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'yams_game');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_PORT', '3306');
   ```
4. Réinitialisez la base : `includes/init_db.php`

---

## Test rapide avec serveur PHP intégré

```bash
cd yams_php
php -S localhost:8080
```

Puis ouvrez : `http://localhost:8080`

---

## Première utilisation

1. **Inscription** : Créez votre compte (nom d'utilisateur + mot de passe)
2. **Lobby** : Consultez vos statistiques
3. **Jouer** :
   - 🎯 **Partie Solo** : Jouez seul immédiatement
   - 👥 **Partie Multijoueur** : Créez ou rejoignez une partie
4. **Historique** : Cliquez sur 📊 pour voir vos parties passées

---

## Dépannage rapide

### Erreur JSON dans la console

✅ **Solution** : La base de données n'est pas initialisée
- Accédez à `includes/init_db.php`
- Vérifiez que vous voyez `"success": true`

### Erreur "Can't connect to MySQL"

✅ **Solution** : MySQL n'est pas démarré ou mal configuré
- **Option 1** : Utilisez SQLite (changez `DB_TYPE` à `'sqlite'` dans `config.php`)
- **Option 2** : Démarrez MySQL et vérifiez les identifiants

### Page blanche

✅ **Solution** : Erreur PHP
- Vérifiez `error.log` dans le dossier `yams_php/`
- Vérifiez que PHP 7.4+ est installé
- Vérifiez que l'extension PDO est activée

### Les parties ne se rafraîchissent pas

✅ **Solution** : JavaScript désactivé ou erreur
- Activez JavaScript dans votre navigateur
- Ouvrez la console (F12) pour voir les erreurs
- Vérifiez que les chemins vers les API sont corrects

---

## Différences SQLite vs MySQL

| Fonctionnalité | SQLite | MySQL/MariaDB |
|----------------|--------|---------------|
| Installation | Aucune | Serveur requis |
| Configuration | Aucune | Identifiants requis |
| Performance | Bonne (< 10 joueurs) | Excellente (illimitée) |
| Concurrent | Limité | Illimité |
| Production | Non recommandé | Recommandé |
| Développement | ✅ Parfait | ✅ Parfait |

**Recommandation** :
- **Développement/Test** : SQLite (par défaut)
- **Production** : MySQL/MariaDB

---

## Fonctionnalités principales

### 🔐 Authentification
- Inscription avec nom d'utilisateur et mot de passe
- Connexion sécurisée (mots de passe hashés avec bcrypt)
- Session persistante

### 🎯 Mode Solo
- Jouez seul pour vous entraîner
- Démarrage instantané
- Toutes les règles du Yams

### 👥 Mode Multijoueur
- 2 à 6 joueurs par partie
- Salle d'attente
- Jeu en temps réel

### 📊 Historique
- Liste de toutes vos parties terminées
- Score final et classement
- Distinction solo/multijoueur
- Tableau de scores détaillé

### 📈 Statistiques
- Parties jouées
- Victoires
- Taux de victoire

---

## Commandes utiles

### Réinitialiser la base de données

**SQLite** :
```bash
rm yams_game.db
php includes/init_db.php
```

**MySQL** :
```sql
DROP DATABASE yams_game;
```
Puis accédez à `includes/init_db.php`

### Sauvegarder la base de données

**SQLite** :
```bash
cp yams_game.db yams_game_backup.db
```

**MySQL** :
```bash
mysqldump -u root -p yams_game > backup.sql
```

### Restaurer la base de données

**SQLite** :
```bash
cp yams_game_backup.db yams_game.db
```

**MySQL** :
```bash
mysql -u root -p yams_game < backup.sql
```

---

## Support

### Documentation complète

- **README.md** : Documentation technique détaillée
- **CONFIGURATION_MYSQL.md** : Guide MySQL complet
- **NOUVELLES_FONCTIONNALITES.md** : Détails des fonctionnalités v2.0

### Fichiers de test

- **api/test.php** : Test de configuration
  ```
  http://localhost/yams/api/test.php
  ```

### Logs d'erreur

Les erreurs PHP sont enregistrées dans :
```
yams_php/error.log
```

---

## Checklist de démarrage

- [ ] Archive extraite
- [ ] Base de données initialisée (`init_db.php`)
- [ ] Application accessible (`index.html`)
- [ ] Compte créé (inscription)
- [ ] Connexion réussie
- [ ] Partie solo testée
- [ ] Partie multijoueur testée
- [ ] Historique consulté

---

**Vous êtes prêt à jouer ! 🎲🎉**

Pour plus d'informations, consultez **README.md** ou **CONFIGURATION_MYSQL.md**.

