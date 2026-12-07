<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Review.php';

class ReviewController
{
    private Review $reviewModel;

    public function __construct()
    {
        $this->reviewModel = new Review();
    }

    public function createReview(array $user): void
    {
        $input = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($input)) {
            $this->jsonResponse(400, ['success' => false, 'message' => 'Corps JSON invalide.']);
            return;
        }

        $bookingId = isset($input['booking_id']) ? (int) $input['booking_id'] : 0;
        $rating = isset($input['rating']) ? (int) $input['rating'] : 0;
        $tags = is_array($input['tags'] ?? null) ? $input['tags'] : [];
        $comment = isset($input['comment']) ? trim((string) $input['comment']) : null;

        if ($bookingId <= 0) {
            $this->jsonResponse(422, ['success' => false, 'message' => 'booking_id est obligatoire.']);
            return;
        }

        $result = $this->reviewModel->createForClient((int) $user['id'], $bookingId, $rating, $tags, $comment);

        if (!$result['success']) {
            $this->jsonResponse(400, ['success' => false, 'message' => $result['message']]);
            return;
        }

        $this->jsonResponse(201, ['success' => true, 'data' => $result['review']]);
    }

    public function getCompanyReviews(int $companyId): void
    {
        $reviews = $this->reviewModel->getByCompany($companyId);
        $this->jsonResponse(200, ['success' => true, 'data' => $reviews]);
    }

    private function jsonResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
