<?php

require_once __DIR__ . '/../config/database.php';

class Company
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getForUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.name, c.logo_url, c.rating, c.reviews_count, c.is_active,
                    cu.role AS membership_role
             FROM companies c
             INNER JOIN company_users cu ON cu.company_id = c.id
             WHERE cu.user_id = :user_id AND c.is_active = 1
             LIMIT 1'
        );
        $statement->execute([':user_id' => $userId]);
        $company = $statement->fetch(PDO::FETCH_ASSOC);

        return $company ?: null;
    }

    public function getAgents(int $companyId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.first_name, u.last_name, u.email, u.is_active,
                    cu.role, cu.created_at
             FROM company_users cu
             INNER JOIN users u ON u.id = cu.user_id
             WHERE cu.company_id = :company_id
             ORDER BY u.last_name, u.first_name'
        );
        $statement->execute([':company_id' => $companyId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStations(int $companyId): array
    {
        return $this->getResources(
            'SELECT id, city, name, address, latitude, longitude, is_active
             FROM stations WHERE company_id = :company_id ORDER BY city, name',
            $companyId
        );
    }

    public function getBuses(int $companyId): array
    {
        return $this->getResources(
            'SELECT id, registration_number, label, bus_type, total_seats, is_active
             FROM buses WHERE company_id = :company_id ORDER BY registration_number',
            $companyId
        );
    }

    public function createBus(int $companyId, array $data): int
    {
        $registrationNumber = trim((string) ($data['registration_number'] ?? ''));
        $label = trim((string) ($data['label'] ?? ''));
        $busType = trim((string) ($data['bus_type'] ?? 'Classique'));
        $totalSeats = (int) ($data['total_seats'] ?? 0);

        if ($registrationNumber === '' || $totalSeats < 1) {
            throw new InvalidArgumentException('Immatriculation et nombre de sièges obligatoires.');
        }

        if (!in_array($busType, ['VIP', 'Climatisé', 'Classique'], true)) {
            throw new InvalidArgumentException('Type de car invalide.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO buses (company_id, registration_number, label, bus_type, total_seats)
             VALUES (:company_id, :registration_number, :label, :bus_type, :total_seats)'
        );
        $statement->execute([
            ':company_id' => $companyId,
            ':registration_number' => $registrationNumber,
            ':label' => $label !== '' ? $label : null,
            ':bus_type' => $busType,
            ':total_seats' => $totalSeats,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateBus(int $companyId, int $id, array $data): bool
    {
        $bus = $this->getBusForCompany($companyId, $id);
        if (!$bus) {
            return false;
        }

        $registrationNumber = trim((string) ($data['registration_number'] ?? ''));
        $label = trim((string) ($data['label'] ?? ''));
        $busType = trim((string) ($data['bus_type'] ?? 'Classique'));
        $totalSeats = (int) ($data['total_seats'] ?? 0);

        if ($registrationNumber === '' || $totalSeats < 1) {
            throw new InvalidArgumentException('Immatriculation et nombre de sièges obligatoires.');
        }

        if (!in_array($busType, ['VIP', 'Climatisé', 'Classique'], true)) {
            throw new InvalidArgumentException('Type de car invalide.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE buses
             SET registration_number = :registration_number,
                 label = :label,
                 bus_type = :bus_type,
                 total_seats = :total_seats
             WHERE id = :id AND company_id = :company_id'
        );

        return $statement->execute([
            ':registration_number' => $registrationNumber,
            ':label' => $label !== '' ? $label : null,
            ':bus_type' => $busType,
            ':total_seats' => $totalSeats,
            ':id' => $id,
            ':company_id' => $companyId,
        ]);
    }

    public function deactivateBus(int $companyId, int $id): bool
    {
        $bus = $this->getBusForCompany($companyId, $id);
        if (!$bus) {
            return false;
        }

        $statement = $this->pdo->prepare(
            'UPDATE buses SET is_active = 0 WHERE id = :id AND company_id = :company_id'
        );

        return $statement->execute([
            ':id' => $id,
            ':company_id' => $companyId,
        ]);
    }

    public function createStation(int $companyId, array $input): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO stations (company_id, city, name, address, latitude, longitude)
             VALUES (:company_id, :city, :name, :address, :latitude, :longitude)'
        );
        $statement->execute([
            ':company_id' => $companyId,
            ':city' => $input['city'],
            ':name' => $input['name'],
            ':address' => $input['address'] ?: null,
            ':latitude' => $input['latitude'] ?: null,
            ':longitude' => $input['longitude'] ?: null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function getTrips(int $companyId): array
    {
        return $this->getResources(
            'SELECT t.id, t.departure_date, t.departure_time, t.arrival_date,
                    t.arrival_time, t.price, t.available_seats, t.status,
                    s1.name AS departure_station, s2.name AS arrival_station,
                    b.label AS bus_label, b.registration_number
             FROM trips t
             INNER JOIN stations s1 ON s1.id = t.departure_station_id
             INNER JOIN stations s2 ON s2.id = t.arrival_station_id
             LEFT JOIN buses b ON b.id = t.bus_id
             WHERE t.company_id = :company_id
             ORDER BY t.departure_date DESC, t.departure_time DESC',
            $companyId
        );
    }

    public function createTrip(int $companyId, array $input): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO trips (
                company_id, bus_id, departure_station_id, arrival_station_id,
                departure_date, departure_time, arrival_date, arrival_time,
                price, available_seats, status
             ) VALUES (
                :company_id, :bus_id, :departure_station_id, :arrival_station_id,
                :departure_date, :departure_time, :arrival_date, :arrival_time,
                :price, :available_seats, :status
             )'
        );
        $statement->execute([
            ':company_id' => $companyId,
            ':bus_id' => $input['bus_id'] ?: null,
            ':departure_station_id' => $input['departure_station_id'],
            ':arrival_station_id' => $input['arrival_station_id'],
            ':departure_date' => $input['departure_date'],
            ':departure_time' => $input['departure_time'],
            ':arrival_date' => $input['arrival_date'],
            ':arrival_time' => $input['arrival_time'],
            ':price' => $input['price'],
            ':available_seats' => $input['available_seats'],
            ':status' => $input['status'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    private function getBusForCompany(int $companyId, int $busId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, registration_number, label, bus_type, total_seats, is_active
             FROM buses
             WHERE id = :id AND company_id = :company_id
             LIMIT 1'
        );
        $statement->execute([
            ':id' => $busId,
            ':company_id' => $companyId,
        ]);
        $bus = $statement->fetch(PDO::FETCH_ASSOC);

        return $bus ?: null;
    }

    private function getResources(string $sql, int $companyId): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute([':company_id' => $companyId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}