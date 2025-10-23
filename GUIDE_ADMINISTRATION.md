# 🛡️ Guide de l'espace d'administration

## Vue d'ensemble

L'espace d'administration permet de gérer l'ensemble de l'application Yams Multijoueur :
- **Gestion des utilisateurs** : Consulter, modifier, supprimer les comptes
- **Gestion des parties** : Consulter les détails, supprimer les parties
- **Réinitialisation des mots de passe** : Réinitialiser le mot de passe de n'importe quel utilisateur
- **Gestion des rôles** : Promouvoir ou rétrograder des administrateurs

---

## Accès à l'administration

### Prérequis

Pour accéder à l'espace d'administration, vous devez :
1. Avoir un compte utilisateur
2. Avoir le rôle **administrateur**

### URL d'accès

```
http://localhost/yams/admin.html
```

Ou cliquez sur le bouton **🛡️ Administration** dans le lobby (visible uniquement pour les admins).

### Compte administrateur par défaut

Un compte administrateur de test est créé automatiquement :

- **Nom d'utilisateur** : `admin`
- **Mot de passe** : `admin123`

⚠️ **Important** : Changez ce mot de passe immédiatement en production !

---

## Créer un administrateur

### Méthode 1 : Via la base de données (première installation)

**SQLite** :
```bash
sqlite3 yams_game.db "UPDATE players SET role = 'admin' WHERE username = 'votre_username';"
```

**MySQL** :
```sql
UPDATE players SET role = 'admin' WHERE username = 'votre_username';
```

### Méthode 2 : Via l'interface d'administration

1. Connectez-vous en tant qu'administrateur
2. Accédez à **👥 Utilisateurs**
3. Trouvez l'utilisateur à promouvoir
4. Cliquez sur **⬆️ Promouvoir**

---

## Tableau de bord

Le tableau de bord affiche les statistiques globales :

- **Utilisateurs** : Nombre total d'utilisateurs inscrits
- **Parties totales** : Nombre total de parties créées
- **Parties en cours** : Nombre de parties actuellement en cours
- **Parties terminées** : Nombre de parties terminées
- **Administrateurs** : Nombre d'administrateurs

### Actions rapides

- **Gérer les utilisateurs** : Accès direct à la gestion des utilisateurs
- **Gérer les parties** : Accès direct à la gestion des parties
- **Retour à l'application** : Retour au lobby principal

---

## Gestion des utilisateurs

### Consulter les utilisateurs

1. Cliquez sur **👥 Utilisateurs**
2. La liste de tous les utilisateurs s'affiche

### Rechercher un utilisateur

1. Utilisez la barre de recherche
2. Entrez le nom d'utilisateur
3. Cliquez sur **🔍 Rechercher**

### Informations affichées

Pour chaque utilisateur :
- **ID** : Identifiant unique
- **Nom d'utilisateur** : Login
- **Email** : Adresse email (si renseignée)
- **Rôle** : 🛡️ Admin ou 👤 User
- **Parties** : Nombre de parties jouées
- **Victoires** : Nombre de victoires
- **Inscription** : Date de création du compte

### Actions disponibles

#### 🔑 Réinitialiser le mot de passe

1. Cliquez sur **🔑 Mot de passe**
2. Entrez le nouveau mot de passe (minimum 6 caractères)
3. Confirmez le mot de passe
4. Cliquez sur **Réinitialiser**

**Cas d'usage** :
- Utilisateur a oublié son mot de passe
- Compte compromis nécessitant une réinitialisation
- Déblocage d'un compte

⚠️ **Attention** : L'utilisateur devra utiliser le nouveau mot de passe pour se connecter.

#### ⬆️ Promouvoir en administrateur

1. Cliquez sur **⬆️ Promouvoir**
2. Confirmez l'action

**Effet** :
- L'utilisateur obtient les droits administrateur
- Il peut accéder à l'espace d'administration
- Il peut gérer les autres utilisateurs et parties

#### ⬇️ Rétrograder un administrateur

1. Cliquez sur **⬇️ Rétrograder**
2. Confirmez l'action

**Effet** :
- L'administrateur perd ses droits
- Il ne peut plus accéder à l'espace d'administration
- Il redevient un utilisateur normal

⚠️ **Protection** : Impossible de rétrograder le dernier administrateur.

#### 🗑️ Supprimer un utilisateur

1. Cliquez sur **🗑️ Supprimer**
2. Confirmez l'action

**Effet** :
- Le compte utilisateur est supprimé définitivement
- Toutes ses données sont supprimées (parties, scores)
- **Cette action est irréversible**

⚠️ **Protection** : Impossible de supprimer son propre compte.

---

## Gestion des parties

### Consulter les parties

1. Cliquez sur **🎲 Parties**
2. La liste de toutes les parties s'affiche

### Filtrer les parties

Utilisez le menu déroulant pour filtrer :
- **Toutes les parties** : Affiche toutes les parties
- **En attente** : Parties en salle d'attente
- **En cours** : Parties actuellement jouées
- **Terminées** : Parties terminées

### Informations affichées

Pour chaque partie :
- **ID** : Identifiant unique
- **Nom** : Nom de la partie
- **Mode** : 🎯 Solo ou 👥 Multijoueur
- **Statut** : ⏳ Attente, ▶️ En cours, ✅ Terminée
- **Joueurs** : Nombre de joueurs
- **Round** : Round actuel / Total
- **Gagnant** : Nom du gagnant (si terminée)
- **Créée le** : Date de création

### Actions disponibles

#### 👁️ Voir les détails

1. Cliquez sur **👁️ Détails**
2. Une fenêtre modale s'ouvre avec :
   - Informations de la partie
   - Liste des joueurs avec scores finaux et classement
   - Tableau de scores complet (toutes les catégories)

**Informations détaillées** :
- Nom de la partie
- Statut et mode de jeu
- Round actuel
- Dates de création et de fin
- Gagnant avec icône 🏆
- Classement des joueurs (🥇 🥈 🥉)
- Tableau de scores par catégorie et par joueur

#### 🗑️ Supprimer une partie

1. Cliquez sur **🗑️ Supprimer**
2. Confirmez l'action

**Effet** :
- La partie est supprimée définitivement
- Tous les scores associés sont supprimés
- **Cette action est irréversible**

**Cas d'usage** :
- Nettoyer les anciennes parties
- Supprimer une partie bloquée
- Maintenance de la base de données

---

## Sécurité

### Contrôle d'accès

- **Authentification obligatoire** : Seuls les utilisateurs connectés peuvent accéder
- **Vérification du rôle** : Seuls les administrateurs peuvent accéder
- **Redirection automatique** : Les non-admins sont redirigés vers le lobby

### Protection des actions

- **Confirmation requise** : Toutes les actions destructives nécessitent une confirmation
- **Protection auto-suppression** : Impossible de supprimer son propre compte
- **Protection dernier admin** : Impossible de rétrograder le dernier administrateur

### Logs et traçabilité

Les erreurs sont enregistrées dans `error.log` :
- Tentatives d'accès non autorisées
- Erreurs de base de données
- Actions administratives

---

## Bonnes pratiques

### Gestion des mots de passe

1. **Utilisez des mots de passe forts** pour les comptes administrateurs
2. **Changez régulièrement** les mots de passe des comptes sensibles
3. **Ne partagez jamais** les identifiants administrateurs
4. **Réinitialisez immédiatement** les mots de passe compromis

### Gestion des utilisateurs

1. **Vérifiez l'identité** avant de promouvoir un administrateur
2. **Limitez le nombre** d'administrateurs (principe du moindre privilège)
3. **Rétrogradez** les administrateurs qui n'en ont plus besoin
4. **Supprimez** les comptes inactifs ou suspects

### Gestion des parties

1. **Nettoyez régulièrement** les anciennes parties terminées
2. **Surveillez** les parties bloquées en statut "En cours"
3. **Vérifiez** les parties avec des scores anormaux
4. **Sauvegardez** la base de données avant suppression massive

### Maintenance

1. **Sauvegardez régulièrement** la base de données
2. **Vérifiez les logs** d'erreur périodiquement
3. **Testez** les fonctionnalités après chaque mise à jour
4. **Documentez** les actions administratives importantes

---

## Dépannage

### Impossible d'accéder à l'administration

**Problème** : Message "Accès refusé"

**Solutions** :
1. Vérifiez que vous êtes connecté
2. Vérifiez que votre compte a le rôle `admin`
3. Consultez la base de données :
   ```sql
   SELECT username, role FROM players WHERE username = 'votre_username';
   ```
4. Promouvez votre compte en admin si nécessaire

### Erreur lors de la réinitialisation de mot de passe

**Problème** : "Erreur lors de la réinitialisation"

**Solutions** :
1. Vérifiez que le mot de passe contient au moins 6 caractères
2. Vérifiez que les deux mots de passe correspondent
3. Consultez `error.log` pour plus de détails

### Impossible de supprimer un utilisateur

**Problème** : Bouton "Supprimer" désactivé

**Raisons** :
- Vous essayez de supprimer votre propre compte (interdit)
- Problème de droits d'accès

### Parties ne s'affichent pas

**Problème** : Liste vide

**Solutions** :
1. Vérifiez que des parties existent dans la base de données
2. Essayez de changer le filtre (Toutes / En attente / En cours / Terminées)
3. Rechargez la page
4. Consultez `error.log`

---

## API d'administration

L'espace d'administration utilise l'API `/api/admin.php`.

### Endpoints disponibles

#### GET - Récupérer des données

```
GET /api/admin.php?action=users&admin_id=X
GET /api/admin.php?action=games&admin_id=X&status=all
GET /api/admin.php?action=game_details&admin_id=X&game_id=Y
GET /api/admin.php?action=stats&admin_id=X
```

#### POST - Modifier des données

```json
POST /api/admin.php
{
  "action": "reset_password",
  "admin_id": 1,
  "user_id": 2,
  "new_password": "nouveau_mdp"
}
```

```json
POST /api/admin.php
{
  "action": "promote_admin",
  "admin_id": 1,
  "user_id": 2
}
```

```json
POST /api/admin.php
{
  "action": "demote_admin",
  "admin_id": 1,
  "user_id": 2
}
```

#### DELETE - Supprimer des données

```json
DELETE /api/admin.php
{
  "action": "delete_user",
  "admin_id": 1,
  "user_id": 2
}
```

```json
DELETE /api/admin.php
{
  "action": "delete_game",
  "admin_id": 1,
  "game_id": 5
}
```

---

## Checklist de sécurité

- [ ] Mot de passe administrateur par défaut changé
- [ ] Nombre d'administrateurs limité au strict nécessaire
- [ ] Mots de passe forts utilisés pour tous les comptes admin
- [ ] Logs d'erreur consultés régulièrement
- [ ] Base de données sauvegardée régulièrement
- [ ] Anciennes parties nettoyées
- [ ] Comptes inactifs supprimés
- [ ] Accès HTTPS activé en production (recommandé)

---

## Support

Pour toute question ou problème :

1. Consultez le fichier `error.log`
2. Vérifiez la base de données avec `api/test.php`
3. Consultez la documentation complète dans `README.md`

---

**L'espace d'administration est un outil puissant. Utilisez-le avec précaution ! 🛡️**

