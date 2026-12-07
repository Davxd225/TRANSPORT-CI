<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class CompanySession
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public static function recordForUser(
        PDO $pdo,
        int $userId,
        string $tokenHash,
        string $actorName,
        string $actorRole
    ): void {
        $companyLookup = $pdo->prepare(
            'SELECT company_id, role AS membership_role FROM company_users WHERE user_id = :membership_user_id
             UNION ALL
             SELECT station.company_id, NULL AS membership_role
             FROM stations station
             INNER JOIN users company_user ON company_user.id_gare = station.id
             WHERE company_user.id = :station_user_id
             LIMIT 1'
        );
        $companyLookup->execute([
            ':membership_user_id' => $userId,
            ':station_user_id' => $userId,
        ]);
        $company = $companyLookup->fetch(PDO::FETCH_ASSOC) ?: [];
        $companyId = (int) ($company['company_id'] ?? 0);
        if ($companyId <= 0) return;
        if (($company['membership_role'] ?? '') === 'owner') {
            $actorRole = 'assistant';
        }

        self::insertSession($pdo, $companyId, $userId, $tokenHash, $actorName, $actorRole);
    }

    private static function insertSession(
        PDO $pdo,
        int $companyId,
        int $userId,
        string $tokenHash,
        string $actorName,
        string $actorRole
    ): void {
        $statement = $pdo->prepare(
            'INSERT INTO company_member_sessions
                (company_id, user_id, token_hash, actor_name, actor_role, ip_address, user_agent)
             VALUES
                (:company_id, :user_id, :token_hash, :actor_name, :actor_role, :ip_address, :user_agent)'
        );
        $statement->execute([
            ':company_id' => $companyId,
            ':user_id' => $userId,
            ':token_hash' => $tokenHash,
            ':actor_name' => $actorName,
            ':actor_role' => $actorRole,
            ':ip_address' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ':user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    }

    public static function touchToken(PDO $pdo, string $tokenHash): void
    {
        $statement = $pdo->prepare(
            'UPDATE company_member_sessions
             SET last_seen_at = NOW()
             WHERE token_hash = :token_hash
               AND ended_at IS NULL
               AND last_seen_at < NOW() - INTERVAL 1 MINUTE'
        );
        $statement->execute([':token_hash' => $tokenHash]);
    }

    public function endToken(string $tokenHash): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE company_member_sessions
             SET ended_at = NOW(), last_seen_at = NOW()
             WHERE token_hash = :token_hash AND ended_at IS NULL'
        );
        $statement->execute([':token_hash' => $tokenHash]);
    }

    public function listForCompany(int $companyId, int $limit, int $offset, string $role = ''): array
    {
        $where = 'company_id = :company_id';
        $params = [':company_id' => $companyId];
        if ($role !== '') {
            $where .= ' AND actor_role = :role';
            $params[':role'] = $role;
        }

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM company_member_sessions WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statsStatement = $this->pdo->prepare(
            'SELECT
                COUNT(DISTINCT CASE
                    WHEN ended_at IS NULL AND last_seen_at >= NOW() - INTERVAL 15 MINUTE THEN user_id
                    ELSE NULL
                END) AS online_count,
                COUNT(DISTINCT CASE
                    WHEN last_seen_at >= CURDATE() THEN user_id
                    ELSE NULL
                END) AS active_today_count,
                MAX(logged_in_at) AS latest_login_at
             FROM company_member_sessions
             WHERE company_id = :company_id'
        );
        $statsStatement->execute([':company_id' => $companyId]);
        $stats = $statsStatement->fetch(PDO::FETCH_ASSOC) ?: [];

        $statement = $this->pdo->prepare(
            'SELECT id, user_id, actor_name, actor_role, ip_address, user_agent,
                    logged_in_at, last_seen_at, ended_at,
                    (ended_at IS NULL AND last_seen_at >= NOW() - INTERVAL 15 MINUTE) AS is_online
             FROM company_member_sessions
             WHERE ' . $where . '
             ORDER BY logged_in_at DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
            'online_count' => (int) ($stats['online_count'] ?? 0),
            'active_today_count' => (int) ($stats['active_today_count'] ?? 0),
            'latest_login_at' => $stats['latest_login_at'] ?? null,
        ];
    }
}