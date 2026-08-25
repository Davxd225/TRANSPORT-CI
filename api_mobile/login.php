<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

function jsonResponse(
    bool $success,
    string $message = '',
    ?string $token = null,
    ?array $user = null,
    int $statusCode = 200
): never {
    http_response_code($statusCode);

    $response = ['success' => $success];

    if ($success) {
        $response['token'] = $token;
        $response['user'] = $user;
    } else {
        $response['message'] = $message;
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Méthode HTTP non autorisée.', null, null, 405);
}

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody, true);

    if (!is_array($data)) {
        jsonResponse(false, 'Le corps de la requête est invalide.', null, null, 400);
    }

    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');

    if ($email === '' || $password === '') {
        jsonResponse(false, 'Veuillez remplir tous les champs.', null, null, 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Adresse email invalide.', null, null, 400);
    }

    $statement = $pdo->prepare('
        SELECT id, first_name, last_name, email, password_hash, role
        FROM users
        WHERE email = :email
        LIMIT 1
    ');
    $statement->execute([':email' => $email]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    $dummyPasswordHash = '$2y$10$92IXUNpkjO0rOQ5ByMi.Ye4oKoEa3Ro9llCz7J5aK9uF9pB3v3v3u';
    $passwordIsValid = password_verify($password, $user['password_hash'] ?? $dummyPasswordHash);

    if (!$user || !$passwordIsValid) {
        jsonResponse(false, 'Erreur d’identifiants.', null, null, 401);
    }

    $allowedRoles = ['client', 'agent', 'admin'];
    if (!in_array($user['role'], $allowedRoles, true)) {
        jsonResponse(false, 'Le rôle de ce compte est invalide.', null, null, 403);
    }

    $plainToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $plainToken);
    $expiresAt = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

    $deleteExpiredTokens = $pdo->prepare('DELETE FROM auth_tokens WHERE expires_at < NOW()');
    $deleteExpiredTokens->execute();

    $insertToken = $pdo->prepare('
        INSERT INTO auth_tokens (user_id, token_hash, expires_at)
        VALUES (:user_id, :token_hash, :expires_at)
    ');
    $insertToken->execute([
        ':user_id' => $user['id'],
        ':token_hash' => $tokenHash,
        ':expires_at' => $expiresAt,
    ]);

    $displayName = trim($user['first_name'] . ' ' . $user['last_name']);

    jsonResponse(true, '', $plainToken, [
        'id' => (int) $user['id'],
        'nom' => $displayName,
        'role' => $user['role'],
    ]);
} catch (PDOException $exception) {
    error_log('Erreur login.php : ' . $exception->getMessage());
    jsonResponse(false, 'Une erreur interne est survenue.', null, null, 500);
} catch (Throwable $exception) {
    error_log('Erreur inattendue login.php : ' . $exception->getMessage());
    jsonResponse(false, 'Une erreur interne est survenue.', null, null, 500);
}
