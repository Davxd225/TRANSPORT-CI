<?php

require_once __DIR__ . '/../config/database.php';

class User
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getProfile(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, first_name, last_name, email, phone_number, role, id_ville, id_gare, is_active, created_at, updated_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute([':id' => $userId]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function updateProfile(int $userId, string $firstName, string $lastName, string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'UPDATE users
             SET first_name = :first_name, last_name = :last_name, email = :email
             WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            ':id' => $userId,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
        ]);

        return $this->getProfile($userId);
    }

    /**
     * Récupère un utilisateur par ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, first_name, last_name, email, password_hash, role, is_active,
                   id_ville, id_gare, reset_token, reset_token_expires_at, created_at, updated_at, created_by
            FROM users
            WHERE id = :id
        ');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Récupère un utilisateur par email
     */
    public function getByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, first_name, last_name, email, password_hash, role, is_active,
                   id_ville, id_gare, reset_token, reset_token_expires_at, created_at, updated_at, created_by
            FROM users
            WHERE email = :email
        ');
        $stmt->execute([':email' => $email]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Récupère un utilisateur par son token de réinitialisation de mot de passe
     */
    public function getUserByResetToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, first_name, last_name, email, password_hash, role, is_active,
                   id_ville, id_gare, reset_token, reset_token_expires_at, created_at, updated_at, created_by
            FROM users
            WHERE reset_token = :reset_token AND reset_token IS NOT NULL
        ');
        $stmt->execute([':reset_token' => $token]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function setPasswordWithResetToken(int $userId, string $token, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 reset_token = NULL,
                 reset_token_expires_at = NULL,
                 is_active = 1,
                 updated_at = NOW()
             WHERE id = :id
               AND reset_token = :reset_token
               AND reset_token_expires_at >= NOW()
               AND role <> :client_role'
        );
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':id' => $userId,
            ':reset_token' => $token,
            ':client_role' => 'client',
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Récupère tous les utilisateurs avec un rôle spécifique
     */
    public function getByRole(string $role): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, first_name, last_name, email, role, is_active,
                   id_ville, id_gare, created_at, updated_at
            FROM users
            WHERE role = :role AND is_active = 1
            ORDER BY first_name, last_name ASC
        ');
        $stmt->execute([':role' => $role]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getAdminsVillesByCompany(int $companyId): array
    {
        $stmt = $this->pdo->prepare('
                 SELECT u.id, u.first_name, u.last_name, u.email, u.role,
                     u.is_active, u.created_at, u.updated_at, u.id_ville,
                     v.nom AS ville_name, u.reset_token, u.reset_token_expires_at,
                     u.password_hash
            FROM users u
            INNER JOIN company_users cu ON cu.user_id = u.id
            LEFT JOIN villes v ON v.id = u.id_ville AND v.company_id = cu.company_id
            WHERE cu.company_id = :company_id
              AND u.role = :role
            ORDER BY u.first_name, u.last_name ASC
        ');
        $stmt->execute([':company_id' => $companyId, ':role' => 'admin_ville']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getAdminVilleByCity(int $idVille, int $companyId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active, u.id_ville
            FROM users u
            INNER JOIN company_users cu ON cu.user_id = u.id
            WHERE u.role = :role
              AND u.id_ville = :id_ville
              AND cu.company_id = :company_id
              AND (
                  u.is_active = 1
                  OR (CHAR_LENGTH(u.password_hash) = 0 AND u.reset_token IS NOT NULL)
              )
            ORDER BY u.id DESC
            LIMIT 1
        ');
        $stmt->execute([
            ':role' => 'admin_ville',
            ':id_ville' => $idVille,
            ':company_id' => $companyId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getChefGaresByCompany(int $companyId, bool $includeInactive = false): array
    {
        $sql = '
                 SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active,
                     u.password_hash, u.reset_token, u.reset_token_expires_at,
                   u.id_gare, s.name AS gare_name, s.quartier, s.city, s.id_ville,
                   v.nom AS ville_name
            FROM users u
            INNER JOIN stations s ON s.id = u.id_gare
            INNER JOIN villes v ON v.id = s.id_ville
            WHERE u.role = :role
              AND s.company_id = :company_id
        ';
        if (!$includeInactive) {
            $sql .= ' AND u.is_active = 1';
        }
        $sql .= ' ORDER BY v.nom ASC, u.first_name, u.last_name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':company_id' => $companyId, ':role' => 'chef_gare']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getGuichetiersByCompany(int $companyId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active,
                   u.id_gare, s.name AS gare_name, s.quartier, s.city, s.id_ville,
                   v.nom AS ville_name
            FROM users u
            INNER JOIN stations s ON s.id = u.id_gare
            INNER JOIN villes v ON v.id = s.id_ville
            WHERE u.role = :role
              AND s.company_id = :company_id
              AND u.is_active = 1
            ORDER BY v.nom ASC, s.name ASC, u.first_name, u.last_name ASC
        ');
        $stmt->execute([':company_id' => $companyId, ':role' => 'guichetier']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function belongsToCompany(int $userId, int $companyId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM company_users WHERE user_id = :user_id AND company_id = :company_id LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId, ':company_id' => $companyId]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Crée un Administrateur de Ville
     */
    public function createAdminVille(string $firstName, string $lastName, string $email, string $passwordHash,
                                    int $idVille, string $resetToken, string $resetTokenExpiry, int $createdBy): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO users
                (first_name, last_name, email, password_hash, role, id_ville, reset_token,
                 reset_token_expires_at, is_active, created_by)
            VALUES
                (:first_name, :last_name, :email, :password_hash, :role, :id_ville, :reset_token,
                 :reset_token_expires_at, :is_active, :created_by)
        ');
        $stmt->execute([
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':role' => 'admin_ville',
            ':id_ville' => $idVille,
            ':reset_token' => $resetToken,
            ':reset_token_expires_at' => $resetTokenExpiry,
            ':is_active' => 0,
            ':created_by' => $createdBy
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function getCompanyIdForUser(int $userId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT company_id FROM company_users WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $companyId = $stmt->fetchColumn();

        return $companyId === false ? null : (int) $companyId;
    }

    public function getOwnedCompanyIdForUser(int $userId): ?int
    {
        $stmt = $this->pdo->prepare(
            "SELECT company_id
             FROM company_users
             WHERE user_id = :user_id AND role = 'owner'
             ORDER BY company_id ASC
             LIMIT 1"
        );
        $stmt->execute([':user_id' => $userId]);
        $companyId = $stmt->fetchColumn();

        return $companyId === false ? null : (int) $companyId;
    }

    public function getCompanyNameForUser(int $userId): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.name
             FROM companies c
             INNER JOIN company_users cu ON cu.company_id = c.id
             WHERE cu.user_id = :user_id
             ORDER BY CASE WHEN cu.role = :owner_role THEN 0 ELSE 1 END
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId, ':owner_role' => 'owner']);
        $companyName = $stmt->fetchColumn();

        return $companyName === false ? null : (string) $companyName;
    }

    public function addCompanyMembership(int $companyId, int $userId, string $membershipRole = 'agent'): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, :role)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':user_id' => $userId,
            ':role' => $membershipRole,
        ]);
    }

    /**
     * Crée un Chef de Gare avec token de réinitialisation
     */
    public function createChefGare(string $firstName, string $lastName, string $email, int $idGare,
                                  string $resetToken, string $resetTokenExpiry, int $createdBy): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO users
            (first_name, last_name, email, password_hash, role, id_gare, reset_token, reset_token_expires_at,
             is_active, created_by)
            VALUES
            (:first_name, :last_name, :email, :password_hash, :role, :id_gare, :reset_token,
             :reset_token_expires_at, :is_active, :created_by)
        ');
        $stmt->execute([
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
            ':password_hash' => '', // Mot de passe vide jusqu'à la réinitialisation
            ':role' => 'chef_gare',
            ':id_gare' => $idGare,
            ':reset_token' => $resetToken,
            ':reset_token_expires_at' => $resetTokenExpiry,
            ':is_active' => 0, // Désactivé jusqu'à la définition du mot de passe
            ':created_by' => $createdBy
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Crée un Guichetier avec token de réinitialisation
     */
    public function createGuichetier(string $firstName, string $lastName, string $email, int $idGare,
                                    string $resetToken, string $resetTokenExpiry, int $createdBy): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO users
            (first_name, last_name, email, password_hash, role, id_gare, reset_token, reset_token_expires_at,
             is_active, created_by)
            VALUES
            (:first_name, :last_name, :email, :password_hash, :role, :id_gare, :reset_token,
             :reset_token_expires_at, :is_active, :created_by)
        ');
        $stmt->execute([
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
            ':password_hash' => '',
            ':role' => 'guichetier',
            ':id_gare' => $idGare,
            ':reset_token' => $resetToken,
            ':reset_token_expires_at' => $resetTokenExpiry,
            ':is_active' => 0,
            ':created_by' => $createdBy
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Récupère les Chefs de Gare d'une ville
     */
    public function getChefGaresByVille(int $idVille, ?int $companyId = null): array
    {
        $cityName = null;
        if ($companyId !== null) {
            $cityStatement = $this->pdo->prepare(
                'SELECT nom FROM villes WHERE id = :id AND company_id = :company_id LIMIT 1'
            );
            $cityStatement->execute([':id' => $idVille, ':company_id' => $companyId]);
            $cityName = $cityStatement->fetchColumn();
            if ($cityName === false) {
                return [];
            }
        }

        $sql = '
                 SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active,
                     u.password_hash, u.reset_token, u.reset_token_expires_at,
                     u.id_gare, s.id_ville, s.name as gare_name, s.quartier, s.city
            FROM users u
            LEFT JOIN stations s ON u.id_gare = s.id
            WHERE u.role = :role
        ';
        $params = [':role' => 'chef_gare'];
        if ($cityName !== null) {
            $sql .= ' AND s.company_id = :company_id
                      AND (s.id_ville = :id_ville OR LOWER(TRIM(s.city)) = LOWER(TRIM(:city_name)))';
            $params[':company_id'] = $companyId;
            $params[':id_ville'] = $idVille;
            $params[':city_name'] = $cityName;
        } else {
            $sql .= ' AND s.id_ville = :id_ville';
            $params[':id_ville'] = $idVille;
        }
        $sql .= '
            ORDER BY u.first_name, u.last_name ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Récupère les Guichetiers d'une gare
     */
    public function getGuichetiersByGare(int $idGare): array
    {
        $stmt = $this->pdo->prepare('
                     SELECT id, first_name, last_name, email, role, is_active, created_at,
                         password_hash, reset_token, reset_token_expires_at,
                       CASE WHEN is_active = 1 THEN \'En service\' ELSE \'Invitation en attente\' END AS state
            FROM users
                 WHERE role = :role AND id_gare = :id_gare
            ORDER BY first_name, last_name ASC
        ');
        $stmt->execute([':role' => 'guichetier', ':id_gare' => $idGare]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Met à jour un utilisateur avec champs flexibles
     */
    public function updateUser(int $id, array $data): bool
    {
        $allowedFields = ['first_name', 'last_name', 'email', 'password_hash', 'role', 'is_active',
                         'id_ville', 'id_gare', 'reset_token', 'reset_token_expires_at'];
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
        $stmt = $this->pdo->prepare('UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = :id');
        return $stmt->execute($params);
    }
}