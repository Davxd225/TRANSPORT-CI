<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class CompanyActivityLog
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function record(
        int $companyId,
        array $actor,
        string $action,
        string $summary,
        string $entityType = 'company',
        ?string $entityId = null,
        array $details = []
    ): void {
        $actorName = trim((string) (($actor['first_name'] ?? '') . ' ' . ($actor['last_name'] ?? '')));
        if ($actorName === '') {
            $actorName = trim((string) ($actor['name'] ?? 'Utilisateur'));
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO company_activity_logs
                (company_id, actor_user_id, actor_name, actor_role, action, entity_type,
                 entity_id, summary, details, ip_address)
             VALUES
                (:company_id, :actor_user_id, :actor_name, :actor_role, :action, :entity_type,
                 :entity_id, :summary, :details, :ip_address)'
        );
        $statement->execute([
            ':company_id' => $companyId,
            ':actor_user_id' => isset($actor['id']) ? (int) $actor['id'] : null,
            ':actor_name' => $actorName,
            ':actor_role' => (string) ($actor['role'] ?? 'inconnu'),
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':summary' => $summary,
            ':details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            ':ip_address' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);
    }

    public function listForCompany(
        int $companyId,
        int $limit,
        int $offset,
        ?int $cityId = null,
        ?string $cityName = null,
        string $search = ''
    ): array
    {
        $where = 'activity.company_id = :company_id';
        $params = [':company_id' => $companyId];
        if ($cityId !== null) {
            $where .= " AND activity.actor_role IN ('chef_gare', 'guichetier') AND (station.id_ville = :city_id";
            $params[':city_id'] = $cityId;
            if ($cityName !== null && trim($cityName) !== '') {
                $where .= ' OR LOWER(TRIM(station.city)) = LOWER(TRIM(:city_name))';
                $params[':city_name'] = $cityName;
            }
            $where .= ')';
        }
        $search = trim($search);
        if ($search !== '') {
            $where .= ' AND (activity.actor_name LIKE :search_actor
                OR activity.actor_role LIKE :search_role
                OR activity.action LIKE :search_action
                OR activity.entity_type LIKE :search_type
                OR activity.entity_id LIKE :search_id
                OR activity.summary LIKE :search_summary
                OR station.name LIKE :search_station)';
            $pattern = '%' . $search . '%';
            foreach (['actor', 'role', 'action', 'type', 'id', 'summary', 'station'] as $field) {
                $params[":search_{$field}"] = $pattern;
            }
        }

        $count = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM company_activity_logs activity
             LEFT JOIN users actor ON actor.id = activity.actor_user_id
             LEFT JOIN stations station ON station.id = actor.id_gare
             WHERE ' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            'SELECT activity.id, activity.actor_user_id, activity.actor_name,
                    activity.actor_role, activity.action, activity.entity_type,
                    activity.entity_id, activity.summary, activity.details,
                    activity.ip_address, activity.created_at, station.name AS station_name
             FROM company_activity_logs activity
             LEFT JOIN users actor ON actor.id = activity.actor_user_id
             LEFT JOIN stations station ON station.id = actor.id_gare
             WHERE ' . $where . '
             ORDER BY activity.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $items = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($items as &$item) {
            $item['details'] = json_decode((string) ($item['details'] ?? ''), true) ?: [];
        }
        unset($item);

        return ['items' => $items, 'total' => $total];
    }
}
