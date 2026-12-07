# 🔐 Phase 4 : Guide Complet de Sécurité et IDOR Prevention

## 📋 Table des Matières

1. [Failles de Sécurité Courantes](#1-failles-de-sécurité-courantes)
2. [IDOR (Insecure Direct Object Reference)](#2-idor-insecure-direct-object-reference)
3. [Pratiques de Sécurité Recommandées](#3-pratiques-de-sécurité-recommandées)
4. [Checklist de Déploiement Sécurisé](#4-checklist-de-déploiement-sécurisé)

---

## 1. Failles de Sécurité Courantes

### 1.1 Injection SQL

**Risque:** Un attaquant inject du code SQL via les paramètres

**❌ Code Vulnérable:**
```php
// DANGEREUX!
$query = "SELECT * FROM users WHERE email = '" . $_GET['email'] . "'";
$stmt = $pdo->query($query);
```

**Attaque:**
```
GET /api/users?email=admin@test.com' OR '1'='1
→ SELECT * FROM users WHERE email = 'admin@test.com' OR '1'='1'
→ Retourne TOUS les utilisateurs!
```

**✅ Code Sécurisé:**
```php
// SAFE
$query = "SELECT * FROM users WHERE email = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$_GET['email']]);
```

**Pourquoi:**
- Les paramètres préparés séparent le code SQL des données
- L'attaquant ne peut pas modifier la structure de la requête

**Règle d'Or:**
🔒 **Toujours** utiliser des requêtes préparées (prepared statements)

---

### 1.2 XSS (Cross-Site Scripting)

**Risque:** Injection de JavaScript malveillant dans le HTML

**❌ Code Vulnérable:**
```php
echo "Bienvenue " . $_GET['name'];  // Utilisateur input directement
```

**Attaque:**
```
GET /dashboard?name=<script>alert('Hacked!');</script>
→ Affiche: Bienvenue <script>alert('Hacked!');</script>
→ Le script JavaScript s'exécute!
```

**✅ Code Sécurisé:**
```php
echo "Bienvenue " . htmlspecialchars($_GET['name'], ENT_QUOTES, 'UTF-8');
```

**Pourquoi:**
- `htmlspecialchars()` échappe les caractères spéciaux
- `<script>` devient `&lt;script&gt;` (texte inoffensif)

**Règle d'Or:**
🔒 **Toujours** échapper l'input utilisateur en HTML/JSON

---

### 1.3 CSRF (Cross-Site Request Forgery)

**Risque:** Forcer un utilisateur authentifié à faire une action sans son consentement

**Scénario d'Attaque:**
1. Vous êtes connecté à votre compte bancaire
2. Vous visitez un site malveillant en même temps
3. Ce site fait: `<img src="https://banque.com/transfer?to=hacker&amount=1000">`
4. Votre navigateur envoie AUTOMATIQUEMENT la requête (vous êtes connecté!)
5. Argent transféré! 💸

**✅ Prévention:**
```php
// Générer un token CSRF unique par session
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Envoyer le token au client
echo "<input type='hidden' name='csrf_token' value='{$_SESSION['csrf_token']}'>";

// À la soumission, vérifier le token
if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die('CSRF token invalide');
}
```

**Règle d'Or:**
🔒 **Toujours** valider un token CSRF pour les actions critiques (POST, PUT, DELETE)

---

### 1.4 Brute Force (Attaque par force brute)

**Risque:** Essayer tous les mots de passe possibles (ex: admin123, admin124, ...)

**Attaque:**
```bash
for i in {1..10000}; do
  curl -s -X POST http://api/login \
    -H "Content-Type: application/json" \
    -d "{\"email\":\"admin@test.com\",\"password\":\"password$i\"}"
done
```

**✅ Prévention:**
```php
// Limiter les tentatives de login
if (loginAttempts > 5) {
    // Bloquer le compte/IP pour 15 minutes
    $blockedUntil = time() + (15 * 60);
    // Enregistrer dans la BD: blocked_ips table
    exit('Trop de tentatives. Réessayez dans 15 minutes.');
}
```

**Règle d'Or:**
🔒 **Toujours** rate-limiter les endpoints sensibles (login, password reset)

---

## 2. IDOR (Insecure Direct Object Reference)

### 2.1 Qu'est-ce que l'IDOR?

**Définition:** Une faille où un utilisateur peut accéder/modifier des ressources d'un autre utilisateur en changeant simplement l'ID dans l'URL.

**Exemple Simple:**
```
GET /api/users/1  ← Voir le profil de l'utilisateur 1 (vous)
GET /api/users/2  ← Voir le profil de l'utilisateur 2 (quelqu'un d'autre!)
```

Si l'API ne vérifie pas que vous êtes autorisé à voir l'utilisateur 2, c'est une IDOR!

---

### 2.2 IDOR dans TransportCI

**Cas 1: Admin Ville accédant à un Chef d'une autre Ville**

```
Admin Abidjan (ville_id=1) tente:
GET /api/admin-ville/chefs-gare/8

Chef 8 appartient à Bouaké (ville_id=2)
```

**❌ Code Vulnérable:**
```php
public function getChef($chefId) {
    $stmt = $this->pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$chefId]);
    return $stmt->fetch();  // ← Pas de vérification de ville!
}
```

**✅ Code Sécurisé:**
```php
public function getChef($chefId) {
    $rbac = new RBACMiddleware($this->pdo);
    $rbac->authorize('GET', 'admin-ville/chefs-gare', $chefId);
    
    // Récupérer l'ID de la ville de l'admin
    $adminVilleId = $rbac->getVilleId();
    
    // Vérifier que le chef appartient à la MÊME ville
    $stmt = $this->pdo->prepare('
        SELECT * FROM users 
        WHERE user_id = ? AND role = "chef_gare" AND ville_id = ?
    ');
    $stmt->execute([$chefId, $adminVilleId]);
    $chef = $stmt->fetch();
    
    if (!$chef) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès refusé']);
        exit;
    }
    
    return $chef;
}
```

**Cas 2: Chef de Gare modifiant un Guichetier d'une autre Gare**

```
Chef Gare 1 (gare_id=1) tente:
PUT /api/chef-gare/guichetiers/12

Guichetier 12 appartient à Gare 2 (gare_id=2)
```

**❌ Vulnérable:**
```php
public function updateGuichetier($guichId, $data) {
    $stmt = $this->pdo->prepare('UPDATE users SET ... WHERE user_id = ?');
    $stmt->execute([$guichId]);  // ← Pas de vérification de gare!
}
```

**✅ Sécurisé:**
```php
public function updateGuichetier($guichId, $data) {
    $rbac = new RBACMiddleware($this->pdo);
    $rbac->authorize('PUT', 'chef-gare/guichetiers', $guichId);
    
    $chefGareId = $rbac->getGareId();
    
    // Vérifier que le guichetier appartient à la MÊME gare
    $stmt = $this->pdo->prepare('
        SELECT gare_id FROM users 
        WHERE user_id = ? AND role = "guichetier"
    ');
    $stmt->execute([$guichId]);
    $guich = $stmt->fetch();
    
    if (!$guich || $guich['gare_id'] != $chefGareId) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès refusé']);
        exit;
    }
    
    // Mettre à jour...
}
```

---

### 2.3 Checklist IDOR Prevention

Pour **chaque** endpoint qui accède à une ressource:

- [ ] L'utilisateur est-il authentifié?
- [ ] L'utilisateur a-t-il le bon rôle?
- [ ] La ressource appartient-elle à l'utilisateur (ou sa ville/gare)?
- [ ] Vérifier les champs: `ville_id`, `gare_id`, `user_id`, `owner_id`
- [ ] Tester avec un utilisateur d'une autre ville/gare
- [ ] Tester avec un utilisateur d'un rôle inférieur

---

## 3. Pratiques de Sécurité Recommandées

### 3.1 Authentification Forte

**✅ Mots de passe forts:**
```php
// Exigences minimales:
// - 12+ caractères
// - Majuscules, minuscules, chiffres, symboles
// - Pas d'info personnelle (nom, email)

function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < 12) {
        $errors[] = 'Au moins 12 caractères';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Au moins une majuscule';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Au moins une minuscule';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Au moins un chiffre';
    }
    
    if (!preg_match('/[!@#$%^&*]/', $password)) {
        $errors[] = 'Au moins un caractère spécial';
    }
    
    return $errors;
}
```

**✅ Hachage de mots de passe:**
```php
// JAMAIS stocker le mot de passe en clair!
// JAMAIS utiliser MD5/SHA1 (trop faible)

// ✅ UTILISER:
$hashed = password_hash($password, PASSWORD_ARGON2ID);

// Vérifier:
if (password_verify($password, $hashed)) {
    echo "Mot de passe correct";
}
```

**✅ 2FA (Authentification à Deux Facteurs):**
```php
// 1. Après login réussi
$token2fa = bin2hex(random_bytes(32));
$_SESSION['2fa_token'] = $token2fa;

// 2. Envoyer code par SMS/Email
$code = random_int(100000, 999999);
sendSMS($user['phone'], "Votre code: $code");

// 3. Vérifier le code
if ($_POST['2fa_code'] != $code) {
    exit('Code invalide');
}

// 4. Session confirmée
$_SESSION['2fa_verified'] = true;
```

---

### 3.2 Tokens JWT Sécurisés

**✅ Génération de JWT:**
```php
use Firebase\JWT\JWT;

function generateJWT($userId, $email, $role, $expirationHours = 1) {
    $secret = $_ENV['JWT_SECRET'];
    $issuedAt = new DateTimeImmutable();
    $expire = $issuedAt->modify("+$expirationHours hours");
    
    $data = [
        'iat' => $issuedAt->getTimestamp(),
        'exp' => $expire->getTimestamp(),
        'user_id' => $userId,
        'email' => $email,
        'role' => $role
    ];
    
    return JWT::encode($data, $secret, 'HS256');
}
```

**✅ Validation de JWT:**
```php
function validateJWT($token) {
    try {
        $secret = $_ENV['JWT_SECRET'];
        $decoded = JWT::decode($token, new Key($secret, 'HS256'));
        return $decoded;
    } catch (Exception $e) {
        throw new Exception("Token invalide: " . $e->getMessage());
    }
}
```

---

### 3.3 Logging & Audit

**✅ Log toutes les actions sensibles:**
```php
// Modèle: Qui? Quoi? Quand? D'où?
logAction([
    'user_id' => $userId,
    'action' => 'DELETE_USER',
    'resource_id' => 15,
    'resource_type' => 'chef_gare',
    'status' => 'success',
    'ip_address' => $_SERVER['REMOTE_ADDR'],
    'user_agent' => $_SERVER['HTTP_USER_AGENT'],
    'timestamp' => time()
]);
```

**✅ Détecter les anomalies:**
```php
// Alerter si:
// - Plusieurs login échoués
// - Login depuis une géolocalisation différente
// - Suppression en masse
// - Accès à des ressources inhabituelles
```

---

### 3.4 HTTPS et Sécurité Transport

**✅ Forcer HTTPS en production:**
```php
if ($_ENV['APP_ENV'] === 'production' && 
    $_SERVER['REQUEST_SCHEME'] !== 'https') {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}
```

**✅ Headers de sécurité:**
```php
// Empêcher le clickjacking
header('X-Frame-Options: DENY');

// Empêcher le MIME sniffing
header('X-Content-Type-Options: nosniff');

// CSP (Content Security Policy)
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.example.com");

// HSTS (Force HTTPS)
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
```

---

### 3.5 Sanitization & Validation

**✅ Valider tous les inputs:**
```php
// Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit('Email invalide');
}

// Téléphone (format international)
if (!preg_match('/^\+225\s\d{2}\s\d{2}\s\d{2}\s\d{2}$/', $phone)) {
    exit('Téléphone invalide');
}

// URL
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    exit('URL invalide');
}
```

---

## 4. Checklist de Déploiement Sécurisé

### 4.1 Avant le Déploiement

- [ ] Toutes les requêtes utilisent des prepared statements
- [ ] Tous les inputs sont validés et échappés
- [ ] CSRF tokens en place pour POST/PUT/DELETE
- [ ] Rate limiting sur login et password reset
- [ ] IDOR checks sur tous les endpoints
- [ ] HTTPS configuré avec certificat valide
- [ ] Secrets (JWT_SECRET, DB_PASSWORD) dans variables d'environnement
- [ ] APP_DEBUG = false en production
- [ ] Logs configurés et archivés
- [ ] Backups réguliers activés

### 4.2 Après le Déploiement

- [ ] Tester avec un scanner de sécurité (Burp Suite, OWASP ZAP)
- [ ] Tester les scénarios IDOR avec plusieurs utilisateurs
- [ ] Vérifier les logs d'accès
- [ ] Monitorer les performances et erreurs
- [ ] Mettre en place les alertes

### 4.3 Maintenance Continue

- [ ] Mises à jour PHP et dépendances (monthly)
- [ ] Audit de sécurité (quarterly)
- [ ] Backup tests (monthly)
- [ ] Rotation des secrets/tokens (yearly)
- [ ] Formation sécurité pour l'équipe (quarterly)

---

## 📊 Résumé des Failles et Prévention

| Faille | Description | Prévention |
|--------|-------------|-----------|
| **Injection SQL** | Manipulation des requêtes SQL | Prepared statements |
| **XSS** | Injection JavaScript | htmlspecialchars() |
| **CSRF** | Requête non autorisée | Tokens CSRF |
| **Brute Force** | Essayer tous les mots de passe | Rate limiting |
| **IDOR** | Accès à ressources d'autres users | Vérifier ownership |
| **Auth faible** | Mots de passe simples | Hash + min 12 car |
| **Tokens long-lived** | Session qui dure trop | Expiration courte |
| **HTTPS non forcé** | Man-in-the-middle possible | Redirect HTTP → HTTPS |

---

## 🔗 Ressources Utiles

- [OWASP Top 10](https://owasp.org/Top10/)
- [PHP Security Guide](https://www.php.net/manual/en/security.php)
- [JWT Best Practices](https://tools.ietf.org/html/rfc7519)
- [NIST Cybersecurity Framework](https://www.nist.gov/cyberframework)

---

**Déploiement sécurisé = Confiance des utilisateurs = Succès du produit! 🔐**
