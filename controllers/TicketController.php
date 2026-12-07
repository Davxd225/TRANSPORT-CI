<?php
// On importe le modèle Ticket pour pouvoir l'utiliser
require_once __DIR__ . '/../models/Ticket.php';

class TicketController {
    private $db;
    private $ticketModel;

    // Quand on appelle le contrôleur, on lui donne la connexion à la base de données
    public function __construct($db) {
        $this->db = $db;
        $this->ticketModel = new Ticket($db);
    }

    // La fonction principale qui fait les vérifications
    public function validateTicket(string $identifier, array $user, ?int $stationId = null): array {
        if ($identifier === '') {
            return ['success' => false, 'message' => 'Aucun code de billet reçu.'];
        }

        return $this->ticketModel->validate($identifier, (int) $user['id'], $stationId);
    }

    public function getTicket(int $ticketId, array $user): void
    {
        $ticket = $this->ticketModel->getForClient($ticketId, (int) $user['id']);

        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['message' => 'Billet introuvable.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $this->jsonResponse(200, $ticket);
    }

    private function jsonResponse(int $statusCode, array $data): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
?>