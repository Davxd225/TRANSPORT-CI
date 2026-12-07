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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode HTTP non autorisée.']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/CityName.php';

function decodeArrayField(mixed $value): array
{
    if (is_array($value)) {
        return $value;
    }
    if (!is_string($value)) {
        return [];
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Extrait et vérifie le token Bearer depuis les headers.
 * Retourne l'utilisateur lié ou null si token absent/invalide.
 */
function getUserFromBearerToken(\PDO $pdo): ?array
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_AUTHORIZATION'] ?? '';
    if (!str_starts_with($authHeader, 'Bearer ')) {
        return null;
    }
    $plainToken = trim(substr($authHeader, 7));
    if ($plainToken === '') {
        return null;
    }

    $tokenHash = hash('sha256', $plainToken);
    $stmt = $pdo->prepare('
        SELECT u.id, u.first_name, u.last_name, u.email, u.phone_number, u.role
        FROM auth_tokens t
        INNER JOIN users u ON u.id = t.user_id
        WHERE t.token_hash = :th AND t.expires_at > NOW()
        LIMIT 1
    ');
    $stmt->execute([':th' => $tokenHash]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}

/**
 * Sauvegarde le logo de la compagnie et retourne son URL relative.
 */
function saveLogo(?array $upload): ?string
{
    if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null; // On ne bloque pas le setup si le logo échoue
    }
    if ((int) ($upload['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }
    if (!is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
        return null;
    }
    $mimeExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file((string) $upload['tmp_name']);
    if (!isset($mimeExtensions[$mimeType])) {
        return null;
    }
    $dir = dirname(__DIR__) . '/public/uploads/logos';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $mimeExtensions[$mimeType];
    if (!move_uploaded_file((string) $upload['tmp_name'], $dir . '/' . $filename)) {
        return null;
    }
    return '/public/uploads/logos/' . $filename;
}

try {
    $pdo = Database::getInstance()->getConnection();

    // ── Lecture des données ──────────────────────────────────────────────
    // Supporte multipart/form-data (avec logo) ET application/json
    $isJson = str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
    if ($isJson) {
        $data = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $uploadedFile = null;
    } else {
        $data = $_POST;
        $uploadedFile = $_FILES['logo'] ?? null;
    }

    $companyName  = trim((string) ($data['companyName'] ?? $data['company_name'] ?? ''));
    $sigle        = strtoupper(trim((string) ($data['sigle'] ?? '')));
    $phone        = trim((string) ($data['phone'] ?? $data['phone_number'] ?? ''));
    $email        = strtolower(trim((string) ($data['email'] ?? '')));
    $cities       = decodeArrayField($data['cities'] ?? null);
    $stations     = decodeArrayField($data['stations'] ?? null);
    $canonicalCities = [];
    foreach ($cities as $cityName) {
        $cityName = CityName::canonicalize((string) $cityName);
        $cityKey = CityName::key($cityName);
        if ($cityName !== '' && !isset($canonicalCities[$cityKey])) {
            $canonicalCities[$cityKey] = $cityName;
        }
    }
    $cities = array_values($canonicalCities);

    foreach ($stations as &$station) {
        if (is_array($station)) {
            $station['city'] = CityName::canonicalize((string) ($station['city'] ?? $station['ville'] ?? ''));
        }
    }
    unset($station);

    if ($companyName === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Le nom de la compagnie est obligatoire.']);
        exit;
    }

    // ── Authentification via Bearer token ────────────────────────────────
    $authedUser = getUserFromBearerToken($pdo);

    // ── Upload du logo ───────────────────────────────────────────────────
    $logoUrl = saveLogo($uploadedFile);

    // ── Transaction ──────────────────────────────────────────────────────
    $pdo->beginTransaction();

    // 1. Créer ou mettre à jour la compagnie
    $compStmt = $pdo->prepare('SELECT id FROM companies WHERE name = :name LIMIT 1');
    $compStmt->execute([':name' => $companyName]);
    $company = $compStmt->fetch(PDO::FETCH_ASSOC);

    if ($company) {
        $companyId = (int) $company['id'];
        $pdo->prepare(
            'UPDATE companies
             SET sigle = COALESCE(:sigle, sigle),
                 contact_email = COALESCE(NULLIF(:email, ""), contact_email),
                 contact_phone = COALESCE(NULLIF(:phone, ""), contact_phone),
                 logo_url = COALESCE(:logo, logo_url),
                 is_active = 1
             WHERE id = :id'
        )->execute([
            ':sigle' => $sigle ?: null,
            ':email' => $email ?: null,
            ':phone' => $phone ?: null,
            ':logo'  => $logoUrl,
            ':id'    => $companyId,
        ]);
    } else {
        $pdo->prepare(
            'INSERT INTO companies (name, sigle, contact_email, contact_phone, logo_url, is_active, rating, reviews_count)
             VALUES (:name, :sigle, :email, :phone, :logo, 1, 0, 0)'
        )->execute([
            ':name'  => $companyName,
            ':sigle' => $sigle ?: null,
            ':email' => $email ?: null,
            ':phone' => $phone ?: null,
            ':logo'  => $logoUrl,
        ]);
        $companyId = (int) $pdo->lastInsertId();
    }

    // 2. Lier l'utilisateur authentifié à la compagnie en tant que "owner"
    $user = $authedUser;

    // Fallback : chercher par email puis téléphone si pas de token
    if (!$user && $email !== '') {
        $uStmt = $pdo->prepare('SELECT id, first_name, last_name, email, phone_number, role FROM users WHERE email = :email LIMIT 1');
        $uStmt->execute([':email' => $email]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if (!$user && $phone !== '') {
        $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
        $uStmt = $pdo->prepare('SELECT id, first_name, last_name, email, phone_number, role FROM users WHERE phone_number = :phone LIMIT 1');
        $uStmt->execute([':phone' => $cleanPhone ?: $phone]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    if ($user) {
        $userId = (int) $user['id'];
        // Mettre à jour le rôle en 'assistant' si nécessaire
        if (($user['role'] ?? '') !== 'assistant') {
            $pdo->prepare('UPDATE users SET role = "assistant" WHERE id = :id')->execute([':id' => $userId]);
            $user['role'] = 'assistant';
        }
        // Lien owner dans company_users
        $pdo->prepare(
            'INSERT INTO company_users (company_id, user_id, role) VALUES (:cid, :uid, "owner")
             ON DUPLICATE KEY UPDATE role = "owner"'
        )->execute([':cid' => $companyId, ':uid' => $userId]);
    }

    // 3. Insérer les Villes
    if (!empty($cities)) {
        $vStmt = $pdo->prepare(
            'INSERT INTO villes (company_id, nom, is_active) VALUES (:cid, :nom, 1)
             ON DUPLICATE KEY UPDATE is_active = 1'
        );
        foreach ($cities as $cityName) {
            $cityName = trim((string) $cityName);
            if ($cityName === '') continue;
            try {
                $vStmt->execute([':cid' => $companyId, ':nom' => $cityName]);
            } catch (Throwable $t) {
                // ignore silencieusement les doublons
            }
        }
    }

    // 4. Insérer les Gares / Stations
    if (!empty($stations)) {
        // Récupérer le mapping nom_ville -> id_ville pour lier les gares correctement
        $villeMap = [];
        $vlStmt = $pdo->prepare('SELECT id, nom FROM villes WHERE company_id = :cid');
        $vlStmt->execute([':cid' => $companyId]);
        foreach ($vlStmt->fetchAll(PDO::FETCH_ASSOC) as $v) {
            $villeMap[CityName::key((string) $v['nom'])] = (int) $v['id'];
        }

        $sStmt = $pdo->prepare(
            'INSERT INTO stations (company_id, city, name, address, is_active)
             VALUES (:cid, :city, :name, :address, 1)
             ON DUPLICATE KEY UPDATE city = VALUES(city), address = VALUES(address), is_active = 1'
        );

        foreach ($stations as $st) {
            $stName    = trim((string) ($st['name'] ?? $st['nom'] ?? ''));
            $stCity    = trim((string) ($st['city'] ?? $st['ville'] ?? ''));
            $stAddress = trim((string) ($st['address'] ?? $st['adresse'] ?? ''));
            if ($stName === '' || $stCity === '') continue;

            try {
                $sStmt->execute([
                    ':cid'     => $companyId,
                    ':city'    => $stCity,
                    ':name'    => $stName,
                    ':address' => $stAddress ?: null,
                ]);

                // Mettre à jour la station avec id_ville si on le connaît
                $villeId = $villeMap[CityName::key($stCity)] ?? null;
                if ($villeId) {
                    $stId = (int) $pdo->lastInsertId();
                    if ($stId > 0) {
                        try {
                            $pdo->prepare('UPDATE stations SET id_ville = :vid WHERE id = :sid')
                                ->execute([':vid' => $villeId, ':sid' => $stId]);
                        } catch (Throwable $t) {
                            // La colonne id_ville peut ne pas exister sur certaines instances
                        }
                    }
                }
            } catch (Throwable $t) {
                // ignore doublons
            }
        }
    }

    $pdo->commit();

    // 5. Générer un token si on a un utilisateur
    $plainToken = null;
    if ($user) {
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

        $pdo->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, expires_at) VALUES (:uid, :th, :exp)'
        )->execute([
            ':uid' => (int) $user['id'],
            ':th'  => $tokenHash,
            ':exp' => $expiresAt,
        ]);
        try {
            require_once __DIR__ . '/../models/CompanySession.php';
            CompanySession::recordForUser(
                $pdo,
                (int) $user['id'],
                $tokenHash,
                trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? '')) ?: 'Utilisateur',
                (string) ($user['role'] ?? 'agent')
            );
        } catch (Throwable $exception) {
            error_log('Enregistrement de session compagnie impossible : ' . $exception->getMessage());
        }
    }

    http_response_code(200);
    echo json_encode([
        'success'      => true,
        'message'      => 'Compagnie enregistrée avec succès dans la base de données.',
        'company_id'   => $companyId,
        'company_name' => $companyName,
        'sigle'        => $sigle ?: null,
        'logo_url'     => $logoUrl,
        'token'        => $plainToken,
        'user'         => $user ? [
            'id'           => (int) $user['id'],
            'nom'          => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            'email'        => $user['email'] ?? null,
            'phone'        => $user['phone_number'] ?? null,
            'role'         => 'assistant',
            'company_name' => $companyName,
            'sigle'        => $sigle ?: null,
            'logo_url'     => $logoUrl,
        ] : null,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur company_setup.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()]);
}
