<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);


header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

function googleAuthResponse(bool $success, string $message = '', ?string $token = null, ?array $user = null, int $status = 200): never
{
    http_response_code($status);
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
    googleAuthResponse(false, 'Méthode HTTP non autorisée.', null, null, 405);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/google.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $idToken = trim((string) ($input['id_token'] ?? ''));
    $companyName = trim((string) ($input['company_name'] ?? ''));

    if ($idToken === '') {
        googleAuthResponse(false, 'Le jeton Google est obligatoire.', null, null, 400);
    }

    $curl = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FAILONERROR => false,
    ]);
    $googleResponse = curl_exec($curl);
    $curlError = curl_error($curl);
    $curlStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $claims = is_string($googleResponse) ? json_decode($googleResponse, true) : null;

    if ($googleResponse === false || !is_array($claims)) {
        throw new RuntimeException('Vérification Google impossible.' . ($curlError !== '' ? ' ' . $curlError : ''));
    }

    if ($curlStatus !== 200 || ($claims['aud'] ?? '') !== googleClientId() || filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) !== true) {
        googleAuthResponse(false, 'Le compte Google n’a pas pu être vérifié.', null, null, 401);
    }

    $pdo = Database::getInstance()->getConnection();
    $email = strtolower((string) ($claims['email'] ?? ''));
    $googleSubject = (string) ($claims['sub'] ?? '');
    $firstName = trim((string) ($claims['given_name'] ?? 'Utilisateur'));
    $lastName = trim((string) ($claims['family_name'] ?? 'TransportCI'));

    $statement = $pdo->prepare('SELECT id, first_name, last_name, email, role FROM users WHERE google_subject = :google_subject OR email = :email LIMIT 1');
    $statement->execute([':google_subject' => $googleSubject, ':email' => $email]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    $pdo->beginTransaction();
    if (!$user) {
        if ($companyName === '') {
            $pdo->rollBack();
            googleAuthResponse(false, 'Le nom de la compagnie est requis lors de la première inscription.', null, null, 422);
        }

        $insertUser = $pdo->prepare("INSERT INTO users (first_name, last_name, email, google_subject, password_hash, role) VALUES (:first_name, :last_name, :email, :google_subject, :password_hash, 'agent')");
        $insertUser->execute([
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
            ':google_subject' => $googleSubject,
            ':password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
        ]);
        $user = ['id' => (int) $pdo->lastInsertId(), 'first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'role' => 'agent'];

        $insertCompany = $pdo->prepare('INSERT INTO companies (name) VALUES (:name)');
        $insertCompany->execute([':name' => $companyName]);
        $companyId = (int) $pdo->lastInsertId();
        $membership = $pdo->prepare("INSERT INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, 'owner')");
        $membership->execute([':company_id' => $companyId, ':user_id' => $user['id']]);
    } elseif ($user['role'] === 'client') {
        $pdo->rollBack();
        googleAuthResponse(false, 'Ce compte est déjà un compte client.', null, null, 403);
    } else {
        $updateGoogle = $pdo->prepare('UPDATE users SET google_subject = :google_subject WHERE id = :id AND (google_subject IS NULL OR google_subject = :google_subject)');
        $updateGoogle->execute([':id' => $user['id'], ':google_subject' => $googleSubject]);
    }

    $plainToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $plainToken);
    $insertToken = $pdo->prepare('INSERT INTO auth_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 DAY))');
    $insertToken->execute([':user_id' => $user['id'], ':token_hash' => $tokenHash]);
    try {
        require_once __DIR__ . '/../models/CompanySession.php';
        CompanySession::recordForUser(
            $pdo,
            (int) $user['id'],
            $tokenHash,
            trim((string) $user['first_name'] . ' ' . (string) $user['last_name']),
            (string) $user['role']
        );
    } catch (Throwable $exception) {
        error_log('Enregistrement de session compagnie impossible : ' . $exception->getMessage());
    }
    $pdo->commit();

    googleAuthResponse(true, '', $plainToken, ['id' => (int) $user['id'], 'nom' => trim($user['first_name'] . ' ' . $user['last_name']), 'role' => $user['role']]);


} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur google_auth.php : ' . $exception->getMessage());
    // ⚠️ ON AFFICHE L'ERREUR DANS LA RÉPONSE POUR LE DIAGNOSTIC
    googleAuthResponse(false, 'Erreur technique : ' . $exception->getMessage(), null, null, 500);
}