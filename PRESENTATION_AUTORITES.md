# Présentation du Système TransportCI
## Pour les Autorités et Décideurs

---

## 📋 Résumé Exécutif

**TransportCI** est une plateforme numérique moderne de gestion de transport de voyageurs par bus en Côte d'Ivoire. Elle permet :
- Aux passagers de réserver des billets en ligne via une application mobile
- Aux compagnies de transport de gérer leur flotte et leurs trajets
- Aux autorités de superviser et contrôler l'ensemble du système

Le système garantit **transparence, traçabilité et sécurité** des opérations de transport.

---

## 🎯 Objectifs du Système

### 1. **Modernisation du secteur des transports**
- Digitalisation de la réservation de billets
- Élimination de la vente de billets informelle
- Meilleure organisation des horaires

### 2. **Transparence financière**
- Traçabilité complète des paiements
- Déclaration automatique des revenus
- Réduction de la fraude et de l'évasion fiscale

### 3. **Sécurité des passagers**
- Connaissance exacte des passagers par trajet
- Validation électronique des billets
- Système d'avis pour améliorer la qualité

### 4. **Contrôle par les autorités**
- Vue d'ensemble en temps réel
- Statistiques et rapports automatisés
- Audit trail complet

---

## 🏗️ Architecture Technique

### Composants du Système

```
┌─────────────────────────────────────────────────────────┐
│                   PLATEFORME TRANSPORTCI                 │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  ┌──────────────┐         ┌──────────────┐             │
│  │  APP MOBILE  │         │   WEB ADMIN  │             │
│  │  (Passagers) │         │  (Gestion)   │             │
│  └──────┬───────┘         └──────┬───────┘             │
│         │                        │                      │
│         └──────────┬────────────┘                      │
│                    ▼                                   │
│         ┌──────────────────────┐                      │
│         │   API BACKEND (PHP)   │                      │
│         │  - Authentification   │                      │
│         │  - Gestion des données│                      │
│         └──────────┬───────────┘                      │
│                    ▼                                   │
│         ┌──────────────────────┐                      │
│         │  BASE DE DONNÉES     │                      │
│         │   (MySQL/MariaDB)    │                      │
│         └──────────────────────┘                      │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

### Technologies Utilisées

| Composant | Technologie | Justification |
|-----------|-------------|---------------|
| **Application Mobile** | React Native (Expo) | Cross-platform (iOS/Android), performant |
| **Dashboard Web** | React + Vite | Moderne, rapide, facile à maintenir |
| **API Backend** | PHP | Robuste, largement adopté, maintenance facile |
| **Base de données** | MySQL/MariaDB | Relationnel, fiable, scalable |
| **Authentification** | JWT Tokens | Sécurisé, stateless, standard industrie |
| **Paiements** | Wave, Orange Money, MTN Money | Solutions mobile money locales |

---

## 👥 Utilisateurs et Rôles

### Hiérarchie des Rôles

```
┌─────────────────────────────────────────────────────────┐
│                ASSISTANT (Super Admin)                   │
│  - Accès total au système                               │
│  - Gestion des administrateurs de ville                 │
│  - Supervision globale                                  │
└──────────────────┬──────────────────────────────────────┘
                   │
      ┌────────────┴────────────┐
      ▼                         ▼
┌──────────────┐       ┌──────────────┐
│ ADMIN VILLE  │       │ ADMIN (Comp.) │
│ - Gère une   │       │ - Gère sa    │
│   ville      │       │   compagnie  │
└──────┬───────┘       └──────┬───────┘
       │                      │
       ▼                      ▼
┌──────────────┐       ┌──────────────┐
│ CHEF DE GARE │       │ AGENT        │
│ - Gère une   │       │ - Employé    │
│   gare       │       │   compagnie  │
└──────┬───────┘       └──────────────┘
       │
       ▼
┌──────────────┐
│ GUICHETIER   │
│ - Scanne les │
│   billets    │
└──────────────┘

┌──────────────┐
│   CLIENT     │
│ - Passager   │
│ - Réserve    │
└──────────────┘
```

### Description des Rôles

#### 🔑 Assistant (Super Admin)
- **Accès** : Total à tout le système
- **Responsabilités** :
  - Créer et gérer les administrateurs de ville
  - Superviser toutes les compagnies
  - Accéder aux statistiques globales
  - Auditer le système

#### 🏛️ Admin Ville
- **Accès** : Gestion d'une ville et ses gares
- **Responsabilités** :
  - Créer des chefs de gare
  - Superviser les gares de sa ville
  - Voir les statistiques de sa ville
  - Gérer le personnel

#### 🚏 Chef de Gare
- **Accès** : Gestion d'une gare
- **Responsabilités** :
  - Créer des guichetiers
  - Superviser les opérations de sa gare
  - Gérer les mouvements de caisse
  - Valider les billets

#### 🎫 Guichetier
- **Accès** : Opérations de guichet
- **Responsabilités** :
  - Scanner les billets QR
  - Valider les tickets
  - Enregistrer les paiements cash
  - Voir l'historique des validations

#### 👤 Client (Passager)
- **Accès** : Application mobile
- **Responsabilités** :
  - Rechercher des trajets
  - Réserver des sièges
  - Payer en ligne
  - Noter les compagnies

#### 🚌 Agent (Compagnie)
- **Accès** : Gestion de la compagnie
- **Responsabilités** :
  - Créer des trajets
  - Gérer les bus
  - Voir les réservations
  - Gérer les gares de la compagnie

#### 👔 Admin (Compagnie)
- **Accès** : Administration de la compagnie
- **Responsabilités** :
  - Gérer les employés (agents)
  - Superviser toutes les opérations
  - Accéder aux statistiques de la compagnie
  - Gérer la flotte

---

## 💰 Flux Financier

### Processus de Paiement

```
Client                 API                   Banque/Mobile Money
  │                      │                            │
  │ 1. Réserve           │                            │
  ├─────────────────────>│                            │
  │                      │                            │
  │                      │ 2. Initie paiement         │
  │                      ├───────────────────────────>│
  │                      │                            │
  │ 3. Redirection vers   │                            │
  │    page paiement     │                            │
  │<─────────────────────┤                            │
  │                      │                            │
  │ 4. Confirme paiement │                            │
  ├─────────────────────>│                            │
  │                      │                            │
  │                      │ 5. Notification             │
  │                      │<───────────────────────────│
  │                      │                            │
  │ 6. Billet émis        │                            │
  │<─────────────────────┤                            │
```

### Traçabilité Financière

Chaque transaction est enregistrée avec :
- **Identifiant unique** : transaction_id
- **Montant** : amount
- **Méthode de paiement** : payment_method
- **Statut** : pending, success, failed, refunded
- **Date et heure** : paid_at
- **Réservation associée** : booking_id

### Rapports Financiers

Le système génère automatiquement :
- **Revenus par compagnie** : Journalier, mensuel, annuel
- **Revenus par ville** : Analyse géographique
- **Revenus par trajet** : Analyse des lignes rentables
- **Taux de remplissage** : Optimisation des capacités

---

## 🔒 Sécurité et Conformité

### Mesures de Sécurité

#### 1. **Authentification Forte**
- Tokens JWT avec expiration
- Hachage des mots de passe (bcrypt)
- Codes OTP pour double authentification
- Sessions sécurisées avec tracking IP

#### 2. **Protection des Données**
- Chiffrement des données sensibles
- Contrôle d'accès basé sur les rôles (RBAC)
- Logs d'audit pour toutes les actions
- Sauvegardes automatiques

#### 3. **Intégrité des Transactions**
- Contraintes d'unicité dans la base de données
- Validation à chaque étape
- Annulation et remboursement tracés
- Réconciliation automatique

### Conformité Réglementaire

#### ✅ Protection des Données Personnelles
- RGPD-compliant pour les données européennes
- Consentement explicite pour la collecte
- Droit à l'oubli implémenté
- Stockage sécurisé des informations

#### ✅ Traçabilité Fiscale
- Historique complet des transactions
- Export des données pour l'administration fiscale
- Déclaration automatique possible
- Audit trail infalsifiable

#### ✅ Normes de Transport
- Connaissance des passagers par trajet
- Validation électronique des billets
- Conformité aux réglementations locales
- Intégration possible avec les systèmes gouvernementaux

---

## 📊 Tableau de Bord pour les Autorités

### Indicateurs Clés (KPIs)

#### 🚌 Opérations de Transport
- **Nombre de trajets quotidiens** : Volume d'activité
- **Taux de remplissage** : Efficacité du réseau
- **Ponctualité** : Respect des horaires
- **Réseaux couverts** : Villes et gares desservies

#### 💰 Indicateurs Financiers
- **Revenus totaux** : Par période
- **Revenus par compagnie** : Performance individuelle
- **Moyenne par trajet** : Rentabilité
- **Méthodes de paiement** : Cash vs Mobile Money

#### 👥 Satisfaction Client
- **Note moyenne** : Qualité de service
- **Nombre d'avis** : Engagement clients
- **Tags fréquents** : Points d'amélioration
- **Taux de plaintes** : Problèmes récurrents

#### 🔐 Sécurité et Conformité
- **Tentatives de fraude** : Sécurité du système
- **Transactions suspectes** : Alertes
- **Audits réalisés** : Contrôle qualité
- **Incidents** : Rapport d'anomalies

### Exemple de Vue Dashboard

```
┌─────────────────────────────────────────────────────────┐
│           TABLEAU DE BORD - TRANSPORTCI                  │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  📊 AUJOURD'HUI                    📅 15 Octobre 2026   │
│                                                         │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐     │
│  │ 1,234       │  │  85%        │  │  4.2/5      │     │
│  │ Trajets     │  │ Remplissage│  │ Note moy.   │     │
│  └─────────────┘  └─────────────┘  └─────────────┘     │
│                                                         │
│  💰 REVENUS DU JOUR : 12,450,000 FCFA                  │
│                                                         │
│  🏆 TOP 5 COMPAGNIES                                   │
│  ┌──────────────────────────────────────────────┐     │
│  │ 1. UTB - 3,200,000 FCFA                      │     │
│  │ 2. STIF - 2,800,000 FCFA                     │     │
│  │ 3. IVOIRE TRANSPORT - 2,100,000 FCFA         │     │
│  │ 4. GATRA - 1,850,000 FCFA                    │     │
│  │ 5. STAR - 1,500,000 FCFA                     │     │
│  └──────────────────────────────────────────────┘     │
│                                                         │
│  🗺️ TRAJETS PAR VILLE                                  │
│  ┌──────────────────────────────────────────────┐     │
│  │ Abidjan: 567 trajets                         │     │
│  │ Yamoussoukro: 234 trajets                   │     │
│  │ Bouaké: 189 trajets                          │     │
│  │ San-Pédro: 156 trajets                       │     │
│  │ Korhogo: 88 trajets                           │     │
│  └──────────────────────────────────────────────┘     │
│                                                         │
│  ⚠️ ALERTES (2)                                        │
│  • Taux de fraude élevé sur ligne Abidjan-Yamoussoukro │
│  • Compagnie STAR - ponctualité < 70%                 │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

---

## 🚀 Avantages pour les Autorités

### 1. **Transparence Totale**
- ✅ Vue d'ensemble en temps réel
- ✅ Historique complet des opérations
- ✅ Données exportables pour audit
- ✅ Traçabilité de chaque transaction

### 2. **Contrôle Renforcé**
- ✅ Supervision des compagnies
- ✅ Gestion des licences et agréments
- ✅ Application des réglementations
- ✅ Détection des anomalies

### 3. **Revenus Fiscalisés**
- ✅ Déclaration automatique des revenus
- ✅ Réduction de l'économie informelle
- ✅ Meilleure collecte fiscale
- ✅ Données pour la planification

### 4. **Qualité de Service**
- ✅ Système d'avis clients
- ✅ Surveillance de la ponctualité
- ✅ Identification des problèmes
- ✅ Incitation à l'amélioration

### 5. **Sécurité Routière**
- ✅ Connaissance des passagers
- ✅ Limitation de la surcharge
- ✅ Validation des licences
- ✅ Coordination en cas d'incident

### 6. **Planification Stratégique**
- ✅ Données pour les investissements
- ✅ Identification des axes prioritaires
- ✅ Optimisation du réseau
- ✅ Prévision de la demande

---

## 📈 Évolutivité et Futur

### Fonctionnalités Actuelles
- ✅ Réservation en ligne
- ✅ Paiement mobile money
- ✅ Validation QR code
- ✅ Système d'avis
- ✅ Dashboard admin
- ✅ Multi-compagnies
- ✅ Multi-villes

### Roadmap Futur
- 🔄 Intégration avec les systèmes gouvernementaux
- 🔄 Facturation automatique pour les autorités
- 🔄 Système de tickets de bus urbains
- 🔄 Intégration GPS temps réel
- 🔄 Alertes de sécurité
- 🔄 Analytics avancés avec IA
- 🔄 Portail partenaire pour les banques

---

## 📞 Contact et Support

### Pour les Autorités
- **Documentation technique** : Disponible sur demande
- **Accès dashboard de supervision** : Sur autorisation
- **Rapports personnalisés** : Générés automatiquement
- **Support dédié** : Équipe technique disponible

### Points d'Intégration
- **Ministère des Transports** : Accès aux données globales
- **Direction Générale des Impôts** : Données fiscales
- **Police/Gendarmerie** : Accès en cas d'urgence
- **Banques et Opérateurs Mobile** : Intégration paiements

---

## 📝 Conclusion

TransportCI représente une solution moderne, transparente et sécurisée pour la gestion du transport de voyageurs en Côte d'Ivoire. Elle offre aux autorités :

1. **Visibilité complète** sur le secteur
2. **Outils de contrôle** efficaces
3. **Données fiables** pour la prise de décision
4. **Conformité** aux normes internationales
5. **Scalabilité** pour accompagner la croissance

Le système est prêt à être déployé et peut être adapté aux besoins spécifiques des autorités ivoiriennes.

---

**Document préparé par l'équipe technique TransportCI**
**Date : 15 Octobre 2026**
**Version : 1.0**
