<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$environment = strtolower((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development'));
if (in_array($environment, ['production', 'prod'], true)) {
    fwrite(STDERR, "Cette configuration de test est interdite en production.\n");
    exit(1);
}

const TEST_COMPANY_NAME = 'TransportCI Demo';
const TEST_PASSWORD = 'TransportCI2026!';

function findOrCreateCity(PDO $pdo, string $name, string $region): int
{
    $select = $pdo->prepare('SELECT id FROM villes WHERE nom = :name LIMIT 1');
    $select->execute([':name' => $name]);
    $cityId = $select->fetchColumn();
    if ($cityId !== false) {
        $update = $pdo->prepare('UPDATE villes SET is_active = 1 WHERE id = :id');
        $update->execute([':id' => (int) $cityId]);
        return (int) $cityId;
    }

    $insert = $pdo->prepare(
        'INSERT INTO villes (nom, region, is_active) VALUES (:name, :region, 1)'
    );
    $insert->execute([':name' => $name, ':region' => $region]);
    return (int) $pdo->lastInsertId();
}

function findOrCreateStation(PDO $pdo, int $companyId, int $cityId, string $city, string $name): int
{
    $select = $pdo->prepare(
        'SELECT id FROM stations WHERE company_id = :company_id AND name = :name LIMIT 1'
    );
    $select->execute([':company_id' => $companyId, ':name' => $name]);
    $stationId = $select->fetchColumn();
    if ($stationId !== false) {
        $update = $pdo->prepare(
            'UPDATE stations SET city = :city, id_ville = :city_id, is_active = 1 WHERE id = :id'
        );
        $update->execute([':city' => $city, ':city_id' => $cityId, ':id' => (int) $stationId]);
        return (int) $stationId;
    }

    $insert = $pdo->prepare(
        'INSERT INTO stations (company_id, id_ville, city, name, is_active)
         VALUES (:company_id, :city_id, :city, :name, 1)'
    );
    $insert->execute([
        ':company_id' => $companyId,
        ':city_id' => $cityId,
        ':city' => $city,
        ':name' => $name,
    ]);
    return (int) $pdo->lastInsertId();
}

function saveTestUser(
    PDO $pdo,
    string $email,
    string $firstName,
    string $lastName,
    string $phone,
    string $role,
    ?int $stationId = null
): int {
    $select = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $select->execute([':email' => $email]);
    $userId = $select->fetchColumn();
    $passwordHash = password_hash(TEST_PASSWORD, PASSWORD_DEFAULT);

    if ($userId !== false) {
        $update = $pdo->prepare(
            'UPDATE users
             SET first_name = :first_name, last_name = :last_name, password_hash = :password_hash,
                 role = :role, id_gare = :station_id, phone_number = :phone, is_active = 1
             WHERE id = :id'
        );
        $update->execute([
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':password_hash' => $passwordHash,
            ':role' => $role,
            ':station_id' => $stationId,
            ':phone' => $phone,
            ':id' => (int) $userId,
        ]);
        return (int) $userId;
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (
            first_name, last_name, email, password_hash, role, id_gare, phone_number, is_active
         ) VALUES (
            :first_name, :last_name, :email, :password_hash, :role, :station_id, :phone, 1
         )'
    );
    $insert->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':password_hash' => $passwordHash,
        ':role' => $role,
        ':station_id' => $stationId,
        ':phone' => $phone,
    ]);
    return (int) $pdo->lastInsertId();
}

function linkCompanyUser(PDO $pdo, int $companyId, int $userId): void
{
    $statement = $pdo->prepare(
        "INSERT INTO company_users (company_id, user_id, role)
         VALUES (:company_id, :user_id, 'agent')
         ON DUPLICATE KEY UPDATE role = 'agent'"
    );
    $statement->execute([':company_id' => $companyId, ':user_id' => $userId]);
}

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->beginTransaction();

    $companyStatement = $pdo->prepare(
        'SELECT id FROM companies WHERE name = :name LIMIT 1'
    );
    $companyStatement->execute([':name' => TEST_COMPANY_NAME]);
    $companyId = $companyStatement->fetchColumn();
    if ($companyId === false) {
        $insertCompany = $pdo->prepare(
            'INSERT INTO companies (name, rating, reviews_count, is_active)
             VALUES (:name, 0, 0, 1)'
        );
        $insertCompany->execute([':name' => TEST_COMPANY_NAME]);
        $companyId = $pdo->lastInsertId();
    }
    $companyId = (int) $companyId;
    $activateCompany = $pdo->prepare('UPDATE companies SET is_active = 1 WHERE id = :id');
    $activateCompany->execute([':id' => $companyId]);

    $abidjanCityId = findOrCreateCity($pdo, 'Abidjan', 'District Autonome d’Abidjan');
    $bouakeCityId = findOrCreateCity($pdo, 'Bouaké', 'Vallée du Bandama');
    $departureStationId = findOrCreateStation(
        $pdo,
        $companyId,
        $abidjanCityId,
        'Abidjan',
        'TransportCI Demo · Gare Abidjan'
    );
    $arrivalStationId = findOrCreateStation(
        $pdo,
        $companyId,
        $bouakeCityId,
        'Bouaké',
        'TransportCI Demo · Gare Bouaké'
    );

    $busStatement = $pdo->prepare(
        "SELECT id, company_id FROM buses WHERE registration_number = 'TEST-TCI-001' LIMIT 1"
    );
    $busStatement->execute();
    $existingBus = $busStatement->fetch(PDO::FETCH_ASSOC);
    if ($existingBus && (int) $existingBus['company_id'] !== $companyId) {
        throw new RuntimeException('Le véhicule de test existe déjà dans une autre compagnie.');
    }
    if ($existingBus) {
        $busId = (int) $existingBus['id'];
    } else {
        $insertBus = $pdo->prepare(
            "INSERT INTO buses (
                company_id, registration_number, label, bus_type, total_seats, is_active
             ) VALUES (:company_id, 'TEST-TCI-001', 'Car de test TransportCI', 'Classique', 40, 1)"
        );
        $insertBus->execute([':company_id' => $companyId]);
        $busId = $pdo->lastInsertId();
    }
    $busId = (int) $busId;
    $activateBus = $pdo->prepare('UPDATE buses SET is_active = 1, total_seats = 40 WHERE id = :id');
    $activateBus->execute([':id' => $busId]);

    $busSeatColumns = $pdo->query('SHOW COLUMNS FROM bus_seats')->fetchAll(PDO::FETCH_COLUMN);
    $seatRowColumn = in_array('seat_row', $busSeatColumns, true)
        ? 'seat_row'
        : (in_array('row_number', $busSeatColumns, true) ? 'row_number' : null);
    if ($seatRowColumn === null) {
        throw new RuntimeException('Le schéma des sièges de bus ne contient pas de colonne de rangée.');
    }

    $seatStatement = $pdo->prepare(
        "INSERT INTO bus_seats (bus_id, seat_number, `{$seatRowColumn}`, `seat_column`, is_active)
         VALUES (:bus_id, :seat_number, :seat_row, :seat_column, 1)
         ON DUPLICATE KEY UPDATE is_active = 1"
    );
    foreach (range(1, 10) as $row) {
        foreach (['A', 'B', 'C', 'D'] as $column) {
            $seatStatement->execute([
                ':bus_id' => $busId,
                ':seat_number' => $row . $column,
                ':seat_row' => $row,
                ':seat_column' => $column,
            ]);
        }
    }

    $directionId = saveTestUser(
        $pdo,
        'direction@transportci.test',
        'Direction',
        'Démo',
        '+2250100000101',
        'admin'
    );
    $stationManagerId = saveTestUser(
        $pdo,
        'gare@transportci.test',
        'Chef',
        'Démo',
        '+2250100000102',
        'chef_gare',
        $departureStationId
    );
    $agentId = saveTestUser(
        $pdo,
        'agent@transportci.test',
        'Agent',
        'Démo',
        '+2250100000103',
        'agent',
        $departureStationId
    );
    $clientId = saveTestUser(
        $pdo,
        'client@transportci.test',
        'Client',
        'Démo',
        '+2250100000104',
        'client'
    );

    linkCompanyUser($pdo, $companyId, $directionId);
    linkCompanyUser($pdo, $companyId, $agentId);

    $tripStatement = $pdo->prepare(
        "SELECT id FROM trips
         WHERE company_id = :company_id
           AND departure_station_id = :departure_station_id
           AND arrival_station_id = :arrival_station_id
           AND departure_date >= CURRENT_DATE
           AND available_seats > 0
           AND status = 'publie'
         LIMIT 1"
    );
    $tripStatement->execute([
        ':company_id' => $companyId,
        ':departure_station_id' => $departureStationId,
        ':arrival_station_id' => $arrivalStationId,
    ]);
    if ($tripStatement->fetchColumn() === false) {
        $tomorrow = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
        $tripInsert = $pdo->prepare(
            "INSERT INTO trips (
                company_id, bus_id, departure_station_id, arrival_station_id,
                departure_date, departure_time, arrival_date, arrival_time,
                price, available_seats, status
             ) VALUES (
                :company_id, :bus_id, :departure_station_id, :arrival_station_id,
                :departure_date, '08:00:00', :arrival_date, '12:00:00',
                8500, 40, 'publie'
             )"
        );
        $tripInsert->execute([
            ':company_id' => $companyId,
            ':bus_id' => $busId,
            ':departure_station_id' => $departureStationId,
            ':arrival_station_id' => $arrivalStationId,
            ':departure_date' => $tomorrow,
            ':arrival_date' => $tomorrow,
        ]);
    }

    $pdo->commit();

    fwrite(STDOUT, "Compagnie partagée prête : " . TEST_COMPANY_NAME . "\n");
    fwrite(STDOUT, "Direction web : direction@transportci.test\n");
    fwrite(STDOUT, "Chef de gare web : gare@transportci.test\n");
    fwrite(STDOUT, "Agent mobile : agent@transportci.test\n");
    fwrite(STDOUT, "Client mobile : client@transportci.test\n");
    fwrite(STDOUT, "Code de test (tous les comptes) : " . TEST_PASSWORD . "\n");
    fwrite(STDOUT, "Un trajet Abidjan → Bouaké est prêt pour demain.\n");
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Préparation des comptes partagés impossible : " . $exception->getMessage() . "\n");
    exit(1);
}
