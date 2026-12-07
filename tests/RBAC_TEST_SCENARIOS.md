# 🔐 Scénarios de Tests RBAC - Sécurité

## 📋 Table des Matières

1. [Failles IDOR (Insecure Direct Object Reference)](#1-failles-idor)
2. [Escalade de Privilèges](#2-escalade-de-privilèges)
3. [Restriction Géographique](#3-restriction-géographique)
4. [Contrôle d'Accès Basé sur les Rôles](#4-contrôle-daccès-basé-sur-les-rôles)
5. [Tests de Tokens](#5-tests-de-tokens)
6. [Cas Limites et Erreurs](#6-cas-limites-et-erreurs)

---

## 1. Failles IDOR (Insecure Direct Object Reference)

### ❌ Scénario 1.1 : Admin Ville tente d'accéder à un Chef d'une autre Ville

**Contexte:**
- Admin Abidjan (user_id=1, ville_id=1)
- Chef de Gare MARTIN (user_id=5, ville_id=1, gare_id=1)
- Chef de Gare SORO (user_id=8, ville_id=2, gare_id=3) ← Autre ville

**Test cURL:**
```bash
# 1. Login Admin Abidjan
ADMIN_TOKEN=$(curl -s -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin_abidjan@transportci.com","password":"Admin123!@"}' \
  | jq -r '.data.token')

# 2. Tenter de RÉCUPÉRER les détails du Chef de Bouaké (ID 8)
curl -X GET "http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare/8" \
  -H "Authorization: Bearer $ADMIN_TOKEN"
```

**❌ Réponse Attendue (403 Forbidden - IDOR Prevention):**
```json
{
  "success": false,
  "error": "Vous n'avez pas accès à cette ressource",
  "code": 403
}
```

**✅ Contrôle côté Serveur (dans TicketValidationController.php):**
```php
public function getChefGare($chefId)
{
    $rbac = new RBACMiddleware($this->pdo);
    $rbac->authorize('GET', 'admin-ville/chefs-gare', $chefId);
    
    $userRole = $rbac->getUserRole();
    
    if ($userRole === 'admin_ville') {
        $userVilleId = $rbac->getVilleId();
        
        // Vérifier que le chef appartient à la même ville
        $stmt = $this->pdo->prepare('
            SELECT ville_id FROM users 
            WHERE user_id = ? AND role = "chef_gare"
        ');
        $stmt->execute([$chefId]);
        $chef = $stmt->fetch();
        
        if (!$chef || $chef['ville_id'] != $userVilleId) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Vous n\'avez pas accès à cette ressource'
            ]);
            exit;
        }
    }
    
    // Récupérer les données du chef
    // ...
}
```

---

### ❌ Scénario 1.2 : Chef de Gare tente de modifier un Guichetier d'une autre Gare

**Contexte:**
- Chef MARTIN (user_id=5, gare_id=1)
- Guichetier TRAORE (user_id=10, gare_id=1) ← Même gare
- Guichetier DIALLO (user_id=12, gare_id=2) ← Autre gare

**Test cURL:**
```bash
# 1. Login Chef MARTIN (gare 1)
CHEF_TOKEN=$(curl -s -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{"email":"chef_gare_1@transportci.com","password":"Chef123!@"}' \
  | jq -r '.data.token')

# 2. Tenter de MODIFIER le Guichetier de la Gare 2 (ID 12)
curl -X PUT "http://localhost/TransportCI/public/index.php?url=chef-gare/guichetiers/12" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $CHEF_TOKEN" \
  -d '{
    "email": "diallo_modified@transportci.com",
    "status": "inactif"
  }'
```

**❌ Réponse Attendue (403 Forbidden):**
```json
{
  "success": false,
  "error": "Vous n'avez pas accès à cette ressource",
  "code": 403
}
```

---

### ✅ Scénario 1.3 : Chef de Gare accède correctement aux Guichetiers de sa Gare

**Test cURL:**
```bash
# Tenter de MODIFIER le Guichetier de la MÊME Gare (ID 10)
curl -X PUT "http://localhost/TransportCI/public/index.php?url=chef-gare/guichetiers/10" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $CHEF_TOKEN" \
  -d '{
    "email": "traore_new@transportci.com",
    "telephone": "+225 07 99 99 99 99"
  }'
```

**✅ Réponse Attendue (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_id": 10,
    "email": "traore_new@transportci.com",
    "nom": "TRAORE",
    "prenoms": "Yacine",
    "gare_id": 1,
    "updated_at": "2026-09-01T11:00:00Z"
  }
}
```

---

## 2. Escalade de Privilèges

### ❌ Scénario 2.1 : Guichetier tente de créer un autre Guichetier

**Contexte:**
- Guichetier TRAORE (user_id=10, gare_id=1)
- Tentative de créer un nouveau Guichetier

**Test cURL:**
```bash
# 1. Login Guichetier
GUICHETIER_TOKEN=$(curl -s -X POST http://localhost/TransportCI/public/index.php?url=login \
  -H "Content-Type: application/json" \
  -d '{"email":"guichetier_1@transportci.com","password":"Guichetier123!@"}' \
  | jq -r '.data.token')

# 2. Tenter de CRÉER un autre Guichetier
curl -X POST http://localhost/TransportCI/public/index.php?url=chef-gare/guichetiers \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $GUICHETIER_TOKEN" \
  -d '{
    "email": "nouveau_guichetier@transportci.com",
    "nom": "NOUVEAU",
    "prenoms": "Guichetier",
    "telephone": "+225 07 11 11 11 11"
  }'
```

**❌ Réponse Attendue (403 Forbidden):**
```json
{
  "success": false,
  "error": "Accès refusé. Seuls les Chef de Gare peuvent créer des Guichetiers.",
  "required_role": "chef_gare",
  "user_role": "guichetier",
  "code": 403
}
```

---

### ❌ Scénario 2.2 : Chef de Gare tente de créer un Admin Ville

**Test cURL:**
```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $CHEF_TOKEN" \
  -d '{
    "email": "faux_admin@transportci.com",
    "nom": "FAUX",
    "prenoms": "Admin",
    "telephone": "+225 07 22 22 22 22",
    "gare_id": 1
  }'
```

**❌ Réponse Attendue (403 Forbidden):**
```json
{
  "success": false,
  "error": "Accès refusé. Seuls les Admin Ville peuvent créer des Chefs de Gare.",
  "required_role": "admin_ville",
  "user_role": "chef_gare",
  "code": 403
}
```

---

### ❌ Scénario 2.3 : Guichetier tente d'accéder aux statistiques (Admin)

**Test cURL:**
```bash
curl -X GET "http://localhost/TransportCI/public/index.php?url=admin-ville/stats" \
  -H "Authorization: Bearer $GUICHETIER_TOKEN"
```

**❌ Réponse Attendue (403 Forbidden):**
```json
{
  "success": false,
  "error": "Accès refusé. Seuls les Admin Ville peuvent accéder à cette ressource.",
  "required_role": "admin_ville",
  "user_role": "guichetier",
  "code": 403
}
```

---

## 3. Restriction Géographique

### ❌ Scénario 3.1 : Admin Abidjan crée un Chef à Bouaké

**Contexte:**
- Admin Abidjan (ville_id=1)
- Gare Abidjan Central (gare_id=1, ville_id=1)
- Gare Bouaké (gare_id=3, ville_id=2) ← Autre ville

**Test cURL:**
```bash
curl -X POST http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -d '{
    "email": "chef_bouake@transportci.com",
    "nom": "NOUVEAU",
    "prenoms": "Chef",
    "telephone": "+225 07 33 33 33 33",
    "gare_id": 3
  }'
```

**❌ Réponse Attendue (403 Forbidden - Géographie Violation):**
```json
{
  "success": false,
  "error": "Vous ne pouvez créer que des chefs dans votre propre ville",
  "user_ville_id": 1,
  "target_ville_id": 2,
  "code": 403
}
```

**✅ Vérification côté Serveur:**
```php
public function createChefGare($data)
{
    $rbac = new RBACMiddleware($this->pdo);
    $rbac->authorize('POST', 'admin-ville/chefs-gare');
    
    $userVilleId = $rbac->getVilleId();
    $gareId = $data['gare_id'];
    
    // Vérifier que la gare appartient à la ville de l'admin
    $stmt = $this->pdo->prepare('
        SELECT ville_id FROM gares 
        WHERE gare_id = ?
    ');
    $stmt->execute([$gareId]);
    $gare = $stmt->fetch();
    
    if (!$gare || $gare['ville_id'] != $userVilleId) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Vous ne pouvez créer que des chefs dans votre propre ville',
            'user_ville_id' => $userVilleId,
            'target_ville_id' => $gare['ville_id'] ?? null
        ]);
        exit;
    }
    
    // Créer le chef...
}
```

---

## 4. Contrôle d'Accès Basé sur les Rôles

### Test Matrice RBAC

| Rôle | Ressource | GET | POST | PUT | DELETE | Restriction |
|------|-----------|-----|------|-----|--------|------------|
| Assistant | admin-ville/* | ✅ | ✅ | ✅ | ✅ | Aucune |
| Assistant | chef-gare/* | ✅ | ✅ | ✅ | ✅ | Aucune |
| Assistant | guichetier/* | ✅ | ✅ | ✅ | ✅ | Aucune |
| Admin Ville | admin-ville/* | ✅ | ✅ | ✅ | ✅ | Sa ville seulement |
| Admin Ville | chef-gare/* | ❌ | ❌ | ❌ | ❌ | Non autorisé |
| Admin Ville | guichetier/* | ❌ | ❌ | ❌ | ❌ | Non autorisé |
| Chef de Gare | admin-ville/* | ❌ | ❌ | ❌ | ❌ | Non autorisé |
| Chef de Gare | chef-gare/* | ✅ | ✅ | ✅ | ✅ | Sa gare seulement |
| Chef de Gare | guichetier/* | ✅ | ✅ | ✅ | ✅ | Sa gare seulement |
| Guichetier | admin-ville/* | ❌ | ❌ | ❌ | ❌ | Non autorisé |
| Guichetier | chef-gare/* | ❌ | ❌ | ❌ | ❌ | Non autorisé |
| Guichetier | guichetier/scan | ✅ | ✅ | ❌ | ❌ | Sa gare seulement |

---

## 5. Tests de Tokens

### ❌ Scénario 5.1 : Accès sans Token

**Test cURL:**
```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare
```

**❌ Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Token d'authentification manquant",
  "code": 401
}
```

---

### ❌ Scénario 5.2 : Token Expiré

**Contexte:**
- Token créé à 10:00
- Expiration: 3600 secondes (1 heure)
- Tentative d'accès à 11:15 ← Expiré

**Test cURL:**
```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...EXPIRED_TOKEN"
```

**❌ Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Token expiré",
  "code": 401
}
```

---

### ❌ Scénario 5.3 : Token Malformé

**Test cURL:**
```bash
# Format invalide
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: InvalidFormat token123"

# Ou Bearer sans token
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer"
```

**❌ Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Format d'authentification invalide. Utilisez: Authorization: Bearer <token>",
  "code": 401
}
```

---

### ❌ Scénario 5.4 : Token Falsifié

**Test cURL:**
```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VyX2lkIjo5OTksImVtYWlsIjoiZmF1eEB0ZXN0LmNvbSIsImV4cCI6OTk5OTk5OTk5OX0.fake_signature"
```

**❌ Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Signature du token invalide",
  "code": 401
}
```

---

## 6. Cas Limites et Erreurs

### Scénario 6.1 : Compte Utilisateur Désactivé

**Contexte:**
- Guichetier TRAORE (user_id=10, status="inactif")

**Test cURL:**
```bash
# Le token a été créé quand le compte était actif
# Mais l'admin l'a désactivé entretemps
curl -X POST http://localhost/TransportCI/public/index.php?url=guichetier/scan \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $VALID_GUICHETIER_TOKEN" \
  -d '{
    "qr_payload": "QR-2026-0001",
    "gare_id": 1
  }'
```

**❌ Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Compte utilisateur désactivé",
  "code": 401
}
```

---

### Scénario 6.2 : Utilisateur Supprimé

**Contexte:**
- Utilisateur avait l'ID 99 (supprimé de la base de données)
- Son token est encore techniquement valide

**Test cURL:**
```bash
curl -X GET http://localhost/TransportCI/public/index.php?url=admin-ville/chefs-gare \
  -H "Authorization: Bearer $TOKEN_DELETED_USER"
```

**❌ Réponse Attendue (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Utilisateur non trouvé",
  "code": 401
}
```

---

## 📊 Script de Test Automatisé (RBAC)

**Créez:** `tests/rbac_tests.sh`

```bash
#!/bin/bash

API_URL="http://localhost/TransportCI/public/index.php"

# Couleurs
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Compteurs
TOTAL_TESTS=0
PASSED_TESTS=0
FAILED_TESTS=0

# Fonction: Tester une permission (doit échouer)
test_deny() {
    local name="$1"
    local method="$2"
    local endpoint="$3"
    local token="$4"
    local data="$5"
    local expected_code="$6"

    ((TOTAL_TESTS++))

    if [ "$method" = "GET" ]; then
        response=$(curl -s -w "\n%{http_code}" -X GET "$API_URL?url=$endpoint" \
            -H "Authorization: Bearer $token")
    else
        response=$(curl -s -w "\n%{http_code}" -X POST "$API_URL?url=$endpoint" \
            -H "Content-Type: application/json" \
            -H "Authorization: Bearer $token" \
            -d "$data")
    fi

    http_code=$(echo "$response" | tail -n1)
    body=$(echo "$response" | head -n-1)

    if [ "$http_code" = "$expected_code" ]; then
        echo -e "${GREEN}✓ $name (HTTP $http_code)${NC}"
        ((PASSED_TESTS++))
    else
        echo -e "${RED}✗ $name (Expected $expected_code, got $http_code)${NC}"
        echo "  Response: $body" | head -c 100
        echo ""
        ((FAILED_TESTS++))
    fi
}

echo -e "${BLUE}=== Tests RBAC TransportCI ===${NC}\n"

# ========== LOGIN CREDENTIALS ==========
echo -e "${YELLOW}1. Récupération des tokens${NC}"

ADMIN_TOKEN=$(curl -s -X POST "$API_URL?url=login" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin_abidjan@transportci.com","password":"Admin123!@"}' \
  | jq -r '.data.token')

CHEF_TOKEN=$(curl -s -X POST "$API_URL?url=login" \
  -H "Content-Type: application/json" \
  -d '{"email":"chef_gare_1@transportci.com","password":"Chef123!@"}' \
  | jq -r '.data.token')

GUICHETIER_TOKEN=$(curl -s -X POST "$API_URL?url=login" \
  -H "Content-Type: application/json" \
  -d '{"email":"guichetier_1@transportci.com","password":"Guichetier123!@"}' \
  | jq -r '.data.token')

echo -e "  Admin Token: ${ADMIN_TOKEN:0:30}...\n"

# ========== TESTS ==========

echo -e "${YELLOW}2. Tests de Permissions Basiques${NC}"

# Guichetier ne peut pas accéder à admin-ville
test_deny "Guichetier accède admin-ville (DENY)" \
    "GET" "admin-ville/chefs-gare" "$GUICHETIER_TOKEN" "" "403"

# Chef ne peut pas accéder à admin-ville
test_deny "Chef accède admin-ville (DENY)" \
    "GET" "admin-ville/chefs-gare" "$CHEF_TOKEN" "" "403"

echo ""
echo -e "${YELLOW}3. Tests IDOR${NC}"

# Admin tente d'accéder à un chef d'une autre ville
test_deny "Admin Abidjan accède Chef Bouaké (DENY)" \
    "GET" "admin-ville/chefs-gare/8" "$ADMIN_TOKEN" "" "403"

echo ""
echo -e "${YELLOW}4. Tests d'Authentification${NC}"

# Accès sans token
test_deny "Accès sans token (DENY)" \
    "GET" "admin-ville/chefs-gare" "" "" "401"

# Token expiré
test_deny "Token expiré (DENY)" \
    "GET" "admin-ville/chefs-gare" "expired_token_123" "" "401"

# ========== RÉSUMÉ ==========
echo ""
echo -e "${BLUE}=== Résumé ===${NC}"
echo "Total: $TOTAL_TESTS"
echo -e "Réussis: ${GREEN}$PASSED_TESTS${NC}"
echo -e "Échoués: ${RED}$FAILED_TESTS${NC}"

if [ $FAILED_TESTS -eq 0 ]; then
    echo -e "\n${GREEN}✅ Tous les tests RBAC sont passés!${NC}"
    exit 0
else
    echo -e "\n${RED}❌ Certains tests ont échoué${NC}"
    exit 1
fi
```

**Exécution:**
```bash
chmod +x tests/rbac_tests.sh
./tests/rbac_tests.sh
```

---

## 🚨 Résumé des Failles Prévenues

| Faille | Prévention | Statut |
|--------|-----------|--------|
| **IDOR** | Vérifier la ville/gare avant d'accéder aux ressources | ✅ |
| **Escalade de privilèges** | Matrice RBAC stricte | ✅ |
| **Tokens expirés** | Vérifier `exp` du JWT | ✅ |
| **Tokens falsifiés** | Valider la signature JWT | ⏳ En prod |
| **Compte désactivé** | Vérifier `status` avant chaque requête | ✅ |
| **Accès sans auth** | Middleware obligatoire | ✅ |
| **Restriction géographique** | Vérifier ville_id/gare_id | ✅ |

---

## 📌 Déploiement de la Sécurité

Pour utiliser le middleware dans votre contrôleur:

```php
<?php
require_once __DIR__ . '/../middleware/RBACMiddleware.php';

class AdminVilleController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function listChefs() {
        $rbac = new RBACMiddleware($this->pdo);
        $rbac->authorize('GET', 'admin-ville/chefs-gare');
        
        // Récupérer l'ID de la ville de l'admin
        $villeId = $rbac->getVilleId();
        
        // Récupérer uniquement les chefs de cette ville
        $stmt = $this->pdo->prepare('
            SELECT * FROM users 
            WHERE role = "chef_gare" AND ville_id = ?
        ');
        $stmt->execute([$villeId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
```

**Voilà!** Vos routes sont maintenant sécurisées! 🔐
