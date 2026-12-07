<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class NotificationController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function listForUser(array $user): void
    {
        $sql = "
            SELECT id, user_id, title, message, type, is_read, created_at
            FROM notifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 20
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => (int) $user['id']]);
        $unreadStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0'
        );
        $unreadStmt->execute([':user_id' => (int) $user['id']]);

        $this->jsonResponse(200, [
            'success' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'unread_count' => (int) $unreadStmt->fetchColumn(),
        ]);
    }

    public function markRead(array $user, int $notificationId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id"
        );
        $stmt->execute([
            ':id' => $notificationId,
            ':user_id' => (int) $user['id'],
        ]);

        $this->jsonResponse(200, ['success' => true, 'message' => 'Notification marquée comme lue.']);
    }

    public function markAllRead(array $user): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0'
        );
        $stmt->execute([':user_id' => (int) $user['id']]);

        $this->jsonResponse(200, ['success' => true, 'message' => 'Notifications marquées comme lues.']);
    }

    private function jsonResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
