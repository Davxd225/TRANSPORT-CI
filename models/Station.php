<?php

declare(strict_types=1);

class Station
{
    private PDO $pdo;

    public function __construct()
    {
        global $dbConnection;
        $this->pdo = $dbConnection ?? Database::getInstance()->getConnection();
    }

    /**
     * Récupère une gare par ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT s.id, s.company_id, s.city, s.name, s.address, s.latitude, s.longitude,
                   s.id_ville, s.quartier, s.is_active, s.created_at, s.updated_at
            FROM stations s
            WHERE s.id = :id
        ');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Récupère toutes les gares d'une ville
     */
    public function getByVille(int $idVille): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, company_id, city, name, address, quartier, latitude, longitude, is_active
            FROM stations
            WHERE id_ville = :id_ville AND is_active = 1
            ORDER BY name ASC
        ');
        $stmt->execute([':id_ville' => $idVille]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Récupère toutes les gares
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, company_id, city, name, address, quartier, latitude, longitude, is_active
            FROM stations
            WHERE is_active = 1
            ORDER BY city, name ASC
        ');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Crée une nouvelle gare
     */
    public function create(int $companyId, string $city, string $name, ?int $idVille = null,
                          ?string $quartier = null, ?string $address = null,
                          ?float $latitude = null, ?float $longitude = null): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO stations (company_id, city, name, id_ville, quartier, address, latitude, longitude)
            VALUES (:company_id, :city, :name, :id_ville, :quartier, :address, :latitude, :longitude)
        ');
        $stmt->execute([
            ':company_id' => $companyId,
            ':city' => $city,
            ':name' => $name,
            ':id_ville' => $idVille,
            ':quartier' => $quartier,
            ':address' => $address,
            ':latitude' => $latitude,
            ':longitude' => $longitude
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Met à jour une gare
     */
    public function update(int $id, array $data): bool
    {
        $allowedFields = ['city', 'name', 'quartier', 'address', 'latitude', 'longitude', 'id_ville', 'is_active'];
        $updates = [];
        $params = [':id' => $id];

        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields, true)) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $value;
            }
        }

        if (empty($updates)) {
            return false;
        }

        $updates[] = 'updated_at = CURRENT_TIMESTAMP';
        $stmt = $this->pdo->prepare('UPDATE stations SET ' . implode(', ', $updates) . ' WHERE id = :id');
        return $stmt->execute($params);
    }
}
