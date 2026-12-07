<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();

    $pdo->exec('SET NAMES utf8mb4');

    $cityName = 'Abidjan';
    $stationName = 'Gare Centrale Abidjan';
    $email = 'admin.abidjan@transportci.local';
    $password = 'TransportCI123!';

    $stmt = $pdo->prepare('SELECT id FROM villes WHERE nom = :nom LIMIT 1');
    $stmt->execute([':nom' => $cityName]);
    $city = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$city) {
        $insertCity = $pdo->prepare('INSERT INTO villes (nom, region, is_active) VALUES (:nom, :region, 1)');
        $insertCity->execute([':nom' => $cityName, ':region' => 'Lagunes']);
        $cityId = (int) $pdo->lastInsertId();
    } else {
        $cityId = (int) $city['id'];
    }

    $stmt = $pdo->prepare('SELECT id FROM stations WHERE name = :name AND city = :city LIMIT 1');
    $stmt->execute([':name' => $stationName, ':city' => $cityName]);
    $station = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$station) {
        $insertStation = $pdo->prepare('INSERT INTO stations (company_id, city, name, id_ville, quartier, address, is_active) VALUES (1, :city, :name, :id_ville, :quartier, :address, 1)');
        $insertStation->execute([
            ':city' => $cityName,
            ':name' => $stationName,
            ':id_ville' => $cityId,
            ':quartier' => 'Plateau',
            ':address' => '01 BP 1000, Abidjan 01',
        ]);
        $stationId = (int) $pdo->lastInsertId();
    } else {
        $stationId = (int) $station['id'];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser) {
        $pdo->prepare('UPDATE users SET first_name = :first_name, last_name = :last_name, password_hash = :password_hash, role = :role, id_ville = :id_ville, id_gare = :id_gare, is_active = 1 WHERE id = :id')
            ->execute([
                ':first_name' => 'Admin',
                ':last_name' => 'Ville',
                ':password_hash' => $passwordHash,
                ':role' => 'admin_ville',
                ':id_ville' => $cityId,
                ':id_gare' => null,
                ':id' => (int) $existingUser['id'],
            ]);
        $userId = (int) $existingUser['id'];
    } else {
        $insertUser = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password_hash, role, is_active, id_ville, id_gare, created_by) VALUES (:first_name, :last_name, :email, :password_hash, :role, 1, :id_ville, :id_gare, NULL)');
        $insertUser->execute([
            ':first_name' => 'Admin',
            ':last_name' => 'Ville',
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':role' => 'admin_ville',
            ':id_ville' => $cityId,
            ':id_gare' => null,
        ]);
        $userId = (int) $pdo->lastInsertId();
    }

    $company = $pdo->query('SELECT id FROM companies ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    $companyId = $company ? (int) $company['id'] : 1;
    $companyMembership = $pdo->prepare('SELECT 1 FROM company_users WHERE user_id = :user_id AND company_id = :company_id LIMIT 1');
    $companyMembership->execute([':user_id' => $userId, ':company_id' => $companyId]);
    if (!$companyMembership->fetch()) {
        $pdo->prepare('INSERT INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, :role)')
            ->execute([
                ':company_id' => $companyId,
                ':user_id' => $userId,
                ':role' => 'agent',
            ]);
    }

    $pdo->prepare('DELETE FROM auth_tokens WHERE user_id = :user_id')->execute([':user_id' => $userId]);

    echo "Compte de test créé\n";
    echo "Email: {$email}\n";
    echo "Mot de passe: {$password}\n";
    echo "Ville: {$cityName}\n";
    echo "Gare: {$stationName}\n";
    echo "User ID: {$userId}\n";
    echo "Routes à tester:\n";
    echo "- POST http://localhost/TransportCI/api_mobile/login.php avec {\"email\":\"{$email}\",\"password\":\"{$password}\"}\n";
    echo "- GET http://localhost/TransportCI/public/index.php?url=api/admin/chefs-gare\n";
    echo "- POST http://localhost/TransportCI/public/index.php?url=api/admin/chefs-gare\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Erreur: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
