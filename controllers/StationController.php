<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/CityName.php';

class StationController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getCompanyStations(int $companyId): void
    {
        $statement = $this->pdo->prepare('
            SELECT id, city, name, quartier, address, latitude, longitude, is_active
            FROM stations
            WHERE company_id = :company_id AND is_active = 1
            ORDER BY city ASC, name ASC
        ');

        $statement->execute([':company_id' => $companyId]);
        $stations = $this->normalizeStationCities($statement->fetchAll(PDO::FETCH_ASSOC));

        if (empty($stations)) {
            http_response_code(404);
            echo json_encode(['message' => 'Aucune gare trouvée pour cette compagnie.']);
            return;
        }

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($stations, JSON_UNESCAPED_UNICODE);
    }

    public function getPublicStations(): void
    {
        $companyId = isset($_GET['company_id']) ? (int) $_GET['company_id'] : 0;
        $city = trim((string) ($_GET['city'] ?? ''));
        $sql = '
            SELECT s.id, s.company_id, s.city, s.name, s.address, s.latitude, s.longitude,
                c.name AS company_name
            FROM stations s
            INNER JOIN companies c ON c.id = s.company_id
            WHERE s.is_active = 1
        ';

        $parameters = [];
        if ($companyId > 0) {
            $sql .= ' AND s.company_id = :company_id';
            $parameters[':company_id'] = $companyId;
        }
        $sql .= ' ORDER BY s.city ASC, s.name ASC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        $stations = $this->normalizeStationCities($statement->fetchAll(PDO::FETCH_ASSOC));
        if ($city !== '') {
            $cityKey = CityName::key($city);
            $stations = array_values(array_filter(
                $stations,
                static fn (array $station): bool => CityName::key((string) $station['city']) === $cityKey,
            ));
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($stations, JSON_UNESCAPED_UNICODE);
    }

    private function normalizeStationCities(array $stations): array
    {
        foreach ($stations as &$station) {
            $station['city'] = CityName::canonicalize((string) ($station['city'] ?? ''));
        }
        unset($station);

        return $stations;
    }
}
