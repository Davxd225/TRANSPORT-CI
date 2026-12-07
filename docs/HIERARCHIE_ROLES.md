# Système Hiérarchique de Rôles et Permissions - TransportCI

## Vue d'ensemble

Ce système implémente une hiérarchie de 4 niveaux de rôles pour la gestion des accès dans TransportCI :

1. **Propriétaire de compagnie (`assistant` côté API)** - Gestion de sa compagnie
2. **Administrateur de Ville (Admin Ville)** - Accès restreint à une ville spécifique
3. **Chef de Gare** - Accès restreint à une gare spécifique
4. **Agent Guichetier** - Scan de QR codes et historique de sa gare

## Architecture

### Structure de la Base de Données

#### Table `villes`
```sql
CREATE TABLE villes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    region VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP
);
```

#### Table `stations` (modifiée)
```sql
ALTER TABLE stations ADD COLUMN id_ville INT UNSIGNED NULL;
ALTER TABLE stations ADD COLUMN quartier VARCHAR(100) NULL;
ALTER TABLE stations ADD CONSTRAINT fk_stations_ville 
    FOREIGN KEY (id_ville) REFERENCES villes(id) ON DELETE SET NULL;
```

#### Table `users` (modifiée)
```sql
ALTER TABLE users ADD COLUMN id_ville INT UNSIGNED NULL;
ALTER TABLE users ADD COLUMN id_gare INT UNSIGNED NULL;
ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) NULL;
ALTER TABLE users ADD COLUMN reset_token_expires_at DATETIME NULL;
ALTER TABLE users ADD COLUMN created_by INT UNSIGNED NULL;

-- Mise à jour du rôle ENUM
ALTER TABLE users MODIFY COLUMN role ENUM(
    'assistant', 'admin_ville', 'chef_gare', 'guichetier',
    'client', 'agent', 'admin'
) DEFAULT 'client';
```

### Hiérarchie des Permissions

| Rôle | Peut créer | Peut voir | Restrictions |
|------|-----------|----------|--------------|
| Propriétaire de compagnie (`assistant`) | Admin Ville | Villes et gares de sa compagnie | Limité aux compagnies dont il est propriétaire |
| Admin Ville | Chef de Gare | Sa ville et ses gares | Limitée à sa ville |
| Chef de Gare | Guichetier | Sa gare uniquement | Limitée à sa gare |
| Guichetier | Rien | Billets de sa gare | Limitée à sa gare + scan |

`assistant` est le rôle historique renvoyé par l'authentification pour les propriétaires ayant une entrée `company_users.role = owner`. Ce rôle ne donne pas un accès global à toutes les compagnies : les contrôleurs vérifient également la propriété et le périmètre en base.

Les invitations suivent la hiérarchie côté serveur : le propriétaire invite un administrateur de ville, l'administrateur invite un chef de gare de sa ville et le chef invite un guichetier de sa gare. Le rôle et les identifiants de périmètre envoyés par le navigateur ne remplacent jamais ces contrôles.

Les comptes invités restent inactifs jusqu'à la définition du mot de passe via le lien à usage unique envoyé par e-mail. `APP_FRONTEND_URL` doit pointer vers l'application Dashboard (par exemple `http://localhost:3000` en développement, puis l'URL HTTPS de production); le port `5173` ne correspond pas au serveur Next.js du Dashboard.

L'ancienne route mobile `/api_mobile/accept_invitation.php` est désactivée (HTTP 410), car elle reposait sur une table `company_invitations` absente des migrations. La définition du mot de passe utilise désormais `/api/auth/set-password` et le token `users.reset_token`.

## Endpoints API

### 1. Authentification et Réinitialisation de Mot de Passe

#### Vérifier un token de réinitialisation
```
GET /api/auth/verify-reset-token?token=TOKEN
```

**Réponse (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 5,
    "email": "chef@gare.local",
    "first_name": "Jean",
    "last_name": "Dupont",
    "role": "chef_gare"
  }
}
```

#### Définir un nouveau mot de passe
```
POST /api/auth/set-password
Content-Type: application/json

{
  "token": "TOKEN_GENERE",
  "password": "NewPassword123!",
  "password_confirm": "NewPassword123!"
}
```

**Réponse (200 OK):**
```json
{
  "success": true,
  "message": "Mot de passe défini avec succès."
}
```

#### Demander une réinitialisation de mot de passe
```
POST /api/auth/request-password-reset
Content-Type: application/json

{
  "email": "user@transportci.local"
}
```

### 2. Gestion des Administrateurs de Ville (Assistant)

#### Lister toutes les villes
```
GET /api/admin/villes
Authorization: Bearer TOKEN

**Réponse (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nom": "Abidjan",
      "region": "Lagunes",
      "is_active": 1
    },
    {
      "id": 2,
      "nom": "Yamoussoukro",
      "region": "Lacs",
      "is_active": 1
    }
  ]
}
```

#### Créer un Administrateur de Ville
```
POST /api/admin/villes
Authorization: Bearer TOKEN
Content-Type: application/json

{
  "first_name": "Jean",
  "last_name": "Martin",
  "email": "jean.martin@transportci.local",
  "id_ville": 1
}
```

**Réponse (201 Created):**
```json
{
  "success": true,
  "message": "Administrateur de ville créé avec succès.",
  "data": {
    "id": 5,
    "email": "jean.martin@transportci.local",
    "ville": "Abidjan",
    "role": "admin_ville"
  }
}
```

#### Lister les Administrateurs de Ville
```
GET /api/admin/villes/admins
Authorization: Bearer TOKEN
```

#### Désactiver un Administrateur de Ville
```
DELETE /api/admin/villes/{id}
Authorization: Bearer TOKEN
```

### 3. Gestion des Chefs de Gare (Admin Ville)

#### Créer un Chef de Gare
```
POST /api/admin/chefs-gare
Authorization: Bearer TOKEN
Content-Type: application/json

{
  "first_name": "Pierre",
  "last_name": "Dubois",
  "email": "pierre.dubois@transportci.local",
  "id_gare": 1
}
```

**Réponse (201 Created):**
```json
{
  "success": true,
  "message": "Chef de gare créé avec succès. Un email de définition de mot de passe a été envoyé.",
  "data": {
    "id": 10,
    "email": "pierre.dubois@transportci.local",
    "gare": "Gare Centrale Abidjan",
    "role": "chef_gare",
    "email_sent": true
  }
}
```

**Processus:**
1. L'Admin Ville remplissez le formulaire : Gare, Email du Chef
2. Le système crée le Chef de Gare avec un mot de passe vide
3. Un email est envoyé avec un lien de création de mot de passe
4. Le Chef de Gare clique sur le lien et définit son mot de passe
5. Le compte devient actif et utilisable

#### Lister les Chefs de Gare d'une ville
```
GET /api/admin/chefs-gare
Authorization: Bearer TOKEN
```

**Réponse:**
```json
{
  "success": true,
  "data": [
    {
      "id": 10,
      "first_name": "Pierre",
      "last_name": "Dubois",
      "email": "pierre.dubois@transportci.local",
      "role": "chef_gare",
      "is_active": 1,
      "id_gare": 1,
      "gare_name": "Gare Centrale Abidjan",
      "quartier": "Plateau"
    }
  ]
}
```

### 4. Gestion des Guichetiers (Chef de Gare)

#### Créer un Guichetier
```
POST /api/admin/guichetiers
Authorization: Bearer TOKEN
Content-Type: application/json

{
  "first_name": "Marie",
  "last_name": "Laurent",
  "email": "marie.laurent@transportci.local"
}
```

**Réponse (201 Created):**
```json
{
  "success": true,
  "message": "Guichetier créé avec succès.",
  "data": {
    "id": 15,
    "email": "marie.laurent@transportci.local",
    "role": "guichetier"
  }
}
```

#### Lister les Guichetiers d'une gare
```
GET /api/admin/guichetiers
Authorization: Bearer TOKEN
```

## Flux de Création de Chef de Gare (Détaillé)

### 1. Admin Ville - Formulaire de Création

L'Admin Ville accède à son interface et remplit :
- Sélection de la gare (dropdown des gares de sa ville)
- Email du Chef de Gare
- Clique sur "Créer"

### 2. Système - Validation et Insertion

```php
// Le contrôleur valide :
1. L'utilisateur est bien un Admin Ville
2. La gare existe et appartient à sa ville
3. L'email n'existe pas déjà
4. Génère un token sécurisé (32 bytes aléatoires en hex)
5. Insère l'utilisateur avec :
   - password_hash = "" (vide)
   - role = "chef_gare"
   - id_gare = [id de la gare]
   - reset_token = [token généré]
   - reset_token_expires_at = NOW() + 24h
   - is_active = 0 (désactivé)
   - created_by = [id de l'Admin Ville]
```

### 3. Email Envoyé au Chef de Gare

```
Subject: Définissez votre mot de passe TransportCI

Bonjour Jean Dupont,

Un compte vous a été créé sur TransportCI. 
Pour activer votre compte et définir votre mot de passe, cliquez ci-dessous :

[Lien: https://site.com/creation-mdp?token=ABC123...]

Ce lien expire dans 24 heures.
```

### 4. Chef de Gare - Clic sur le Lien

L'URL redirige vers `/creation-mdp?token=ABC123...`

La page :
1. Appelle `GET /api/auth/verify-reset-token?token=ABC123...`
2. Affiche le formulaire si le token est valide
3. L'utilisateur saisit son mot de passe

### 5. Chef de Gare - Soumission du Mot de Passe

L'appel API :
```
POST /api/auth/set-password
{
  "token": "ABC123...",
  "password": "MonMotDePasse123!",
  "password_confirm": "MonMotDePasse123!"
}
```

Le système :
1. Valide le token (existe, pas expiré)
2. Valide le mot de passe (min 8 caractères)
3. Hash le mot de passe (ARGON2ID)
4. Mise à jour DB :
   - password_hash = [hash du nouveau mot de passe]
   - reset_token = NULL
   - reset_token_expires_at = NULL
   - is_active = 1 (activation du compte)

### 6. Chef de Gare - Peut se Connecter

Le Chef de Gare peut maintenant utiliser ses identifiants pour se connecter.

## Sécurité

### Tokens de Réinitialisation
- **Longueur:** 64 caractères (32 bytes en hex)
- **Génération:** `bin2hex(random_bytes(32))`
- **Expiration:** 24 heures
- **Stockage:** Stocké en clair en base (acceptable car token unique et temporaire)

### Mots de Passe
- **Hachage:** ARGON2ID (`password_hash($password, PASSWORD_ARGON2ID)`)
- **Longueur min:** 8 caractères
- **Transmission:** HTTPS uniquement en production

### Restrictions d'Accès
- Les Admin Villes ne peuvent voir QUE leur ville
- Les Chefs de Gare ne peuvent voir QUE leur gare
- Les Guichetiers ne peuvent scanner que pour leur gare
- Les endpoints sont protégés par l'authentification Bearer Token

## Implémentation Frontend (Exemple React)

### Page de Création de Mot de Passe

```typescript
import { useSearchParams } from 'react-router-dom';
import { useState } from 'react';

export function PasswordResetPage() {
  const [searchParams] = useSearchParams();
  const token = searchParams.get('token');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [error, setError] = useState('');
  const [success, setSuccess] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (password !== confirmPassword) {
      setError('Les mots de passe ne correspondent pas');
      return;
    }

    if (password.length < 8) {
      setError('Le mot de passe doit contenir au moins 8 caractères');
      return;
    }

    try {
      const response = await fetch('/api/auth/set-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          token,
          password,
          password_confirm: confirmPassword
        })
      });

      const data = await response.json();

      if (response.ok) {
        setSuccess(true);
        // Rediriger vers login
        setTimeout(() => {
          window.location.href = '/login';
        }, 2000);
      } else {
        setError(data.message || 'Erreur lors de la création');
      }
    } catch (err) {
      setError('Erreur réseau');
    }
  };

  return (
    <div>
      <h1>Créer mon mot de passe</h1>
      {success ? (
        <p>Mot de passe créé ! Redirection vers login...</p>
      ) : (
        <form onSubmit={handleSubmit}>
          <input
            type="password"
            placeholder="Mot de passe"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
          />
          <input
            type="password"
            placeholder="Confirmer"
            value={confirmPassword}
            onChange={(e) => setConfirmPassword(e.target.value)}
          />
          {error && <p style={{color: 'red'}}>{error}</p>}
          <button type="submit">Créer mon mot de passe</button>
        </form>
      )}
    </div>
  );
}
```

## Fichiers Créés/Modifiés

### Migrations SQL
- `database/migrations/004_hierarchie_roles_villes_gares.sql` - Schema complet

### Services
- `services/EmailService.php` - Envoi d'emails avec SMTP

### Contrôleurs
- `controllers/AdminVilleController.php` - Gestion des villes et admins
- `controllers/ChefGareController.php` - Gestion des chefs de gare et guichetiers
- `controllers/PasswordResetController.php` - Réinitialisation de mot de passe

### Modèles
- `models/User.php` - Méthodes de gestion des utilisateurs (mise à jour)
- `models/Ville.php` - Gestion des villes
- `models/Station.php` - Gestion des gares

### Middlewares
- `middlewares/RoleAuthorizationMiddleware.php` - Vérification des permissions

### Configuration
- `config/auth.php` - Mise à jour pour inclure id_ville et id_gare

### Routes
- `public/index.php` - Nouveaux endpoints API

### Données
- `database/fixtures/test_data_villes_gares.sql` - Données de test

## Configuration SMTP (optionnel)

Pour l'envoi d'emails, créez un fichier `.env` ou configurez les variables d'environnement :

```
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_FROM_EMAIL=no-reply@transportci.local
MAIL_FROM_NAME=TransportCI
APP_URL=https://transportci.local
```

Si SMTP n'est pas configuré, les tokens sont affichés dans les logs (mode développement).

## Tests

### 1. Créer une ville et gare

```sql
INSERT INTO villes (nom) VALUES ('Test City');
INSERT INTO stations (company_id, city, name, id_ville) 
  VALUES (1, 'Test City', 'Test Station', 1);
```

### 2. Créer un Assistant

```sql
INSERT INTO users (first_name, last_name, email, password_hash, role, is_active)
VALUES ('Admin', 'Test', 'admin@test.local', 
  '$2y$10$HASHEDPASSWORD', 'assistant', 1);
```

### 3. Authentifier et récupérer token

```bash
curl -X POST /api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@test.local","password":"password"}'
```

### 4. Créer un Admin de Ville

```bash
curl -X POST /api/admin/villes \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "first_name":"City","last_name":"Admin",
    "email":"city@admin.local","id_ville":1
  }'
```

### 5. Créer un Chef de Gare (en tant qu'Admin Ville)

```bash
curl -X POST /api/admin/chefs-gare \
  -H "Authorization: Bearer CITY_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "first_name":"Station","last_name":"Chief",
    "email":"station@chief.local","id_gare":1
  }'
```

## Prochaines Étapes

1. ✅ Implémenter le système de rôles et permissions
2. ✅ Créer les endpoints API
3. ⏳ Créer les interfaces de gestion (web admin)
4. ⏳ Implémenter le scan de QR codes pour guichetiers
5. ⏳ Créer les rapports et statistiques par gare/ville
