<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';

function getBearerToken(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
        return null;
    }

    return $matches[1];
}

function requireAuth(array $allowedRoles = []): array
{
    $plainToken = getBearerToken();

    if ($plainToken === null) {
        jsonAuthError('Authentification requise.', 401);
    }

    $pdo = Database::getInstance()->getConnection();
    $statement = $pdo->prepare(''
        . 'SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active '
        . 'FROM auth_tokens t '
        . 'INNER JOIN users u ON u.id = t.user_id '
        . 'WHERE t.token_hash = :token_hash '
        . 'AND t.expires_at > NOW() '
        . 'LIMIT 1'
    );
    $statement->execute([':token_hash' => hash('sha256', $plainToken)]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user || !(bool) $user['is_active']) {
        jsonAuthError('Session invalide ou expirée.', 401);
    }

    if ($allowedRoles !== [] && !in_array($user['role'], $allowedRoles, true)) {
        jsonAuthError('Accès interdit pour ce rôle.', 403);
    }

    return $user;
}

function jsonAuthError(string $message, int $statusCode): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}