<?php
class Ticket {
    // La connexion à la base de données
    private $conn;
    
    // Le nom de ta table dans la base de données (modifie si besoin)
    private $table_name = "tickets";

    // Quand on appelle cette classe, on lui passe la connexion BD
    public function __construct($db) {
        $this->conn = $db;
    }

    public function validate(string $identifier, int $agentId): array
    {
        $query = "SELECT t.id, t.booking_id, t.qr_payload, t.status,
                         b.reservation_code, b.passenger_name, b.seat_number,
                         b.status AS booking_status, tr.company_id,
                         tr.departure_date, tr.departure_time,
                         c.name AS company_name
                  FROM {$this->table_name} t
                  INNER JOIN bookings b ON b.id = t.booking_id
                  INNER JOIN trips tr ON tr.id = b.trip_id
                  INNER JOIN companies c ON c.id = tr.company_id
                  INNER JOIN company_users cu ON cu.company_id = tr.company_id
                                             AND cu.user_id = :agent_id
                  WHERE (t.qr_payload = :identifier OR b.reservation_code = :identifier)
                  LIMIT 1";
        $statement = $this->conn->prepare($query);
        $statement->execute([
            ':agent_id' => $agentId,
            ':identifier' => $identifier,
        ]);
        $ticket = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            return ['success' => false, 'message' => 'Billet introuvable ou non autorisé.'];
        }

        if ($ticket['status'] === 'utilise') {
            return ['success' => false, 'message' => 'Ce billet a déjà été utilisé.'];
        }

        if ($ticket['status'] !== 'valide' || $ticket['booking_status'] !== 'paid') {
            return ['success' => false, 'message' => 'Ce billet n’est pas valide ou n’est pas payé.'];
        }

        $update = $this->conn->prepare(
            "UPDATE {$this->table_name}
             SET status = 'utilise', validated_at = NOW(), validated_by = :agent_id
             WHERE id = :ticket_id AND status = 'valide'"
        );
        $update->execute([
            ':agent_id' => $agentId,
            ':ticket_id' => $ticket['id'],
        ]);

        if ($update->rowCount() !== 1) {
            return ['success' => false, 'message' => 'Ce billet vient d’être validé par un autre agent.'];
        }

        return [
            'success' => true,
            'message' => 'Billet valide. Embarquement autorisé.',
            'ticket' => [
                'id' => (int) $ticket['id'],
                'booking_id' => (int) $ticket['booking_id'],
                'reservation_code' => $ticket['reservation_code'],
                'qr_payload' => $ticket['qr_payload'],
                'status' => 'utilise',
                'passenger_name' => $ticket['passenger_name'],
                'seat_number' => $ticket['seat_number'],
                'company_name' => $ticket['company_name'],
                'departure_date' => $ticket['departure_date'],
                'departure_time' => $ticket['departure_time'],
            ],
        ];
    }

    public function getForClient(int $ticketId, int $clientId): ?array
    {
        $query = "SELECT t.id, t.booking_id, t.qr_payload, t.status, t.created_at,
                         b.reservation_code, b.seat_number, b.passenger_name,
                         b.passenger_phone, b.total_price, b.status AS booking_status,
                         tr.departure_city, tr.arrival_city, tr.departure_date,
                         tr.departure_time, tr.arrival_time, c.name AS company_name
                  FROM {$this->table_name} t
                  INNER JOIN bookings b ON b.id = t.booking_id
                  INNER JOIN trips tr ON tr.id = b.trip_id
                  INNER JOIN companies c ON c.id = tr.company_id
                  WHERE t.id = :ticket_id AND b.client_id = :client_id
                  LIMIT 1";
        $statement = $this->conn->prepare($query);
        $statement->execute([
            ':ticket_id' => $ticketId,
            ':client_id' => $clientId,
        ]);

        $ticket = $statement->fetch(PDO::FETCH_ASSOC);
        return $ticket ?: null;
    }
}
?>