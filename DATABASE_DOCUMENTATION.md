# Documentation Base de Données - TransportCI

## 📊 Vue d'ensemble

TransportCI utilise une base de données relationnelle MySQL/MariaDB structurée pour gérer l'ensemble du système de transport : réservations de billets, gestion des compagnies, des trajets, des gares, et des utilisateurs avec une hiérarchie de rôles.

---

## 🏗️ Architecture des Tables

### 1. 📱 Utilisateurs et Authentification

#### `users` - Utilisateurs du système
Gère tous les utilisateurs avec des rôles hiérarchiques différents.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique (auto-incrément) |
| `first_name` | VARCHAR(80) | Prénom de l'utilisateur |
| `last_name` | VARCHAR(80) | Nom de l'utilisateur |
| `email` | VARCHAR(190) | Email unique (login) |
| `password_hash` | VARCHAR(255) | Mot de passe haché (sécurisé) |
| `role` | ENUM | Rôle : `assistant`, `admin_ville`, `chef_gare`, `guichetier`, `client`, `agent`, `admin` |
| `id_ville` | INT UNSIGNED | FK vers villes (pour admins de ville) |
| `id_gare` | INT UNSIGNED | FK vers stations (pour personnel de gare) |
| `reset_token` | VARCHAR(64) | Token de réinitialisation du mot de passe |
| `reset_token_expires_at` | DATETIME | Expiration du token de reset |
| `is_active` | TINYINT(1) | Compte actif (1) ou désactivé (0) |
| `created_by` | INT UNSIGNED | FK vers users (qui a créé cet utilisateur) |
| `created_at` | DATETIME | Date de création |
| `updated_at` | DATETIME | Date de dernière modification |

**Rôles hiérarchiques :**
1. **Assistant** (Super Admin) : Accès total au système
2. **Admin Ville** : Gère une ville et ses gares
3. **Chef de Gare** : Gère une gare et son personnel
4. **Guichetier** : Scanne les billets et valide les tickets
5. **Client** : Passager qui réserve des trajets
6. **Agent** : Employé d'une compagnie de transport
7. **Admin** : Administrateur d'une compagnie de transport

#### `auth_tokens` - Sessions API
Stocke les tokens JWT pour l'authentification.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | BIGINT UNSIGNED | Identifiant unique |
| `user_id` | INT UNSIGNED | FK vers users |
| `token_hash` | CHAR(64) | Hash du token JWT (sécurisé) |
| `expires_at` | DATETIME | Date d'expiration du token |
| `created_at` | DATETIME | Date de création |

#### `role_permissions` - Permissions par rôle
Définit les permissions pour chaque rôle utilisateur.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `role` | VARCHAR(50) | Rôle concerné |
| `permission` | VARCHAR(100) | Permission unique |
| `description` | TEXT | Description de la permission |
| `created_at` | DATETIME | Date de création |

---

### 2. 🏢 Compagnies de Transport

#### `companies` - Compagnies de transport
Liste des compagnies de bus agréées.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `name` | VARCHAR(120) | Nom de la compagnie (unique) |
| `logo_url` | VARCHAR(500) | URL du logo |
| `rating` | DECIMAL(2,1) | Note moyenne (0.0 à 5.0) |
| `reviews_count` | INT UNSIGNED | Nombre d'avis |
| `is_active` | TINYINT(1) | Compagnie active ou suspendue |
| `created_at` | DATETIME | Date de création |
| `updated_at` | DATETIME | Date de dernière modification |

#### `company_users` - Membres des compagnies
Relation entre les utilisateurs et leur compagnie.

| Colonne | Type | Description |
|---------|------|-------------|
| `company_id` | INT UNSIGNED | FK vers companies |
| `user_id` | INT UNSIGNED | FK vers users |
| `role` | ENUM | Rôle dans la compagnie : `owner`, `agent` |
| `created_at` | DATETIME | Date d'assignation |

#### `company_sessions` - Sessions des membres de compagnie
Historique des connexions des membres de compagnie.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `company_id` | INT UNSIGNED | FK vers companies |
| `user_id` | INT UNSIGNED | FK vers users |
| `session_token` | VARCHAR(255) | Token de session |
| `ip_address` | VARCHAR(45) | Adresse IP |
| `user_agent` | TEXT | User agent du navigateur |
| `logged_in_at` | DATETIME | Heure de connexion |
| `logged_out_at` | DATETIME | Heure de déconnexion |

#### `company_activity_log` - Journal d'activité des compagnies
Trace les actions importantes des compagnies.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `company_id` | INT UNSIGNED | FK vers companies |
| `user_id` | INT UNSIGNED | FK vers users |
| `action` | VARCHAR(100) | Type d'action |
| `entity_type` | VARCHAR(50) | Type d'entité concernée |
| `entity_id` | INT UNSIGNED | ID de l'entité |
| `old_values` | JSON | Valeurs avant modification |
| `new_values` | JSON | Valeurs après modification |
| `created_at` | DATETIME | Date de l'action |

---

### 3. 🏛️ Villes et Gares

#### `villes` - Villes desservies
Liste des villes où TransportCI opère.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `nom` | VARCHAR(100) | Nom de la ville (unique) |
| `region` | VARCHAR(100) | Région administrative |
| `is_active` | TINYINT(1) | Ville active |
| `created_at` | DATETIME | Date de création |
| `updated_at` | DATETIME | Date de dernière modification |

#### `stations` - Gares de départ/arrivée
Gares de bus dans les villes.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `company_id` | INT UNSIGNED | FK vers companies |
| `id_ville` | INT UNSIGNED | FK vers villes |
| `city` | VARCHAR(100) | Nom de la ville (déprécié, utiliser id_ville) |
| `name` | VARCHAR(150) | Nom de la gare |
| `address` | VARCHAR(255) | Adresse physique |
| `quartier` | VARCHAR(100) | Quartier de la gare |
| `latitude` | DECIMAL(10,7) | Coordonnée GPS latitude |
| `longitude` | DECIMAL(10,7) | Coordonnée GPS longitude |
| `is_active` | TINYINT(1) | Gare active |
| `created_at` | DATETIME | Date de création |
| `updated_at` | DATETIME | Date de dernière modification |

---

### 4. 🚌 Flotte de Bus

#### `buses` - Cars de transport
Véhicules des compagnies.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `company_id` | INT UNSIGNED | FK vers companies |
| `registration_number` | VARCHAR(30) | Numéro d'immatriculation (unique) |
| `label` | VARCHAR(100) | Label/nom du bus |
| `bus_type` | ENUM | Type : `VIP`, `Climatisé`, `Classique` |
| `total_seats` | SMALLINT UNSIGNED | Nombre total de sièges |
| `photo_url` | VARCHAR(500) | URL de la photo du bus |
| `is_active` | TINYINT(1) | Bus actif |
| `created_at` | DATETIME | Date de création |

#### `bus_seats` - Plan de sièges
Configuration des sièges d'un bus.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `bus_id` | INT UNSIGNED | FK vers buses |
| `seat_number` | VARCHAR(10) | Numéro du siège (ex: 1A, 2B) |
| `row_number` | SMALLINT UNSIGNED | Numéro de rangée |
| `seat_column` | VARCHAR(5) | Colonne (A, B, C, D) |
| `is_active` | TINYINT(1) | Siège actif |

---

### 5. 🚏 Trajets

#### `trips` - Trajets programmés
Horaires de trajets entre gares.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `company_id` | INT UNSIGNED | FK vers companies |
| `bus_id` | INT UNSIGNED | FK vers buses |
| `departure_station_id` | INT UNSIGNED | FK vers stations (départ) |
| `arrival_station_id` | INT UNSIGNED | FK vers stations (arrivée) |
| `departure_date` | DATE | Date de départ |
| `departure_time` | TIME | Heure de départ |
| `arrival_date` | DATE | Date d'arrivée |
| `arrival_time` | TIME | Heure d'arrivée |
| `price` | DECIMAL(10,2) | Prix du billet (FCFA) |
| `available_seats` | SMALLINT UNSIGNED | Sièges disponibles |
| `status` | ENUM | Statut : `brouillon`, `publie`, `termine`, `annule` |
| `created_at` | DATETIME | Date de création |
| `updated_at` | DATETIME | Date de dernière modification |

---

### 6. 🎫 Réservations et Paiements

#### `bookings` - Réservations de sièges
Réservations effectuées par les clients.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `client_id` | INT UNSIGNED | FK vers users (client) |
| `trip_id` | INT UNSIGNED | FK vers trips |
| `seat_number` | VARCHAR(10) | Numéro du siège réservé |
| `passenger_name` | VARCHAR(160) | Nom du passager |
| `passenger_phone` | VARCHAR(30) | Téléphone du passager |
| `reservation_code` | VARCHAR(40) | Code unique de réservation |
| `total_price` | DECIMAL(10,2) | Prix total |
| `status` | ENUM | Statut : `pending`, `confirmed`, `paid`, `cancelled`, `used` |
| `created_at` | DATETIME | Date de réservation |
| `updated_at` | DATETIME | Date de dernière modification |

#### `payments` - Paiements
Transactions de paiement pour les réservations.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `booking_id` | INT UNSIGNED | FK vers bookings |
| `amount` | DECIMAL(10,2) | Montant payé |
| `payment_method` | ENUM | Méthode : `wave`, `orange_money`, `mtn_money`, `cash`, `mobile_money` |
| `transaction_id` | VARCHAR(120) | ID de transaction du provider |
| `status` | ENUM | Statut : `pending`, `success`, `failed`, `refunded` |
| `paid_at` | DATETIME | Date du paiement |
| `created_at` | DATETIME | Date de création |

#### `tickets` - Billets électroniques
Billets avec QR code pour validation.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `booking_id` | INT UNSIGNED | FK vers bookings (unique) |
| `qr_payload` | VARCHAR(255) | Données du QR code (unique) |
| `status` | ENUM | Statut : `valide`, `utilise`, `annule` |
| `validated_at` | DATETIME | Date de validation |
| `validated_by` | INT UNSIGNED | FK vers users (guichetier) |
| `created_at` | DATETIME | Date de création |

---

### 7. ⭐ Avis et Évaluations

#### `reviews` - Avis clients
Évaluations des compagnies par les clients.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `booking_id` | INT UNSIGNED | FK vers bookings (unique) |
| `client_id` | INT UNSIGNED | FK vers users (client) |
| `company_id` | INT UNSIGNED | FK vers companies |
| `rating` | TINYINT UNSIGNED | Note de 1 à 5 |
| `comment` | TEXT | Commentaire du client |
| `created_at` | DATETIME | Date de l'avis |
| `updated_at` | DATETIME | Date de dernière modification |

#### `review_tags` - Tags d'avis
Catégories d'avis (ex: "Car propre", "Départ à l'heure").

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `label` | VARCHAR(80) | Label du tag (unique) |

#### `review_tag_assignments` - Association avis-tags
Relie les avis aux tags.

| Colonne | Type | Description |
|---------|------|-------------|
| `review_id` | INT UNSIGNED | FK vers reviews |
| `tag_id` | INT UNSIGNED | FK vers review_tags |

---

### 8. 🔔 Notifications

#### `notifications` - Notifications système
Alertes et messages pour les utilisateurs.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `user_id` | INT UNSIGNED | FK vers users |
| `type` | VARCHAR(50) | Type de notification |
| `title` | VARCHAR(200) | Titre |
| `message` | TEXT | Message |
| `is_read` | TINYINT(1) | Lu (1) ou non-lu (0) |
| `created_at` | DATETIME | Date de création |

---

### 9. 🔐 Vérification OTP

#### `otp_verifications` - Codes OTP
Codes à usage unique pour vérification (2FA, inscription).

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `identifier` | VARCHAR(190) | Email ou téléphone |
| `code` | VARCHAR(10) | Code OTP |
| `expires_at` | DATETIME | Date d'expiration |
| `verified_at` | DATETIME | Date de vérification |
| `created_at` | DATETIME | Date de création |

---

### 10. 💰 Mouvements de caisse

#### `station_cash_movements` - Mouvements de caisse gare
Entrées/sorties d'argent dans les gares.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `station_id` | INT UNSIGNED | FK vers stations |
| `user_id` | INT UNSIGNED | FK vers users |
| `type` | ENUM | Type : `deposit`, `withdrawal` |
| `amount` | DECIMAL(10,2) | Montant |
| `description` | TEXT | Description |
| `created_at` | DATETIME | Date du mouvement |

---

## 🔗 Relations Clés

### Hiérarchie des rôles

```
Assistant (Super Admin)
├── Admin Ville
│   └── Chef de Gare
│       └── Guichetier
├── Admin (Compagnie)
│   └── Agent (Compagnie)
└── Client (Passager)
```

### Flux de données principal

```
Client → Réservation (booking) → Paiement (payment) → Billet (ticket) → Validation
                                              ↓
                                    Trajet (trip) ← Bus (bus) ← Compagnie (company)
                                              ↓
                                    Gare (station) ← Ville (ville)
```

---

## 📈 Statistiques Clés

### Tables pour les rapports

1. **Revenue** : Depuis `payments` (groupé par date, compagnie, ville)
2. **Occupation** : Depuis `bookings` (sièges réservés / sièges totaux)
3. **Performance** : Depuis `reviews` (notes moyennes par compagnie)
4. **Activité** : Depuis `company_activity_log` (audit trail)

---

## 🔒 Sécurité

### Mesures de sécurité implémentées

1. **Mots de passe** : Hachés avec bcrypt (jamais stockés en clair)
2. **Tokens JWT** : Seul le hash est stocké dans `auth_tokens`
3. **OTP** : Codes à usage unique avec expiration
4. **Contraintes FK** : CASCADE pour suppression automatique
5. **Contraintes UNIQUE** : Empêche les doublons critiques
6. **Index** : Optimisation des requêtes fréquentes

---

## 📊 Schéma de la base de données

### Diagramme simplifié

```
┌─────────────┐
│   users     │◄──────────┐
└─────────────┘           │
       │                  │
       │                  │
       ▼                  │
┌─────────────┐           │
│ auth_tokens │           │
└─────────────┘           │
                          │
┌─────────────┐           │
│ companies   │◄──────────┘
└─────────────┘
       │
       ├──────────────┬──────────────┬──────────────┐
       ▼              ▼              ▼              ▼
┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐
│company_users│ │    buses    │ │   stations  │ │  activity   │
└─────────────┘ └─────────────┘ └─────────────┘ │    log      │
                                  │               └─────────────┘
                                  ▼
                          ┌─────────────┐
                          │    trips    │
                          └─────────────┘
                                  │
                                  ▼
                          ┌─────────────┐
                          │  bookings   │
                          └─────────────┘
                                  │
                    ┌─────────────┴─────────────┐
                    ▼                           ▼
            ┌─────────────┐           ┌─────────────┐
            │  payments   │           │   tickets   │
            └─────────────┘           └─────────────┘
                    │
                    ▼
            ┌─────────────┐
            │   reviews   │
            └─────────────┘
```

---

## 🚀 Points forts pour les autorités

### 1. **Traçabilité complète**
- Chaque action est loggée (`company_activity_log`)
- Historique des modifications (old_values / new_values)
- Audit trail pour les transactions financières

### 2. **Sécurité renforcée**
- Authentification JWT avec tokens sécurisés
- Hiérarchie de rôles avec permissions granulaires
- Séparation claire des responsabilités

### 3. **Transparence financière**
- Traçabilité de tous les paiements
- Mouvements de caisse documentés
- Revenus par compagnie, ville, période

### 4. **Contrôle qualité**
- Système d'avis clients
- Évaluation des compagnies
- Tags pour feedback structuré

### 5. **Scalabilité**
- Architecture relationnelle optimisée
- Index pour performances
- Support multi-compagnies, multi-villes

### 6. **Conformité réglementaire**
- Données personnelles protégées
- Historique conservé
- Audit trail complet

---

## 📝 Conclusion

Cette base de données est conçue pour :
- ✅ Gérer un système de transport à grande échelle
- ✅ Assurer la traçabilité et la transparence
- ✅ Garantir la sécurité des données
- ✅ Faciliter l'audit et le contrôle
- ✅ Supporter la croissance du système

Pour les autorités, cette architecture garantit :
- **Transparence** : Toutes les transactions sont tracées
- **Sécurité** : Données protégées et accès contrôlés
- **Auditabilité** : Historique complet des actions
- **Performance** : Système optimisé et rapide
