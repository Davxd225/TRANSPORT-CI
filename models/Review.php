<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Review
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function createForClient(int $clientId, int $bookingId, int $rating, array $tags, ?string $comment): array
    {
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'message' => 'La note doit être comprise entre 1 et 5.'];
        }

        $bookingQuery = "
            SELECT b.id, b.client_id, b.trip_id, t.company_id
            FROM bookings b
            INNER JOIN trips t ON t.id = b.trip_id
            WHERE b.id = :booking_id AND b.client_id = :client_id
            LIMIT 1
        ";

        $bookingStmt = $this->pdo->prepare($bookingQuery);
        $bookingStmt->execute([
            ':booking_id' => $bookingId,
            ':client_id' => $clientId,
        ]);
        $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            return ['success' => false, 'message' => 'Réservation introuvable ou non autorisée.'];
        }

        $cleanComment = trim((string) ($comment ?? ''));
        $normalizedTags = [];
        foreach ($tags as $tag) {
            $label = trim((string) $tag);
            if ($label !== '') {
                $normalizedTags[] = $label;
            }
        }
        $normalizedTags = array_values(array_unique(array_slice($normalizedTags, 0, 5)));

        $this->pdo->beginTransaction();

        try {
            $insertReview = "
                INSERT INTO reviews (booking_id, client_id, company_id, rating, comment, created_at)
                VALUES (:booking_id, :client_id, :company_id, :rating, :comment, NOW())
            ";

            $reviewStmt = $this->pdo->prepare($insertReview);
            $reviewStmt->execute([
                ':booking_id' => $bookingId,
                ':client_id' => $clientId,
                ':company_id' => (int) $booking['company_id'],
                ':rating' => $rating,
                ':comment' => $cleanComment !== '' ? $cleanComment : null,
            ]);

            $reviewId = (int) $this->pdo->lastInsertId();

            foreach ($normalizedTags as $tagLabel) {
                $tagStmt = $this->pdo->prepare("SELECT id FROM review_tags WHERE LOWER(label) = LOWER(:label) LIMIT 1");
                $tagStmt->execute([':label' => $tagLabel]);
                $tag = $tagStmt->fetch(PDO::FETCH_ASSOC);

                if (!$tag) {
                    $insertTag = $this->pdo->prepare("INSERT INTO review_tags (label) VALUES (:label)");
                    $insertTag->execute([':label' => $tagLabel]);
                    $tagId = (int) $this->pdo->lastInsertId();
                } else {
                    $tagId = (int) $tag['id'];
                }

                $assignStmt = $this->pdo->prepare("
                    INSERT INTO review_tag_assignments (review_id, tag_id)
                    VALUES (:review_id, :tag_id)
                    ON DUPLICATE KEY UPDATE tag_id = tag_id
                ");
                $assignStmt->execute([
                    ':review_id' => $reviewId,
                    ':tag_id' => $tagId,
                ]);
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'review' => [
                    'id' => $reviewId,
                    'booking_id' => $bookingId,
                    'rating' => $rating,
                    'tags' => $normalizedTags,
                    'comment' => $cleanComment,
                ],
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Erreur lors de l’enregistrement de l’avis : ' . $e->getMessage()];
        }
    }

    public function getByCompany(int $companyId): array
    {
        $sql = "
            SELECT
                r.id,
                r.booking_id,
                r.rating,
                r.comment,
                r.created_at,
                GROUP_CONCAT(DISTINCT rt.label ORDER BY rt.label SEPARATOR ', ') AS tags
            FROM reviews r
            INNER JOIN companies c ON c.id = r.company_id
            LEFT JOIN review_tag_assignments rta ON rta.review_id = r.id
            LEFT JOIN review_tags rt ON rt.id = rta.tag_id
            WHERE r.company_id = :company_id
            GROUP BY r.id, r.booking_id, r.rating, r.comment, r.created_at
            ORDER BY r.created_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':company_id' => $companyId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
