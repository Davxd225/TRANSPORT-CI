<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Notification
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function createForUser(int $userId, string $title, string $message, string $type = 'info'): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (:user_id, :title, :message, :type, 0, NOW())"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':title' => $title,
            ':message' => $message,
            ':type' => $type,
        ]);
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, title, message, type, is_read, created_at FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 20"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
