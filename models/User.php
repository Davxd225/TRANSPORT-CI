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
            'SELECT id, first_name, last_name, email, role, is_active, created_at, updated_at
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
}