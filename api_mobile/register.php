<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$data = json_decode(file_get_contents('php://input'));

if (!is_object($data) || !isset($data->first_name) || !isset($data->last_name) || !isset($data->email) || !isset($data->password)) {
    echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs."]);
    exit();
}

$firstName = trim((string) $data->first_name);
$lastName = trim((string) $data->last_name);
$email = trim((string) $data->email);
$password = trim((string) $data->password);

if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
    echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs."]);
    exit();
}

try {
    $check = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $check->bindParam(':email', $email);
    $check->execute();

    if ($check->fetch()) {
        echo json_encode(["success" => false, "message" => "Un compte existe déjà avec cet email."]);
        exit();
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES (:first_name, :last_name, :email, :password_hash, 'client')");
    $stmt->bindParam(':first_name', $firstName);
    $stmt->bindParam(':last_name', $lastName);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password_hash', $passwordHash);
    $stmt->execute();

    echo json_encode([
        "success" => true,
        "message" => "Compte créé avec succès.",
        "user" => [
            "first_name" => $firstName,
            "last_name" => $lastName,
            "email" => $email,
            "role" => 'client'
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Erreur : " . $e->getMessage()]);
}
?>
