<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody, true) ?? [];

    $phone = trim((string) ($data['phone'] ?? $data['phone_number'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));

    if ($phone === '' && $email === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Téléphone ou email requis.']);
        exit;
    }

    $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
    $otpCode = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = (new DateTimeImmutable('+15 minutes'))->format('Y-m-d H:i:s');

    // Find user ID if exists
    $userStmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = :phone OR email = :email LIMIT 1");
    $userStmt->execute([':phone' => $cleanPhone, ':email' => $email]);
    $userId = $userStmt->fetchColumn() ?: null;

    $stmt = $pdo->prepare("
        INSERT INTO otp_verifications (user_id, phone_number, email, code, expires_at)
        VALUES (:user_id, :phone, :email, :code, :expires_at)
    ");
    $stmt->execute([
        ':user_id' => $userId,
        ':phone' => $cleanPhone,
        ':email' => $email,
        ':code' => $otpCode,
        ':expires_at' => $expiresAt,
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Un nouveau code vous a été envoyé.',
        'otp_code' => $otpCode, // returned for dev testing
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
