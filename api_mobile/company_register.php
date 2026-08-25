<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

function companyRegisterResponse(bool $success, string $message, int $status): never
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    companyRegisterResponse(false, 'Méthode HTTP non autorisée.', 405);
}

require_once __DIR__ . '/../config/database.php';

$input = json_decode(file_get_contents('php://input'), true);
$firstName = trim((string) ($input['first_name'] ?? ''));
$lastName = trim((string) ($input['last_name'] ?? ''));
$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');
$companyName = trim((string) ($input['company_name'] ?? ''));

if ($firstName === '' || $lastName === '' || $companyName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    companyRegisterResponse(false, 'Tous les champs obligatoires doivent être valides.', 422);
}

if (strlen($password) < 8) {
    companyRegisterResponse(false, 'Le mot de passe doit contenir au moins 8 caractères.', 422);
}

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->beginTransaction();

    $checkUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkUser->execute([':email' => $email]);
    if ($checkUser->fetch()) {
        $pdo->rollBack();
        companyRegisterResponse(false, 'Cette adresse email est déjà utilisée.', 409);
    }

    $insertUser = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES (:first_name, :last_name, :email, :password_hash, 'agent')");
    $insertUser->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $userId = (int) $pdo->lastInsertId();

    $insertCompany = $pdo->prepare('INSERT INTO companies (name) VALUES (:name)');
    $insertCompany->execute([':name' => $companyName]);
    $companyId = (int) $pdo->lastInsertId();

    $membership = $pdo->prepare("INSERT INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, 'owner')");
    $membership->execute([':company_id' => $companyId, ':user_id' => $userId]);

    $pdo->commit();
    companyRegisterResponse(true, 'Compte compagnie créé. Vous pouvez maintenant vous connecter.', 201);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur company_register.php : ' . $exception->getMessage());
    companyRegisterResponse(false, 'Impossible de créer le compte compagnie.', 500);
}