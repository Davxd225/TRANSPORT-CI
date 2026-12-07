<?php 
declare(strict_types=1);

if (!class_exists('Database', false)) {
    require_once __DIR__ . '/database.php';
}

/**
 * Compatibilité avec le code legacy qui appelait authenticate().
 */
function authenticate(array $allowedRoles = []): array
{
    return requireAuth($allowedRoles);
}

/**
 * Vérifie l'authentification via le token Bearer.
 */
function requireAuth(array $allowedRoles = []): array
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? '';

    if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
    }

    if (!preg_match('/Bearer\s+(.+)$/', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token d\'authentification requis']);
        exit;
    }

    $token = $matches[1];

    try {
        $pdo = Database::getInstance()->getConnection();
    } catch (Throwable $exception) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT user_id FROM auth_tokens WHERE token_hash = SHA2(:token, 256) AND expires_at > NOW()');
    $stmt->execute([':token' => $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token invalide ou expiré']);
        exit;
    }

    $userStmt = $pdo->prepare("SELECT id, email, first_name, last_name, phone_number, profile_photo_url,
                                      CASE
                                          WHEN EXISTS (
                                              SELECT 1 FROM company_users cu
                                              WHERE cu.user_id = users.id AND cu.role = 'owner'
                                          ) THEN 'assistant'
                                          ELSE role
                                      END AS role,
                                      is_active, id_ville, id_gare
                               FROM users
                               WHERE id = :id LIMIT 1");
    $userStmt->execute([':id' => $row['user_id']]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable']);
        exit;
    }

    $isPreviewToken = str_starts_with($token, 'preview-');
    if ($isPreviewToken) {
        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $requestHost = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
        $appEnvironment = strtolower((string) ($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'development'));
        $isLocalRequest = in_array($remoteAddress, ['127.0.0.1', '::1'], true)
            && in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);

        if (!$isLocalRequest
            || in_array($appEnvironment, ['production', 'prod'], true)
            || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
            || !in_array($user['role'], ['chef_gare', 'admin_ville'], true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Aperçu local en lecture seule uniquement.']);
            exit;
        }
    }

    if ((int) $user['is_active'] !== 1 && !$isPreviewToken) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Compte désactivé']);
        exit;
    }

    if (!empty($allowedRoles) && !in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Vous n\'avez pas les droits nécessaires']);
        exit;
    }

    if (!$isPreviewToken) {
        try {
            require_once __DIR__ . '/../models/CompanySession.php';
            CompanySession::touchToken($pdo, hash('sha256', $token));
        } catch (Throwable $exception) {
            error_log('Mise à jour de présence impossible : ' . $exception->getMessage());
        }
    }

    return $user;
}

/**
 * Inscription d'un utilisateur.
 */
function registerUser(array $userData): array
{
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $stmt->execute([':email' => $userData['email']]);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser) {
        return ['success' => false, 'message' => 'Email déjà utilisé'];
    }

    $stmt = $pdo->prepare('INSERT INTO users (email, password, first_name, last_name, role, is_active) VALUES (:email, :password, :first_name, :last_name, :role, :is_active)');
    $stmt->execute([
        ':email' => $userData['email'],
        ':password' => password_hash($userData['password'], PASSWORD_DEFAULT),
        ':first_name' => $userData['first_name'],
        ':last_name' => $userData['last_name'],
        ':role' => $userData['role'],
        ':is_active' => 1
    ]);

    return ['success' => true, 'message' => 'Inscription réussie'];
}