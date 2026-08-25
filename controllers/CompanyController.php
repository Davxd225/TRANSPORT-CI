<?php

require_once __DIR__ . '/../models/Company.php';

class CompanyController
{
    private Company $companyModel;

    public function __construct()
    {
        $this->companyModel = new Company();
    }

    public function getMe(array $user): void
    {
        $company = $this->companyModel->getForUser((int) $user['id']);
        if (!$company) {
            $this->respond(404, ['message' => 'Aucune compagnie associée à ce compte.']);
        }

        $this->respond(200, $company);
    }

    public function getAgents(array $user): void
    {
        $company = $this->requiredCompany($user);
        $this->respond(200, $this->companyModel->getAgents((int) $company['id']));
    }

    public function getStations(array $user): void
    {
        $company = $this->requiredCompany($user);
        $this->respond(200, $this->companyModel->getStations((int) $company['id']));
    }

    public function createStation(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode(file_get_contents('php://input'), true);

        $city = trim((string) ($input['city'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        if ($city === '' || $name === '') {
            $this->respond(422, ['message' => 'La ville et le nom de la gare sont obligatoires.']);
        }

        try {
            $stationId = $this->companyModel->createStation((int) $company['id'], [
                'city' => $city,
                'name' => $name,
                'address' => trim((string) ($input['address'] ?? '')),
                'latitude' => $input['latitude'] ?? null,
                'longitude' => $input['longitude'] ?? null,
            ]);
            $this->respond(201, ['success' => true, 'station_id' => $stationId]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Une gare portant ce nom existe déjà dans cette compagnie.']);
        }
    }

    public function getBuses(array $user): void
    {
        $company = $this->requiredCompany($user);
        $this->respond(200, $this->companyModel->getBuses((int) $company['id']));
    }

    public function createBus(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        try {
            $busId = $this->companyModel->createBus((int) $company['id'], [
                'registration_number' => trim((string) ($input['registration_number'] ?? '')),
                'label' => trim((string) ($input['label'] ?? '')),
                'bus_type' => trim((string) ($input['bus_type'] ?? 'Classique')),
                'total_seats' => (int) ($input['total_seats'] ?? 0),
            ]);
            $this->respond(201, ['success' => true, 'bus_id' => $busId]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Un car avec cette immatriculation existe déjà.']);
        }
    }

    public function updateBus(array $user, int $busId): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        try {
            $updated = $this->companyModel->updateBus((int) $company['id'], $busId, [
                'registration_number' => trim((string) ($input['registration_number'] ?? '')),
                'label' => trim((string) ($input['label'] ?? '')),
                'bus_type' => trim((string) ($input['bus_type'] ?? 'Classique')),
                'total_seats' => (int) ($input['total_seats'] ?? 0),
            ]);

            if (!$updated) {
                $this->respond(404, ['message' => 'Car introuvable pour cette compagnie.']);
            }

            $this->respond(200, ['success' => true]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Un car avec cette immatriculation existe déjà.']);
        }
    }

    public function deactivateBus(array $user, int $busId): void
    {
        $company = $this->requiredOwnerCompany($user);
        $deactivated = $this->companyModel->deactivateBus((int) $company['id'], $busId);

        if (!$deactivated) {
            $this->respond(404, ['message' => 'Car introuvable pour cette compagnie.']);
        }

        $this->respond(200, ['success' => true]);
    }

    public function getTrips(array $user): void
    {
        $company = $this->requiredCompany($user);
        $this->respond(200, $this->companyModel->getTrips((int) $company['id']));
    }

    public function createTrip(array $user): void
    {
        $company = $this->requiredCompany($user);
        $input = json_decode(file_get_contents('php://input'), true);
        $required = [
            'departure_station_id', 'arrival_station_id', 'departure_date',
            'departure_time', 'arrival_date', 'arrival_time', 'price',
            'available_seats', 'status',
        ];

        foreach ($required as $field) {
            if (!isset($input[$field]) || $input[$field] === '') {
                $this->respond(422, ['message' => "Le champ {$field} est obligatoire."]);
            }
        }

        if ((int) $input['departure_station_id'] === (int) $input['arrival_station_id']) {
            $this->respond(422, ['message' => 'Les gares de départ et d’arrivée doivent être différentes.']);
        }

        if (!in_array($input['status'], ['brouillon', 'publie'], true)) {
            $this->respond(422, ['message' => 'Statut de trajet invalide.']);
        }

        try {
            $tripId = $this->companyModel->createTrip((int) $company['id'], [
                'bus_id' => isset($input['bus_id']) ? (int) $input['bus_id'] : null,
                'departure_station_id' => (int) $input['departure_station_id'],
                'arrival_station_id' => (int) $input['arrival_station_id'],
                'departure_date' => $input['departure_date'],
                'departure_time' => $input['departure_time'],
                'arrival_date' => $input['arrival_date'],
                'arrival_time' => $input['arrival_time'],
                'price' => (float) $input['price'],
                'available_seats' => (int) $input['available_seats'],
                'status' => $input['status'],
            ]);
            $this->respond(201, ['success' => true, 'trip_id' => $tripId]);
        } catch (PDOException $exception) {
            $this->respond(422, ['message' => 'Les ressources sélectionnées ne sont pas valides pour cette compagnie.']);
        }
    }

    private function requiredCompany(array $user): array
    {
        $company = $this->companyModel->getForUser((int) $user['id']);
        if (!$company) {
            $this->respond(404, ['message' => 'Aucune compagnie associée à ce compte.']);
        }

        return $company;
    }

    private function requiredOwnerCompany(array $user): array
    {
        $company = $this->requiredCompany($user);
        if ($company['membership_role'] !== 'owner' && $user['role'] !== 'admin') {
            $this->respond(403, ['message' => 'Seul le propriétaire de la compagnie peut modifier ses ressources.']);
        }

        return $company;
    }

    private function respond(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}