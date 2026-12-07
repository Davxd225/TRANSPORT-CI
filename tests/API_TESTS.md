# 🧪 Phase 4 : Collection de Tests API

## 📋 Table des Matières
1. [Tests de Connexion (Login)](#1-tests-de-connexion)
2. [Tests Admin Ville](#2-tests-admin-ville)
3. [Tests Chef de Gare](#3-tests-chef-de-gare)
4. [Tests Guichetier (Scan)](#4-tests-guichetier)
5. [Tests d'Erreurs et Sécurité](#5-tests-derreurs-et-sécurité)

---

## 1. Tests de Connexion

### 1.1 Login Admin Ville

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin_abidjan@transportci.com",
    "password": "Admin123!@"
  }'
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "email": "admin_abidjan@transportci.com",
    "role": "admin_ville",
    "ville_id": 1,
    "ville_name": "Abidjan",
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "expires_in": 3600
  }
}
```

### 1.2 Login Chef de Gare

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "chef_gare_1@transportci.com",
    "password": "Chef123!@"
  }'
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_id": 5,
    "email": "chef_gare_1@transportci.com",
    "role": "chef_gare",
    "gare_id": 1,
    "gare_name": "Gare Abidjan Central",
    "ville_id": 1,
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "expires_in": 3600
  }
}
```

### 1.3 Login Guichetier

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "guichetier_1@transportci.com",
    "password": "Guichetier123!@"
  }'
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_id": 10,
    "email": "guichetier_1@transportci.com",
    "role": "guichetier",
    "gare_id": 1,
    "gare_name": "Gare Abidjan Central",
    "ville_id": 1,
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "expires_in": 3600
  }
}
```

### 1.4 Login Échoué (Mot de passe incorrect)

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin_abidjan@transportci.com",
    "password": "MotDePasseIncorrect"
  }'
```

**Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Identifiants invalides",
  "code": 401
}
```

---

## 2. Tests Admin Ville

### 2.1 Créer un Chef de Gare (Admin Ville Abidjan)

**Récupère d'abord le token Admin Ville:**
```bash
TOKEN=$(curl -s -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin_abidjan@transportci.com","password":"Admin123!@"}' \
  | jq -r '.data.token')

echo "Token: $TOKEN"
```

**Puis crée un Chef de Gare:**
```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "email": "nouveau_chef@transportci.com",
    "nom": "DUPONT",
    "prenoms": "Thomas",
    "telephone": "+225 07 12 34 56 78",
    "gare_id": 1
  }'
```

**Réponse Attendue (201 Created):**
```json
{
  "success": true,
  "data": {
    "user_id": 15,
    "email": "nouveau_chef@transportci.com",
    "nom": "DUPONT",
    "prenoms": "Thomas",
    "role": "chef_gare",
    "gare_id": 1,
    "ville_id": 1,
    "created_at": "2026-09-01T10:30:00Z",
    "password_reset_token": "tok_abc123def456...",
    "password_reset_url": "http://localhost:5175/set-password?token=tok_abc123def456..."
  },
  "message": "Chef de gare créé avec succès. Email envoyé."
}
```

### 2.2 Lister tous les Chefs de Gare d'une Ville

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer $TOKEN"
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "user_id": 5,
      "email": "chef_gare_1@transportci.com",
      "nom": "MARTIN",
      "prenoms": "Jean",
      "role": "chef_gare",
      "gare_id": 1,
      "gare_name": "Gare Abidjan Central",
      "ville_id": 1,
      "status": "actif",
      "created_at": "2026-01-15T08:00:00Z",
      "last_login": "2026-09-01T10:15:00Z"
    },
    {
      "user_id": 6,
      "email": "chef_gare_2@transportci.com",
      "nom": "LAURENT",
      "prenoms": "Marie",
      "role": "chef_gare",
      "gare_id": 2,
      "gare_name": "Gare Abidjan Port",
      "ville_id": 1,
      "status": "actif",
      "created_at": "2026-01-16T08:00:00Z",
      "last_login": "2026-08-31T15:45:00Z"
    }
  ]
}
```

### 2.3 Éditer un Chef de Gare

```bash
curl -X PUT http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare/5 \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "email": "chef_updated@transportci.com",
    "nom": "MARTIN",
    "prenoms": "Jean",
    "telephone": "+225 07 99 88 77 66",
    "gare_id": 2
  }'
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_id": 5,
    "email": "chef_updated@transportci.com",
    "nom": "MARTIN",
    "prenoms": "Jean",
    "telephone": "+225 07 99 88 77 66",
    "gare_id": 2,
    "updated_at": "2026-09-01T10:35:00Z"
  }
}
```

### 2.4 Supprimer un Chef de Gare

```bash
curl -X DELETE http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare/15 \
  -H "Authorization: Bearer $TOKEN"
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "message": "Chef de gare supprimé avec succès"
}
```

---

## 3. Tests Chef de Gare

### 3.1 Login Chef de Gare et récupération Token

```bash
CHEF_TOKEN=$(curl -s -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{"email":"chef_gare_1@transportci.com","password":"Chef123!@"}' \
  | jq -r '.data.token')
```

### 3.2 Créer un Guichetier (Chef de Gare)

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=chef-gare/guichetiers \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $CHEF_TOKEN" \
  -d '{
    "email": "nouveau_guichetier@transportci.com",
    "nom": "KONE",
    "prenoms": "Sékou",
    "telephone": "+225 07 55 66 77 88"
  }'
```

**Réponse Attendue (201 Created):**
```json
{
  "success": true,
  "data": {
    "user_id": 20,
    "email": "nouveau_guichetier@transportci.com",
    "nom": "KONE",
    "prenoms": "Sékou",
    "role": "guichetier",
    "gare_id": 1,
    "status": "actif",
    "created_at": "2026-09-01T10:40:00Z",
    "password_reset_token": "tok_xyz789...",
    "password_reset_url": "http://localhost:5175/set-password?token=tok_xyz789..."
  },
  "message": "Guichetier créé avec succès. Email envoyé."
}
```

### 3.3 Lister tous les Guichetiers d'une Gare

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=chef-gare/guichetiers \
  -H "Authorization: Bearer $CHEF_TOKEN"
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "user_id": 10,
      "email": "guichetier_1@transportci.com",
      "nom": "TRAORE",
      "prenoms": "Yacine",
      "role": "guichetier",
      "gare_id": 1,
      "status": "actif",
      "created_at": "2026-01-20T08:00:00Z",
      "last_login": "2026-09-01T09:15:00Z"
    }
  ]
}
```

---

## 4. Tests Guichetier (Scan)

### 4.1 Valider un Billet par QR Code

```bash
GUICHETIER_TOKEN=$(curl -s -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{"email":"guichetier_1@transportci.com","password":"Guichetier123!@"}' \
  | jq -r '.data.token')

curl -X POST http://localhost/TransportCI/public/index.php?url=guichetier/scan \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $GUICHETIER_TOKEN" \
  -d '{
    "qr_payload": "QR-2026-0001",
    "gare_id": 1
  }'
```

**Réponse Attendue (200 OK - Billet valide):**
```json
{
  "success": true,
  "status": "success",
  "data": {
    "ticket_id": 100,
    "reservation_number": "RES-2026-001",
    "client_name": "KOFFI Abi",
    "route": "Abidjan → Yamoussoukro",
    "departure_time": "2026-09-01T14:30:00Z",
    "seat_number": "12A",
    "validated_at": "2026-09-01T10:50:00Z",
    "guichetier_name": "TRAORE Yacine"
  }
}
```

### 4.2 Valider un Billet Déjà Scanné (Erreur)

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=guichetier/scan \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $GUICHETIER_TOKEN" \
  -d '{
    "qr_payload": "QR-2026-0001",
    "gare_id": 1
  }'
```

**Réponse Attendue (409 Conflict - Déjà scanné):**
```json
{
  "success": false,
  "status": "already_scanned",
  "error": "Ce billet a déjà été validé",
  "data": {
    "ticket_id": 100,
    "first_validation": "2026-09-01T10:50:00Z",
    "first_guichetier": "TRAORE Yacine"
  },
  "code": 409
}
```

### 4.3 Valider un QR Code Invalide

```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=guichetier/scan \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $GUICHETIER_TOKEN" \
  -d '{
    "qr_payload": "QR-INVALIDE-999",
    "gare_id": 1
  }'
```

**Réponse Attendue (404 Not Found):**
```json
{
  "success": false,
  "status": "invalid",
  "error": "Billet non trouvé ou invalide",
  "code": 404
}
```

### 4.4 Historique des Validations

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=guichetier/validation-history?limit=20&offset=0 \
  -H "Authorization: Bearer $GUICHETIER_TOKEN"
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "total": 45,
    "limit": 20,
    "offset": 0,
    "validations": [
      {
        "validation_id": 200,
        "ticket_id": 100,
        "reservation_number": "RES-2026-001",
        "client_name": "KOFFI Abi",
        "route": "Abidjan → Yamoussoukro",
        "validated_at": "2026-09-01T10:50:00Z",
        "status": "success"
      },
      {
        "validation_id": 199,
        "ticket_id": 101,
        "reservation_number": "RES-2026-002",
        "client_name": "DIALLO Fatima",
        "route": "Abidjan → Bouaké",
        "validated_at": "2026-09-01T10:45:00Z",
        "status": "success"
      }
    ]
  }
}
```

### 4.5 Statistiques Journalières

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=guichetier/stats \
  -H "Authorization: Bearer $GUICHETIER_TOKEN"
```

**Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "date": "2026-09-01",
    "gare_name": "Gare Abidjan Central",
    "total_validations": 45,
    "successful": 43,
    "already_scanned": 1,
    "invalid": 1,
    "errors": 0
  }
}
```

---

## 5. Tests d'Erreurs et Sécurité

### 5.1 Accès sans Token

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare
```

**Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Token d'authentification manquant",
  "code": 401
}
```

### 5.2 Token Expiré

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...EXPIRED_TOKEN"
```

**Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Token expiré",
  "code": 401
}
```

### 5.3 Permissions Insuffisantes (Guichetier accède Admin)

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer $GUICHETIER_TOKEN"
```

**Réponse Attendue (403 Forbidden):**
```json
{
  "success": false,
  "error": "Accès refusé. Seuls les Admin Ville peuvent accéder à cette ressource.",
  "required_role": "admin_ville",
  "user_role": "guichetier",
  "code": 403
}
```

### 5.4 IDOR : Chef de Gare tente d'accéder à une autre Gare

```bash
# Chef de Gare de la Gare 1 tente d'accéder à la Gare 2
curl -X GET http://localhost/TransportCI/public/index.php?url=chef-gare/guichetiers?gare_id=2 \
  -H "Authorization: Bearer $CHEF_TOKEN"
```

**Réponse Attendue (403 Forbidden):**
```json
{
  "success": false,
  "error": "Vous n'avez pas accès à cette gare",
  "code": 403
}
```

### 5.5 Admin Ville (Abidjan) crée un Chef dans une Ville différente (Bouaké)

```bash
# Admin Abidjan (ville_id=1) tente de créer un chef pour Bouaké (gare_id=3, ville_id=2)
curl -X POST http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "email": "chef_bouake@transportci.com",
    "nom": "AUTRE",
    "prenoms": "Admin",
    "telephone": "+225 07 11 22 33 44",
    "gare_id": 3
  }'
```

**Réponse Attendue (403 Forbidden - IDOR Prevention):**
```json
{
  "success": false,
  "error": "Vous ne pouvez créer que des chefs dans votre propre ville",
  "user_ville_id": 1,
  "target_ville_id": 2,
  "code": 403
}
```

### 5.6 Header Authorization Malformé

```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: InvalidFormat $TOKEN"
```

**Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Format d'authentification invalide. Utilisez: Authorization: Bearer <token>",
  "code": 401
}
```

---

## 📝 Script de Test Automatisé (Bash)

Créez un fichier `tests/run_tests.sh`:

```bash
#!/bin/bash

API_URL="http://localhost/TransportCI/public/index.php"
ADMIN_EMAIL="admin_abidjan@transportci.com"
ADMIN_PASS="Admin123!@"

# Couleurs
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo "🧪 Démarrage des tests API TransportCI..."
echo ""

# Test 1: Login
echo -e "${YELLOW}Test 1: Login Admin Ville${NC}"
LOGIN_RESPONSE=$(curl -s -X POST "$API_URL?url=login" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"$ADMIN_EMAIL\",\"password\":\"$ADMIN_PASS\"}")

TOKEN=$(echo $LOGIN_RESPONSE | jq -r '.data.token' 2>/dev/null)

if [ ! -z "$TOKEN" ] && [ "$TOKEN" != "null" ]; then
    echo -e "${GREEN}✓ Login réussi${NC}"
    echo "  Token: ${TOKEN:0:50}..."
else
    echo -e "${RED}✗ Login échoué${NC}"
    echo $LOGIN_RESPONSE
    exit 1
fi

echo ""

# Test 2: Récupérer les chefs de gare
echo -e "${YELLOW}Test 2: Récupérer les chefs de gare${NC}"
CHEFS_RESPONSE=$(curl -s -X GET "$API_URL?url=admin-ville/chefs-gare" \
  -H "Authorization: Bearer $TOKEN")

CHEF_COUNT=$(echo $CHEFS_RESPONSE | jq '.data | length' 2>/dev/null)

if [ "$CHEF_COUNT" -gt 0 ]; then
    echo -e "${GREEN}✓ Chefs récupérés: $CHEF_COUNT${NC}"
else
    echo -e "${RED}✗ Erreur: Aucun chef trouvé${NC}"
fi

echo ""

# Test 3: Créer un chef (avec email unique)
echo -e "${YELLOW}Test 3: Créer un nouveau chef de gare${NC}"
NEW_EMAIL="test_chef_$(date +%s)@transportci.com"
CREATE_RESPONSE=$(curl -s -X POST "$API_URL?url=admin-ville/chefs-gare" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d "{
    \"email\":\"$NEW_EMAIL\",
    \"nom\":\"TEST\",
    \"prenoms\":\"Chef\",
    \"telephone\":\"+225 07 00 00 00 00\",
    \"gare_id\":1
  }")

NEW_CHEF_ID=$(echo $CREATE_RESPONSE | jq -r '.data.user_id' 2>/dev/null)

if [ ! -z "$NEW_CHEF_ID" ] && [ "$NEW_CHEF_ID" != "null" ]; then
    echo -e "${GREEN}✓ Chef créé: ID $NEW_CHEF_ID${NC}"
else
    echo -e "${RED}✗ Erreur création chef${NC}"
    echo $CREATE_RESPONSE
fi

echo ""
echo -e "${GREEN}✅ Tests terminés!${NC}"
```

**Exécution:**
```bash
chmod +x tests/run_tests.sh
./tests/run_tests.sh
```

---

## 🎯 Résumé des Endpoints Testés

| Méthode | Endpoint | Rôle Requis | Statut |
|---------|----------|------------|--------|
| POST | `/api/login` | Public | ✅ |
| POST | `/api/admin-ville/chefs-gare` | admin_ville | ✅ |
| GET | `/api/admin-ville/chefs-gare` | admin_ville | ✅ |
| PUT | `/api/admin-ville/chefs-gare/{id}` | admin_ville | ✅ |
| DELETE | `/api/admin-ville/chefs-gare/{id}` | admin_ville | ✅ |
| POST | `/api/chef-gare/guichetiers` | chef_gare | ✅ |
| GET | `/api/chef-gare/guichetiers` | chef_gare | ✅ |
| POST | `/api/guichetier/scan` | guichetier | ✅ |
| GET | `/api/guichetier/validation-history` | guichetier | ✅ |
| GET | `/api/guichetier/stats` | guichetier | ✅ |

---

**📌 Notes Importantes:**

- Remplacez `http://localhost/` par votre domaine en production
- Gardez les tokens sécurisés (ne les partagez jamais)
- Testez toujours avec des données de test avant la production
- Utilisez HTTPS en production (pas HTTP)
