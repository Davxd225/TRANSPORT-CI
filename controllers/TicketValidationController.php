<?php

require_once __DIR__ . '/../models/CompanyActivityLog.php';

/**
 * ============================================================
 * CONTRÔLEUR DE VALIDATION DES BILLETS
 * ============================================================
 * Gère la validation rapide des billets par les guichetiers
 * 
 * Endpoints:
 * - POST /api/tickets/validate
 * - GET /api/tickets/validation-history
 * - GET /api/tickets/validation-history/stats
 */

class TicketValidationController
{
    private $db;
    private $userId;

    public function __construct($db, $userId)
    {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * Valide un billet en scannant un code QR ou en saisissant un code
     * 
     * POST /api/tickets/validate
     * Body: {
     *   "qr_payload": "QR-2026-0001" | "reservation_code": "RES-12345"
     *   "station_id": 1 (optionnel)
     * }
     */
    public function validateTicket()
    {
        // Récupérer les données de la requête
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Valider que l'on a au moins un identifiant
        if (empty($data['qr_payload']) && empty($data['reservation_code'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Code QR ou réservation requis'
            ]);
            return;
        }

        // Récupérer l'identifiant du ticket
        $ticketId = $data['qr_payload'] ?? $data['reservation_code'] ?? null;
        $stationId = $data['station_id'] ?? $this->getUserStationId();

        // Chercher le billet dans la BD
        $ticket = $this->getTicketByCode($ticketId, $stationId);

        if (!$ticket) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'status' => 'invalid',
                'message' => 'ERREUR : Billet expiré ou inconnu !'
            ]);
            return;
        }

        // Vérifier si le billet n'a pas déjà été scanné
        if ($this->isTicketAlreadyValidated($ticket['id'])) {
            $lastScan = $this->getLastScanInfo($ticket['id']);
            
            http_response_code(200);
            echo json_encode([
                'success' => false,
                'status' => 'already_scanned',
                'message' => 'ERREUR : Billet déjà validé !',
                'data' => [
                    'ticket_id' => $ticket['qr_code'],
                    'passenger_name' => $ticket['passenger_name'],
                    'destination' => $ticket['destination'],
                    'departure_time' => $ticket['departure_time'],
                    'previous_scan_time' => $lastScan['scanned_at'] ?? null,
                    'previous_scan_station' => $lastScan['station_name'] ?? null
                ]
            ]);
            return;
        }

        // Vérifier que le billet n'est pas expiré
        if (strtotime($ticket['departure_time']) < time()) {
            http_response_code(200);
            echo json_encode([
                'success' => false,
                'status' => 'expired',
                'message' => 'ERREUR : Le billet est expiré !'
            ]);
            return;
        }

        // ✅ Billet valide ! Enregistrer la validation
        $this->recordValidation($ticket['id'], $stationId);

        // Retourner les informations du billet
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'status' => 'valid',
            'message' => 'Billet Valide',
            'data' => [
                'ticket_id' => $ticket['qr_code'],
                'reservation_id' => $ticket['reservation_id'] ?? null,
                'passenger_name' => $ticket['passenger_name'],
                'destination' => $ticket['destination'],
                'departure_time' => $ticket['departure_time'],
                'departure_station' => $ticket['departure_station'],
                'arrival_station' => $ticket['arrival_station'],
                'price' => $ticket['price'],
                'class' => $ticket['class'] ?? 'Standard',
                'seat' => $ticket['seat'] ?? null
            ]
        ]);
    }

    /**
     * Récupère l'historique des validations pour aujourd'hui
     * 
     * GET /api/tickets/validation-history?limit=10&offset=0
     */
    public function getValidationHistory()
    {
        $limit = $_GET['limit'] ?? 10;
        $offset = $_GET['offset'] ?? 0;

        // Sécuriser les paramètres
        $limit = min(intval($limit), 100);
        $offset = max(0, intval($offset));

        $query = "
            SELECT 
                v.id,
                t.qr_code as ticket_id,
                b.passenger_name,
                tr.destination,
                v.created_at as validation_time,
                CASE 
                    WHEN v.validated_at IS NOT NULL THEN 'success'
                    ELSE 'error'
                END as status
            FROM ticket_validations v
            JOIN tickets t ON v.ticket_id = t.id
            JOIN bookings b ON t.booking_id = b.id
            JOIN trips tr ON b.trip_id = tr.id
            WHERE v.guichetier_id = :user_id
                AND DATE(v.created_at) = CURDATE()
            ORDER BY v.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $this->userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $validations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer le total
        $countQuery = "
            SELECT COUNT(*) as total FROM ticket_validations
            WHERE guichetier_id = :user_id
                AND DATE(created_at) = CURDATE()
        ";

        $countStmt = $this->db->prepare($countQuery);
        $countStmt->bindParam(':user_id', $this->userId);
        $countStmt->execute();
        $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data' => $validations,
            'total' => $countResult['total'],
            'limit' => $limit,
            'offset' => $offset
        ]);
    }

    /**
     * Récupère les statistiques de validation pour aujourd'hui
     * 
     * GET /api/tickets/validation-history/stats
     */
    public function getValidationStats()
    {
        // Stats globales
        $statsQuery = "
            SELECT 
                COUNT(*) as total_scanned,
                SUM(CASE WHEN validated_at IS NOT NULL THEN 1 ELSE 0 END) as total_valid,
                SUM(CASE WHEN validated_at IS NULL THEN 1 ELSE 0 END) as total_errors,
                MAX(created_at) as last_scan_time
            FROM ticket_validations
            WHERE guichetier_id = :user_id
                AND DATE(created_at) = CURDATE()
        ";

        $statsStmt = $this->db->prepare($statsQuery);
        $statsStmt->bindParam(':user_id', $this->userId);
        $statsStmt->execute();
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

        // Breakdown des erreurs
        $errorQuery = "
            SELECT 
                error_type,
                COUNT(*) as count
            FROM ticket_validations
            WHERE guichetier_id = :user_id
                AND DATE(created_at) = CURDATE()
                AND validated_at IS NULL
            GROUP BY error_type
        ";

        $errorStmt = $this->db->prepare($errorQuery);
        $errorStmt->bindParam(':user_id', $this->userId);
        $errorStmt->execute();
        $errors = $errorStmt->fetchAll(PDO::FETCH_ASSOC);

        $errorBreakdown = [];
        foreach ($errors as $error) {
            $errorBreakdown[$error['error_type']] = intval($error['count']);
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'total_scanned' => intval($stats['total_scanned']) ?? 0,
                'total_valid' => intval($stats['total_valid']) ?? 0,
                'total_errors' => intval($stats['total_errors']) ?? 0,
                'error_breakdown' => $errorBreakdown,
                'last_scan_time' => $stats['last_scan_time'] ? 
                    date('H:i', strtotime($stats['last_scan_time'])) : 'N/A'
            ]
        ]);
    }

    // ============================================================
    // MÉTHODES PRIVÉES
    // ============================================================

    /**
     * Récupère un billet par code QR ou réservation
     */
    private function getTicketByCode($code, $stationId)
    {
        $query = "
            SELECT 
                t.id,
                t.qr_code,
                t.reservation_id,
                b.passenger_name,
                tr.destination,
                tr.departure_time,
                ts.nom as departure_station,
                ts2.nom as arrival_station,
                tr.price,
                b.class,
                b.seat_number as seat
            FROM tickets t
            JOIN bookings b ON t.booking_id = b.id
            JOIN trips tr ON b.trip_id = tr.id
            JOIN stations ts ON tr.station_id_depart = ts.id
            JOIN stations ts2 ON tr.station_id_arrivee = ts2.id
            WHERE (t.qr_code = :code OR b.reservation_code = :code)
                AND tr.station_id_arrivee = :station_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':code', $code);
        $stmt->bindParam(':station_id', $stationId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Vérifie si un ticket a déjà été validé (scanné)
     */
    private function isTicketAlreadyValidated($ticketId)
    {
        $query = "
            SELECT COUNT(*) as count 
            FROM ticket_validations 
            WHERE ticket_id = :ticket_id 
                AND validated_at IS NOT NULL
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':ticket_id', $ticketId);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval($result['count']) > 0;
    }

    /**
     * Récupère les infos du scan précédent
     */
    private function getLastScanInfo($ticketId)
    {
        $query = "
            SELECT 
                v.created_at as scanned_at,
                s.nom as station_name
            FROM ticket_validations v
            JOIN stations s ON v.station_id = s.id
            WHERE v.ticket_id = :ticket_id
            ORDER BY v.created_at DESC
            LIMIT 1
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':ticket_id', $ticketId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Enregistre une validation de ticket
     */
    private function recordValidation($ticketId, $stationId)
    {
        $query = "
            INSERT INTO ticket_validations (
                ticket_id, 
                guichetier_id, 
                station_id, 
                validated_at, 
                ip_address,
                device_info,
                created_at
            ) VALUES (
                :ticket_id,
                :user_id,
                :station_id,
                NOW(),
                :ip_address,
                :device_info,
                NOW()
            )
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':ticket_id', $ticketId);
        $stmt->bindParam(':user_id', $this->userId);
        $stmt->bindParam(':station_id', $stationId);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR'] ?? '');
        $stmt->bindParam(':device_info', $_SERVER['HTTP_USER_AGENT'] ?? '');

        $recorded = $stmt->execute();
        if ($recorded) {
            try {
                $actorStatement = $this->db->prepare(
                    'SELECT s.company_id, s.name AS station_name, u.id, u.first_name, u.last_name, u.role
                     FROM stations s INNER JOIN users u ON u.id = :user_id
                     WHERE s.id = :station_id LIMIT 1'
                );
                $actorStatement->execute([':user_id' => $this->userId, ':station_id' => $stationId]);
                $actor = $actorStatement->fetch(PDO::FETCH_ASSOC);
                if ($actor) {
                    (new CompanyActivityLog())->record(
                        (int) $actor['company_id'],
                        $actor,
                        'ticket.validated',
                        "Un billet a été validé à {$actor['station_name']}.",
                        'ticket',
                        (string) $ticketId,
                        ['station_id' => (int) $stationId]
                    );
                }
            } catch (Throwable $exception) {
                error_log('Company activity log failed: ' . $exception->getMessage());
            }
        }

        return $recorded;
    }

    /**
     * Récupère l'ID de la station du guichetier connecté
     */
    private function getUserStationId()
    {
        $query = "SELECT id_gare FROM users WHERE id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $this->userId);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['id_gare'] ?? null;
    }
}
