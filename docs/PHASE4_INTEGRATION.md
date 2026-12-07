# 🔌 Phase 4 : Guide d'Intégration dans public/index.php

## 📝 Vue d'ensemble

Ce guide explique comment intégrer le middleware RBAC dans votre API Router (`public/index.php`).

---

## 1. Modifier public/index.php

### Étape 1: Importer le Middleware

**Ajouter en haut du fichier:**

```php
<?php
// Autoload Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// ✅ IMPORTER LE MIDDLEWARE RBAC
require_once __DIR__ . '/../middleware/RBACMiddleware.php';

// Importer le service d'email
require_once __DIR__ . '/../services/EmailService.php';

// Connexion à la base de données (existant)
$pdo = new PDO(
    "mysql:host=" . $_ENV['DB_HOST'] . ";dbname=" . $_ENV['DB_NAME'],
    $_ENV['DB_USER'],
    $_ENV['DB_PASSWORD'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Récupérer la route demandée
$request_method = $_SERVER['REQUEST_METHOD'];
$url = isset($_GET['url']) ? $_GET['url'] : '';

?>
```

---

### Étape 2: Ajouter les Routes RBAC Protégées

**Ajouter après la récupération de l'URL:**

```php
<?php

// =====================================================
// 🔐 ENDPOINTS AUTHENTIFIÉS (RBAC Protection)
// =====================================================

// AUTHENTIFICATION (Public - pas de token requis)
if ($request_method === 'POST' && $url === 'login') {
    require_once __DIR__ . '/../controllers/AuthController.php';
    $controller = new AuthController($pdo);
    $controller->login();
}

// =====================================================
// ADMIN VILLE (role: admin_ville)
// =====================================================

elseif (strpos($url, 'admin-ville') === 0) {
    $rbac = new RBACMiddleware($pdo);
    $rbac->authorize($request_method, 'admin-ville/chefs-gare');
    
    require_once __DIR__ . '/../controllers/AdminVilleController.php';
    $controller = new AdminVilleController($pdo, $rbac);
    
    // Lister les chefs
    if ($request_method === 'GET' && $url === 'admin-ville/chefs-gare') {
        $controller->listChefs();
    }
    // Créer un chef
    elseif ($request_method === 'POST' && $url === 'admin-ville/chefs-gare') {
        $data = json_decode(file_get_contents('php://input'), true);
        $controller->createChef($data);
    }
    // Modifier un chef
    elseif ($request_method === 'PUT' && preg_match('/^admin-ville\/chefs-gare\/(\d+)$/', $url, $m)) {
        $chefId = $m[1];
        $data = json_decode(file_get_contents('php://input'), true);
        $controller->updateChef($chefId, $data);
    }
    // Supprimer un chef
    elseif ($request_method === 'DELETE' && preg_match('/^admin-ville\/chefs-gare\/(\d+)$/', $url, $m)) {
        $chefId = $m[1];
        $controller->deleteChef($chefId);
    }
}

// =====================================================
// CHEF DE GARE (role: chef_gare)
// =====================================================

elseif (strpos($url, 'chef-gare') === 0) {
    $rbac = new RBACMiddleware($pdo);
    $rbac->authorize($request_method, 'chef-gare/guichetiers');
    
    require_once __DIR__ . '/../controllers/ChefGareController.php';
    $controller = new ChefGareController($pdo, $rbac);
    
    // Lister les guichetiers
    if ($request_method === 'GET' && $url === 'chef-gare/guichetiers') {
        $controller->listGuichetiers();
    }
    // Créer un guichetier
    elseif ($request_method === 'POST' && $url === 'chef-gare/guichetiers') {
        $data = json_decode(file_get_contents('php://input'), true);
        $controller->createGuichetier($data);
    }
    // Modifier un guichetier
    elseif ($request_method === 'PUT' && preg_match('/^chef-gare\/guichetiers\/(\d+)$/', $url, $m)) {
        $guichId = $m[1];
        $data = json_decode(file_get_contents('php://input'), true);
        $controller->updateGuichetier($guichId, $data);
    }
    // Supprimer un guichetier
    elseif ($request_method === 'DELETE' && preg_match('/^chef-gare\/guichetiers\/(\d+)$/', $url, $m)) {
        $guichId = $m[1];
        $controller->deleteGuichetier($guichId);
    }
}

// =====================================================
// GUICHETIER (role: guichetier)
// =====================================================

elseif (strpos($url, 'guichetier') === 0) {
    $rbac = new RBACMiddleware($pdo);
    
    require_once __DIR__ . '/../controllers/GuichetierController.php';
    $controller = new GuichetierController($pdo, $rbac);
    
    // Scanner QR
    if ($request_method === 'POST' && $url === 'guichetier/scan') {
        $rbac->authorize('POST', 'guichetier/scan');
        $data = json_decode(file_get_contents('php://input'), true);
        $controller->validateTicket($data);
    }
    // Historique
    elseif ($request_method === 'GET' && $url === 'guichetier/validation-history') {
        $rbac->authorize('GET', 'guichetier/validation-history');
        $limit = $_GET['limit'] ?? 20;
        $offset = $_GET['offset'] ?? 0;
        $controller->getValidationHistory($limit, $offset);
    }
    // Statistiques
    elseif ($request_method === 'GET' && $url === 'guichetier/stats') {
        $rbac->authorize('GET', 'guichetier/stats');
        $controller->getStats();
    }
}

// =====================================================
// 404 - Route non trouvée
// =====================================================

else {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'Route not found: ' . $url,
        'code' => 404
    ]);
}

?>
```

---

## 2. Modifier AdminVilleController.php

**Exemple pour la méthode `listChefs`:**

```php
<?php

class AdminVilleController {
    private $pdo;
    private $rbac;

    public function __construct($pdo, $rbac = null) {
        $this->pdo = $pdo;
        $this->rbac = $rbac;
    }

    /**
     * Lister tous les Chefs de Gare de la ville de l'admin
     */
    public function listChefs() {
        // ✅ Récupérer l'ID de la ville de l'admin actuel
        $villeId = $this->rbac->getVilleId();
        
        try {
            // Récupérer UNIQUEMENT les chefs de cette ville
            $stmt = $this->pdo->prepare('
                SELECT 
                    u.user_id,
                    u.email,
                    u.nom,
                    u.prenoms,
                    u.role,
                    g.gare_id,
                    g.gare_name,
                    u.status,
                    u.created_at,
                    u.updated_at
                FROM users u
                LEFT JOIN gares g ON u.gare_id = g.gare_id
                WHERE u.role = "chef_gare" 
                  AND u.ville_id = ?
                ORDER BY u.nom, u.prenoms
            ');
            
            $stmt->execute([$villeId]);
            $chefs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'data' => $chefs,
                'count' => count($chefs)
            ]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 500
            ]);
        }
    }

    /**
     * Créer un nouveau Chef de Gare
     * ✅ Prévention IDOR: Vérifier que la gare appartient à la ville de l'admin
     */
    public function createChef($data) {
        try {
            // Valider les données
            if (empty($data['email']) || empty($data['nom']) || empty($data['gare_id'])) {
                throw new Exception('Données incomplètes');
            }
            
            // ✅ IDOR PREVENTION: Vérifier que la gare appartient à la ville de l'admin
            $villeId = $this->rbac->getVilleId();
            
            $stmt = $this->pdo->prepare('
                SELECT ville_id FROM gares WHERE gare_id = ?
            ');
            $stmt->execute([$data['gare_id']]);
            $gare = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$gare) {
                http_response_code(404);
                echo json_encode(['error' => 'Gare non trouvée', 'code' => 404]);
                exit;
            }
            
            if ($gare['ville_id'] != $villeId) {
                http_response_code(403);
                echo json_encode([
                    'error' => 'Vous ne pouvez créer que des chefs dans votre propre ville',
                    'code' => 403
                ]);
                exit;
            }
            
            // Vérifier si l'email existe déjà
            $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE email = ?');
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                throw new Exception('Email déjà utilisé');
            }
            
            // Générer un token de réinitialisation de mot de passe
            $resetToken = bin2hex(random_bytes(32));
            $resetUrl = $_ENV['PASSWORD_RESET_URL'] . $resetToken;
            
            // Créer le chef
            $stmt = $this->pdo->prepare('
                INSERT INTO users (email, nom, prenoms, telephone, role, gare_id, ville_id, status, password_reset_token, created_at)
                VALUES (?, ?, ?, ?, "chef_gare", ?, ?, "actif", ?, NOW())
            ');
            
            $stmt->execute([
                $data['email'],
                $data['nom'],
                $data['prenoms'],
                $data['telephone'] ?? null,
                $data['gare_id'],
                $villeId,
                $resetToken
            ]);
            
            $userId = $this->pdo->lastInsertId();
            
            // ✅ Envoyer l'email avec le lien de création de mot de passe
            $emailService = new EmailService();
            $emailSent = $emailService->sendPasswordResetEmail(
                [
                    'email' => $data['email'],
                    'nom' => $data['nom'],
                    'prenoms' => $data['prenoms']
                ],
                $resetToken,
                $resetUrl
            );
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'data' => [
                    'user_id' => $userId,
                    'email' => $data['email'],
                    'role' => 'chef_gare',
                    'password_reset_token' => $resetToken,
                    'password_reset_url' => $resetUrl
                ],
                'message' => $emailSent ? 'Chef créé. Email envoyé.' : 'Chef créé. Erreur envoi email.'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 400
            ]);
        }
    }
}

?>
```

---

## 3. Pattern pour les Autres Contrôleurs

**Chef de Gare Controller:**

```php
<?php

class ChefGareController {
    private $pdo;
    private $rbac;

    public function __construct($pdo, $rbac) {
        $this->pdo = $pdo;
        $this->rbac = $rbac;
    }

    public function listGuichetiers() {
        // ✅ Récupérer l'ID de la gare du chef
        $gareId = $this->rbac->getGareId();
        
        $stmt = $this->pdo->prepare('
            SELECT * FROM users 
            WHERE role = "guichetier" AND gare_id = ?
            ORDER BY nom, prenoms
        ');
        $stmt->execute([$gareId]);
        
        echo json_encode([
            'success' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    public function updateGuichetier($guichId, $data) {
        $gareId = $this->rbac->getGareId();
        
        // ✅ IDOR PREVENTION: Vérifier que le guichetier appartient à la même gare
        $stmt = $this->pdo->prepare('
            SELECT gare_id FROM users 
            WHERE user_id = ? AND role = "guichetier"
        ');
        $stmt->execute([$guichId]);
        $guich = $stmt->fetch();
        
        if (!$guich || $guich['gare_id'] != $gareId) {
            http_response_code(403);
            echo json_encode(['error' => 'Accès refusé']);
            exit;
        }
        
        // Mettre à jour...
    }
}

?>
```

**Guichetier Controller:**

```php
<?php

class GuichetierController {
    private $pdo;
    private $rbac;

    public function __construct($pdo, $rbac) {
        $this->pdo = $pdo;
        $this->rbac = $rbac;
    }

    public function validateTicket($data) {
        $gareId = $this->rbac->getGareId();
        $userId = $this->rbac->getUserId();
        
        try {
            // Rechercher le billet par QR
            $stmt = $this->pdo->prepare('
                SELECT t.*, r.client_name, r.route
                FROM tickets t
                JOIN reservations r ON t.reservation_id = r.reservation_id
                WHERE (t.qr_code = ? OR t.reservation_number = ?)
                  AND r.gare_id = ?
                LIMIT 1
            ');
            
            $stmt->execute([$data['qr_payload'], $data['qr_payload'], $gareId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$ticket) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'status' => 'invalid',
                    'error' => 'Billet non trouvé',
                    'code' => 404
                ]);
                exit;
            }
            
            // Vérifier si déjà validé
            $stmt = $this->pdo->prepare('
                SELECT validation_id FROM ticket_validations 
                WHERE ticket_id = ?
                LIMIT 1
            ');
            $stmt->execute([$ticket['ticket_id']]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'status' => 'already_scanned',
                    'error' => 'Billet déjà validé',
                    'code' => 409
                ]);
                exit;
            }
            
            // Enregistrer la validation
            $stmt = $this->pdo->prepare('
                INSERT INTO ticket_validations (ticket_id, guichetier_id, gare_id, validated_at, ip_address)
                VALUES (?, ?, ?, NOW(), ?)
            ');
            
            $stmt->execute([
                $ticket['ticket_id'],
                $userId,
                $gareId,
                $_SERVER['REMOTE_ADDR']
            ]);
            
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'status' => 'success',
                'data' => $ticket
            ]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 500
            ]);
        }
    }
}

?>
```

---

## 4. Checklist d'Intégration

- [ ] Importer RBACMiddleware.php dans public/index.php
- [ ] Importer EmailService.php
- [ ] Ajouter les routes avec `$rbac->authorize()`
- [ ] Créer AdminVilleController avec IDOR checks
- [ ] Créer ChefGareController avec IDOR checks
- [ ] Créer GuichetierController
- [ ] Tester avec Postman
- [ ] Vérifier les 403 pour IDOR
- [ ] Vérifier les 401 pour tokens
- [ ] Tester email lors de création

---

## 5. Tests Rapides

**Test 1: Admin Abidjan crée un Chef à Abidjan (OK)**
```bash
POST /admin-ville/chefs-gare
Token: Admin Abidjan
Body: gare_id=1 (Abidjan)
→ 201 Created ✅
```

**Test 2: Admin Abidjan crée un Chef à Bouaké (DENY)**
```bash
POST /admin-ville/chefs-gare
Token: Admin Abidjan
Body: gare_id=3 (Bouaké, autre ville)
→ 403 Forbidden ✅
```

**Test 3: Guichetier accède Admin (DENY)**
```bash
GET /admin-ville/chefs-gare
Token: Guichetier
→ 403 Forbidden ✅
```

**Test 4: Email envoyé après création**
```bash
POST /admin-ville/chefs-gare
Token: Admin
Body: ...
→ Email envoyé à Mailtrap ✅
```

---

**Intégration Phase 4 Complète! 🎉**
