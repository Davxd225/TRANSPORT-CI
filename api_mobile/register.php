<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode HTTP non autorisée.']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/PhoneNumber.php';

$data = json_decode((string) file_get_contents('php://input'), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Format de données invalide.']);
    exit;
}

$fullName = trim((string) ($data['nom_complet'] ?? $data['full_name'] ?? ''));
$firstName = trim((string) ($data['first_name'] ?? ''));
$lastName = trim((string) ($data['last_name'] ?? ''));

if ($fullName !== '') {
    $parts = preg_split('/\s+/', $fullName, 2);
    $firstName = $parts[0] ?? '';
    $lastName = $parts[1] ?? $parts[0];
}

$rawPhone = trim((string) ($data['phone'] ?? $data['phone_number'] ?? $data['telephone'] ?? ''));
$pin = trim((string) ($data['pin'] ?? $data['password'] ?? ''));

if ($firstName === '' || $lastName === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Veuillez renseigner votre nom complet.']);
    exit;
}

$phone = PhoneNumber::normalizeIvoryCoast($rawPhone);
if ($phone === null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Veuillez saisir un numéro ivoirien valide à 10 chiffres.']);
    exit;
}

if (!preg_match('/^\d{4,6}$/', $pin)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Le code PIN doit contenir de 4 à 6 chiffres.']);
    exit;
}

$phoneVariants = PhoneNumber::variants($phone);
$phonePlaceholders = [];
$phoneParameters = [];
foreach ($phoneVariants as $index => $phoneVariant) {
    $placeholder = ':phone_' . $index;
    $phonePlaceholders[] = $placeholder;
    $phoneParameters[$placeholder] = $phoneVariant;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->beginTransaction();

    $checkPhone = $pdo->prepare(
        'SELECT id FROM users WHERE phone_number IN (' . implode(', ', $phonePlaceholders) . ') LIMIT 1'
    );
    $checkPhone->execute($phoneParameters);
    if ($checkPhone->fetch()) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Un compte existe déjà avec ce numéro de téléphone.']);
        exit;
    }

    $passwordHash = password_hash($pin, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (first_name, last_name, email, phone_number, password_hash, role, is_active)
         VALUES (:first_name, :last_name, NULL, :phone_number, :password_hash, 'client', 1)"
    );
    $stmt->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':phone_number' => $phone,
        ':password_hash' => $passwordHash,
    ]);
    $newUserId = (int) $pdo->lastInsertId();

    $plainToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $plainToken);
    $tokenExpiresAt = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
    $tokenStatement = $pdo->prepare(
        'INSERT INTO auth_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
    );
    $tokenStatement->execute([
        ':user_id' => $newUserId,
        ':token_hash' => $tokenHash,
        ':expires_at' => $tokenExpiresAt,
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Compte créé avec succès.',
        'token' => $plainToken,
        'user' => [
            'id' => $newUserId,
            'nom' => trim($firstName . ' ' . $lastName),
            'email' => null,
            'phone' => $phone,
            'role' => 'client',
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur inscription client : ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur inattendue inscription client : ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
}
