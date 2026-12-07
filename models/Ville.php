<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/CityName.php';

class Ville
{
    private PDO $pdo;

    public function __construct()
    {
        global $dbConnection;
        $this->pdo = $dbConnection ?? Database::getInstance()->getConnection();
    }

    /**
     * Récupère toutes les villes
     */
    public function getAll(?int $companyId = null): array
    {
        $query = '
            SELECT id, nom, region, is_active, created_at, updated_at
            FROM villes
            WHERE is_active = 1
        ';
        $params = [];

        if ($companyId !== null) {
            $query .= ' AND company_id = :company_id';
            $params[':company_id'] = $companyId;
        }

        $query .= ' ORDER BY nom ASC';
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $villes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($villes as &$ville) {
            $ville['nom'] = CityName::canonicalize((string) $ville['nom']);
        }
        unset($ville);

        return $villes;
    }

    /**
     * Récupère une ville par ID
     */
    public function getById(int $id, ?int $companyId = null): ?array
    {
        $query = '
            SELECT id, nom, region, is_active, created_at, updated_at
            FROM villes
            WHERE id = :id
        ';
        $params = [':id' => $id];

        if ($companyId !== null) {
            $query .= ' AND company_id = :company_id';
            $params[':company_id'] = $companyId;
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            $result['nom'] = CityName::canonicalize((string) $result['nom']);
        }
        return $result ?: null;
    }

    /**
     * Crée une nouvelle ville
     */
    public function create(string $nom, ?string $region = null, ?int $companyId = null): int
    {
        $nom = CityName::canonicalize($nom);
        $stmt = $this->pdo->prepare('
            INSERT INTO villes (nom, region, company_id)
            VALUES (:nom, :region, :company_id)
        ');
        $stmt->execute([
            ':nom' => $nom,
            ':region' => $region,
            ':company_id' => $companyId,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Met à jour une ville
     */
    public function update(int $id, array $data, ?int $companyId = null): bool
    {
        $allowedFields = ['nom', 'region', 'is_active'];
        $updates = [];
        $params = [':id' => $id];

        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields, true)) {
                if ($field === 'nom') {
                    $value = CityName::canonicalize((string) $value);
                }
                $updates[] = "$field = :$field";
                $params[":$field"] = $value;
            }
        }

        if (empty($updates)) {
            return false;
        }

        $updates[] = 'updated_at = CURRENT_TIMESTAMP';
        $where = 'id = :id';
        if ($companyId !== null) {
            $where .= ' AND company_id = :company_id';
            $params[':company_id'] = $companyId;
        }
        $stmt = $this->pdo->prepare('UPDATE villes SET ' . implode(', ', $updates) . ' WHERE ' . $where);
        return $stmt->execute($params);
    }

    /**
     * Supprime une ville
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM villes WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Récupère les gares d'une ville
     */
    public function getGares(int $idVille): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, name, address, quartier, latitude, longitude
            FROM stations
            WHERE id_ville = :id_ville AND is_active = 1
            ORDER BY name ASC
        ');
        $stmt->execute([':id_ville' => $idVille]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
