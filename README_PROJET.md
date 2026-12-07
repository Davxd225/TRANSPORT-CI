# TransportCI - Résumé Technique du Projet

## 📋 Vue d'ensemble

TransportCI est une plateforme complète de gestion de transport de voyageurs par bus en Côte d'Ivoire, composée de trois applications interconnectées via une API centralisée.

---

## 🏗️ Architecture du Système

```
┌─────────────────────────────────────────────────────────────────────┐
│                        TRANSPORTCI                                  │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌─────────────────────┐    ┌─────────────────────┐                │
│  │  Application Mobile  │    │   Dashboard Web     │                │
│  │  React Native/Expo  │    │   React/Vite       │                │
│  │  - Passagers         │    │   - Admin/Company  │                │
│  └──────────┬──────────┘    └──────────┬──────────┘                │
│             │                          │                            │
│             └──────────┬───────────────┘                            │
│                        ▼                                            │
│              ┌─────────────────────┐                               │
│              │   API Backend       │                               │
│              │   PHP (REST/JSON)   │                               │
│              │   - Authentification│                               │
│              │   - Business Logic  │                               │
│              └──────────┬──────────┘                               │
│                         ▼                                            │
│              ┌─────────────────────┐                               │
│              │  Base de Données    │                               │
│              │  MySQL/MariaDB      │                               │
│              └─────────────────────┘                               │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 📁 Structure du Projet

```
TransportCI/
├── 📱 TransportCI-Mobile/          # Application Mobile (React Native)
│   ├── src/                         # Source code
│   ├── services/                    # Services API
│   │   ├── apiClient.ts            # Client HTTP Axios
│   │   ├── authApi.ts              # Authentification
│   │   ├── tripApi.ts              # Trajets
│   │   ├── bookingApi.ts           # Réservations
│   │   └── roleUtils.ts            # Gestion des rôles
│   ├── store/                       # State management (Zustand)
│   │   ├── authStore.ts            # Auth store
│   │   └── bookingStore.ts         # Booking store
│   ├── hooks/                       # React hooks
│   │   └── useApiCall.ts           # Hook pour appels API
│   ├── components/                  # Composants UI
│   │   └── ErrorBoundary.tsx       # Gestion d'erreurs
│   ├── .env                         # Variables d'environnement
│   └── package.json                 # Dépendances
│
├── 🎛️ DIRECTEUR-APP/               # Dashboard Web Admin
│   ├── src/                         # Source code
│   │   ├── services/                # Services API
│   │   │   ├── apiClient.js         # Client HTTP Axios
│   │   │   ├── adminApi.js         # API Admin
│   │   │   └── roleUtils.js        # Gestion des rôles
│   │   ├── stores/                  # State management
│   │   │   └── authStore.js        # Auth store
│   │   ├── hooks/                   # React hooks
│   │   │   └── useApiCall.js       # Hook pour appels API
│   │   └── components/              # Composants UI
│   │       └── ErrorBoundary.jsx   # Gestion d'erreurs
│   ├── .env.local                   # Variables d'environnement
│   └── package.json                 # Dépendances
│
├── 🔧 api_mobile/                   # Endpoints API Mobile
│   ├── login.php                    # Connexion
│   ├── register.php                 # Inscription
│   ├── verify.php                   # Vérification OTP
│   ├── company_setup.php            # Setup compagnie
│   └── ...                         # Autres endpoints
│
├── 🗄️ database/                     # Base de données
│   ├── migrations/                  # Migrations SQL
│   │   ├── 001_phase2_transportci.sql
│   │   ├── 004_hierarchie_roles_villes_gares.sql
│   │   └── ...                     # Autres migrations
│   └── fixtures/                    # Données de test
│
├── 🎛️ controllers/                   # Contrôleurs PHP
│   ├── BookingController.php
│   ├── CompanyController.php
│   ├── StationDashboardController.php
│   └── ...                         # Autres contrôleurs
│
├── 📦 models/                       # Modèles PHP
│   ├── User.php
│   ├── Company.php
│   ├── Booking.php
│   └── ...                         # Autres modèles
│
├── 🔐 middleware/                   # Middleware PHP
│   ├── AuthMiddleware.php
│   └── ...                         # Autres middleware
│
├── 📄 .env                          # Configuration Backend
├── 📄 .env.example                 # Exemple de configuration
├── 📄 API_INTEGRATION_GUIDE.md     # Guide d'intégration API
├── 📄 DATABASE_DOCUMENTATION.md    # Documentation BDD
├── 📄 PRESENTATION_AUTORITES.md    # Présentation autorités
└── 📄 README_PROJET.md              # Ce fichier
```

---

## 🔧 Technologies Utilisées

### Frontend

| Composant | Technologie | Version | Description |
|-----------|-------------|---------|-------------|
| **Mobile** | React Native | 0.86.3 | Framework cross-platform |
| **Mobile** | Expo | ~57.0.22 | Outils de développement |
| **Mobile** | Expo Router | ~57.0.21 | Navigation |
| **Mobile** | Zustand | ^5.0.15 | State management |
| **Mobile** | Expo Secure Store | ~57.0.4 | Stockage sécurisé |
| **Mobile** | Axios | latest | Client HTTP |
| **Web** | React | ^19.2.8 | Framework UI |
| **Web** | Vite | ^8.3.0 | Build tool |
| **Web** | React Router DOM | ^7.18.4 | Navigation |
| **Web** | Zustand | ^5.0.15 | State management |
| **Web** | Tailwind CSS | ^4.3.3 | Styling |
| **Web** | Axios | latest | Client HTTP |

### Backend

| Composant | Technologie | Version | Description |
|-----------|-------------|---------|-------------|
| **API** | PHP | 7.4+ | Langage serveur |
| **API** | JWT | - | Authentification |
| **BDD** | MySQL/MariaDB | 8+/10.6+ | Base de données relationnelle |
| **Web Server** | Apache/Nginx | - | Serveur HTTP |

---

## 🔐 Authentification et Sécurité

### Flux d'Authentification

```
Client              API Backend          Base de Données
  │                     │                     │
  │ 1. Login            │                     │
  ├────────────────────>│                     │
  │                     │ 2. Vérifie         │
  │                     ├────────────────────>│
  │                     │                     │
  │                     │ 3. Retourne user    │
  │                     │<────────────────────│
  │                     │                     │
  │ 4. Génère JWT       │                     │
  │<────────────────────│                     │
  │                     │                     │
  │ 5. Stocke token     │                     │
  │ (secure-store/local)│                     │
  │                     │                     │
  │ 6. Requête API      │                     │
  │ avec token          │                     │
  ├────────────────────>│                     │
  │                     │ 7. Valide token     │
  │                     │                     │
  │ 8. Retourne données │                     │
  │<────────────────────│                     │
```

### Tokens JWT

- **Secret** : Configuré dans `.env` (`JWT_SECRET`)
- **Expiration** : 3600 secondes (1 heure) par défaut
- **Stockage** :
  - Mobile : `expo-secure-store` (chiffrement matériel)
  - Web : `localStorage` (avec double clé pour compatibilité)
- **Validation** : Hash stocké en base, comparaison côté serveur

### Rôles et Permissions

| Rôle | Permissions | Application |
|------|-------------|--------------|
| **assistant** | Accès total | Dashboard supervision |
| **admin_ville** | Gestion ville | Dashboard ville |
| **chef_gare** | Gestion gare | Dashboard gare |
| **guichetier** | Validation tickets | App mobile/web |
| **client** | Réservation | App mobile |
| **agent** | Gestion compagnie | Dashboard compagnie |
| **admin** | Admin compagnie | Dashboard compagnie |

---

## 🌐 API Endpoints

### Authentification

| Méthode | Endpoint | Description | Public |
|---------|----------|-------------|--------|
| POST | `/api_mobile/login.php` | Connexion utilisateur | ✅ |
| POST | `/api_mobile/register.php` | Inscription client | ✅ |
| POST | `/api_mobile/verify.php` | Vérification OTP | ✅ |
| POST | `/api_mobile/resend_otp.php` | Renvoyer OTP | ✅ |

### Trajets

| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| GET | `/api/trips` | Liste des trajets | ❌ |
| GET | `/api/trips/:id` | Détails trajet | ❌ |
| POST | `/api/admin/trips` | Créer trajet | ✅ |
| PUT | `/api/admin/trips/:id` | Modifier trajet | ✅ |
| DELETE | `/api/admin/trips/:id` | Supprimer trajet | ✅ |

Les chefs de gare peuvent aussi enregistrer des horaires récurrents et activer un départ pour une date précise. Les horaires non activés restent visibles dans les résultats comme indisponibles.

| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| GET | `/api/station/dashboard` | Horaires récurrents et dates déjà activées | ✅ |
| POST | `/api/station/schedules` | Ajouter un horaire récurrent | ✅ |
| POST | `/api/station/schedules/:id/activate` | Publier un départ à une date choisie | ✅ |

### Réservations

| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| GET | `/api/bookings/me` | Mes réservations | ✅ |
| POST | `/api/bookings` | Créer réservation | ✅ |
| GET | `/api/admin/bookings` | Toutes réservations | ✅ |
| PUT | `/api/admin/bookings/:id/status` | Modifier statut | ✅ |
| POST | `/api/bookings/:id/cancel` | Annuler réservation | ✅ |

### Compagnies

| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| GET | `/api/companies` | Liste compagnies | ❌ |
| GET | `/api/company/me` | Ma compagnie | ✅ |
| GET | `/api/company/agents` | Agents compagnie | ✅ |
| GET | `/api/company/trips` | Trajets compagnie | ✅ |
| GET | `/api/company/buses` | Bus compagnie | ✅ |

### Admin

| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| GET | `/api/admin/stats` | Statistiques globales | ✅ |
| GET | `/api/admin/stats/revenue` | Revenus | ✅ |
| GET | `/api/admin/companies` | Toutes compagnies | ✅ |
| PUT | `/api/admin/companies/:id/approve` | Approuver compagnie | ✅ |

---

## 📊 Base de Données

### Tables Principales

| Table | Description | Clés |
|-------|-------------|------|
| `users` | Utilisateurs | id, email, role |
| `companies` | Compagnies | id, name |
| `stations` | Gares | id, company_id, id_ville |
| `villes` | Villes | id, nom |
| `buses` | Bus | id, company_id |
| `trips` | Trajets | id, company_id, bus_id |
| `bookings` | Réservations | id, client_id, trip_id |
| `payments` | Paiements | id, booking_id |
| `tickets` | Billets | id, booking_id, qr_payload |
| `reviews` | Avis | id, booking_id, company_id |
| `auth_tokens` | Sessions API | id, user_id, token_hash |

### Relations Clés

```
users (1) ────────< (N) company_users (N) ────────> (1) companies
users (1) ────────< (N) bookings (N) ─────────────> (1) trips
companies (1) ─────< (N) buses (N) ────────────────> (1) trips
companies (1) ─────< (N) stations (N) ────────────> (1) trips
villes (1) ─────────< (N) stations
```

---

## 🚀 Installation et Configuration

### Prérequis

- Node.js 18+
- PHP 7.4+
- MySQL/MariaDB 8+/10.6+
- Composer (pour PHP)
- npm (pour Node.js)

### Installation Mobile

```bash
cd TransportCI-Mobile
npm install
cp .env.example .env
# Configurer EXPO_PUBLIC_API_URL dans .env
npm start
```

### Installation Web Admin

```bash
cd DIRECTEUR-APP
npm install
cp .env.example .env.local
# Configurer VITE_API_URL dans .env.local
npm run dev
```

### Lancer les deux applications séparément

Depuis la racine du dépôt, chaque partie peut être lancée dans son propre terminal et rester sur une adresse fixe :

```bash
npm run dev:web       # Espace compagnie / chef de gare : http://localhost:3000
npm run dev:mobile    # Application mobile en web : http://localhost:8081
```

### Comptes de test partagés

Après avoir configuré la base et exécuté les migrations, lancez une fois :

```bash
php database/fixtures/setup_shared_test_accounts.php
```

Le script est idempotent : il réutilise la compagnie **TransportCI Demo** au lieu d’en recréer une à chaque test. Les mêmes comptes fonctionnent pour toute l’équipe en local :

| Espace | E-mail |
|---|---|
| Direction web | `direction@transportci.test` |
| Chef de gare web | `gare@transportci.test` |
| Agent mobile | `agent@transportci.test` |
| Client mobile | `client@transportci.test` |

Code de test commun : `TransportCI2026!`. Les écrans de connexion proposent ces comptes en développement et remplissent automatiquement l’e-mail et le code.

### Installation Backend

```bash
# Configurer la base de données
cp .env.example .env
# Modifier les paramètres DB

# Exécuter les migrations
mysql -u root -p transport-ci < database/migrations/001_phase2_transportci.sql
mysql -u root -p transport-ci < database/migrations/004_hierarchie_roles_villes_gares.sql
# ... autres migrations
mysql -u root -p transport-ci < database/migrations/015_station_recurring_trip_schedules.sql
```

---

## 🧪 Tests

### Tester l'API

```bash
# Test login
curl -X POST http://localhost/TransportCI/api_mobile/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password"}'

# Test récupération trajets
curl http://localhost/TransportCI/public/index.php?url=api/trips
```

### Tester le Mobile

```bash
cd TransportCI-Mobile
npm test
```

### Tester le Web

```bash
cd DIRECTEUR-APP
npm run build
npm run preview
```

---

## 📚 Documentation

- **Guide d'intégration API** : `API_INTEGRATION_GUIDE.md`
- **Documentation base de données** : `DATABASE_DOCUMENTATION.md`
- **Présentation autorités** : `PRESENTATION_AUTORITES.md`
- **Ce fichier** : `README_PROJET.md`

---

## 🔍 Dépannage

### Problèmes Communs

#### Erreur de connexion API
- Vérifier `EXPO_PUBLIC_API_URL` ou `VITE_API_URL`
- Vérifier que le backend PHP est en cours d'exécution
- Vérifier les permissions de la base de données

#### Erreur 401 Unauthorized
- Token expiré : Reconnectez-vous
- Token invalide : Vérifiez le stockage du token
- Permissions insuffisantes : Vérifiez le rôle utilisateur

#### Erreur de base de données
- Vérifiez les credentials dans `.env`
- Exécutez les migrations manquantes
- Vérifiez que le service MySQL est actif

---

## 🤝 Contribution

### Structure de Code

- Suivez les conventions existantes
- Utilisez TypeScript pour le mobile
- Utilisez JavaScript pour le web (ou TypeScript si préféré)
- Ajoutez des commentaires pour les fonctions complexes
- Documentez les nouveaux endpoints API

### Git Workflow

```bash
git checkout -b feature/nouvelle-fonctionnalite
git commit -m "feat: description de la fonctionnalité"
git push origin feature/nouvelle-fonctionnalite
# Pull request
```

---

## 📞 Support

Pour toute question technique :
- Consultez la documentation dans le dossier `docs/`
- Vérifiez les fichiers de log dans `.expo/dev/logs/`
- Contactez l'équipe technique

---

## 📄 Licence

Ce projet est propriété de TransportCI. Tous droits réservés.

---

**Dernière mise à jour : 15 Octobre 2026**
**Version : 1.0.0**
