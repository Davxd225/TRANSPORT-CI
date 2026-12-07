<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();

    // 1. Extract Bearer token
    $token = null;
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
        $token = $matches[1];
    }
    if (!$token && isset($_GET['token'])) {
        $token = (string) $_GET['token'];
    }

    $user = null;
    if ($token) {
        $tokenHash = hash('sha256', $token);
        $tStmt = $pdo->prepare('
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone_number, u.role
            FROM auth_tokens t
            INNER JOIN users u ON u.id = t.user_id
            WHERE (t.token_hash = :hash OR t.token_hash = :plain) AND t.expires_at > NOW()
            LIMIT 1
        ');
        $tStmt->execute([':hash' => $tokenHash, ':plain' => $token]);
        $user = $tStmt->fetch(PDO::FETCH_ASSOC);
    }

    // Fallback: check user_id or email in query parameter
    if (!$user && isset($_GET['user_id'])) {
        $uStmt = $pdo->prepare('SELECT id, first_name, last_name, email, phone_number, role FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute([':id' => (int) $_GET['user_id']]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$user && isset($_GET['email'])) {
        $uStmt = $pdo->prepare('SELECT id, first_name, last_name, email, phone_number, role FROM users WHERE email = :email LIMIT 1');
        $uStmt->execute([':email' => trim((string) $_GET['email'])]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC);
    }

    $company = null;
    $companyId = null;

    if ($user) {
        $cuStmt = $pdo->prepare('
            SELECT c.*, cu.role AS membership_role
            FROM companies c
            INNER JOIN company_users cu ON cu.company_id = c.id
            WHERE cu.user_id = :uid
            ORDER BY CASE WHEN cu.role = "owner" THEN 0 ELSE 1 END
            LIMIT 1
        ');
        $cuStmt->execute([':uid' => (int) $user['id']]);
        $company = $cuStmt->fetch(PDO::FETCH_ASSOC);
        if ($company) {
            $companyId = (int) $company['id'];
        }
    }

    // Fallback by company name if requested
    if (!$company && isset($_GET['company_name'])) {
        $cStmt = $pdo->prepare('SELECT * FROM companies WHERE name = :name LIMIT 1');
        $cStmt->execute([':name' => trim((string) $_GET['company_name'])]);
        $company = $cStmt->fetch(PDO::FETCH_ASSOC);
        if ($company) {
            $companyId = (int) $company['id'];
        }
    }

    // Fetch cities
    $cities = [];
    if ($companyId) {
        $vStmt = $pdo->prepare('SELECT nom FROM villes WHERE company_id = :cid ORDER BY nom ASC');
        $vStmt->execute([':cid' => $companyId]);
        $cities = $vStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Fetch stations
    $stations = [];
    if ($companyId) {
        $sStmt = $pdo->prepare('SELECT id, city, name, quartier, address, latitude, longitude, is_active FROM stations WHERE company_id = :cid ORDER BY city ASC, name ASC');
        $sStmt->execute([':cid' => $companyId]);
        $stations = $sStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch admins / agents
    $admins = [];
    if ($companyId) {
        $aStmt = $pdo->prepare('
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone_number, cu.role AS company_role,
                   (SELECT v.nom FROM villes v WHERE v.id = u.id_ville LIMIT 1) AS assigned_city
            FROM company_users cu
            INNER JOIN users u ON u.id = cu.user_id
            WHERE cu.company_id = :cid
            ORDER BY u.first_name ASC
        ');
        $aStmt->execute([':cid' => $companyId]);
        $admins = $aStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'user' => $user ? [
            'id' => (int) $user['id'],
            'nom' => trim($user['first_name'] . ' ' . $user['last_name']),
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'phone' => $user['phone_number'],
            'role' => $user['role'],
            'company_name' => $company['name'] ?? null,
        ] : null,
        'company' => $company ? [
            'id' => (int) $company['id'],
            'name' => $company['name'],
            'contact_email' => $company['contact_email'] ?? $user['email'] ?? null,
            'logo_url' => $company['logo_url'] ?? null,
            'is_active' => (int) $company['is_active'],
        ] : null,
        'cities' => $cities,
        'stations' => $stations,
        'admins' => $admins,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
