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

    public function validate(string $identifier, int $agentId, ?int $stationId = null): array
    {
        $returnAuthorizationSql = 'EXISTS (
            SELECT 1 FROM company_users cu
            WHERE cu.company_id = tr.company_id AND cu.user_id = :agent_id
        )';
        $returnParameters = [':agent_id' => $agentId, ':identifier' => $identifier];
        if ($stationId !== null) {
            $returnAuthorizationSql = '(' . $returnAuthorizationSql . ' OR EXISTS (
                SELECT 1 FROM stations assigned_station
                WHERE assigned_station.id = :station_id
                  AND assigned_station.company_id = tr.company_id
                  AND assigned_station.id = r.departure_station_id
                  AND assigned_station.is_active = 1
            ))';
            $returnParameters[':station_id'] = $stationId;
        }

        $returnQuery = "SELECT r.booking_id, r.trip_id, r.seat_number, r.qr_payload,
                               r.ticket_status, r.departure_station_id AS ticket_departure_station_id,
                               b.reservation_code, b.passenger_name, b.status AS booking_status,
                               tr.company_id, tr.departure_date, tr.departure_time, tr.status AS trip_status,
                               c.name AS company_name
                        FROM booking_return_legs r
                        INNER JOIN bookings b ON b.id = r.booking_id
                        INNER JOIN trips tr ON tr.id = r.trip_id
                        INNER JOIN companies c ON c.id = tr.company_id
                        WHERE r.qr_payload = :identifier
                          AND {$returnAuthorizationSql}
                        LIMIT 1";
        $returnStatement = $this->conn->prepare($returnQuery);
        $returnStatement->execute($returnParameters);
        $returnTicket = $returnStatement->fetch(PDO::FETCH_ASSOC);

        if ($returnTicket) {
            if ($returnTicket['trip_status'] !== 'publie') {
                return ['success' => false, 'message' => 'Ce trajet n’accepte plus de validation de billet.'];
            }
            if (in_array($returnTicket['ticket_status'], ['utilise', 'utilisé'], true)) {
                return ['success' => false, 'message' => 'Ce billet retour a déjà été utilisé.'];
            }
            if (
                $returnTicket['ticket_status'] !== 'valide'
                || !in_array($returnTicket['booking_status'], ['paid', 'used'], true)
            ) {
                return ['success' => false, 'message' => 'Ce billet retour n’est pas valide ou n’est pas payé.'];
            }

            $returnStationToCheck = $stationId ?? (int) $returnTicket['ticket_departure_station_id'];
            if ((int) $returnStationToCheck !== (int) $returnTicket['ticket_departure_station_id']) {
                return ['success' => false, 'message' => 'Ce QR n’est pas valide pour cette gare de départ retour.'];
            }

            $updateReturnTicket = $this->conn->prepare(
                "UPDATE booking_return_legs
                 SET ticket_status = 'utilise', validated_at = NOW(), validated_by = :agent_id
                 WHERE booking_id = :booking_id AND ticket_status = 'valide'"
            );
            $updateReturnTicket->execute([
                ':agent_id' => $agentId,
                ':booking_id' => $returnTicket['booking_id'],
            ]);

            if ($updateReturnTicket->rowCount() !== 1) {
                return ['success' => false, 'message' => 'Ce billet retour vient d’être validé par un autre agent.'];
            }

            return [
                'success' => true,
                'message' => 'Billet retour valide. Embarquement autorisé.',
                'ticket' => [
                    'booking_id' => (int) $returnTicket['booking_id'],
                    'reservation_code' => $returnTicket['reservation_code'],
                    'qr_payload' => $returnTicket['qr_payload'],
                    'status' => 'utilise',
                    'passenger_name' => $returnTicket['passenger_name'],
                    'seat_number' => $returnTicket['seat_number'],
                    'company_name' => $returnTicket['company_name'],
                    'trip_id' => (int) $returnTicket['trip_id'],
                    'departure_date' => $returnTicket['departure_date'],
                    'departure_time' => $returnTicket['departure_time'],
                    'station_id' => (int) $returnStationToCheck,
                    'leg' => 'return',
                ],
            ];
        }

        $ticketAuthorizationSql = 'EXISTS (
            SELECT 1 FROM company_users cu
            WHERE cu.company_id = tr.company_id AND cu.user_id = :agent_id
        )';
        $ticketParameters = [
            ':agent_id' => $agentId,
            ':qr_payload' => $identifier,
            ':reservation_code' => $identifier,
        ];
        if ($stationId !== null) {
            $ticketAuthorizationSql = '(' . $ticketAuthorizationSql . ' OR EXISTS (
                SELECT 1 FROM stations assigned_station
                WHERE assigned_station.id = :station_id
                  AND assigned_station.company_id = tr.company_id
                  AND assigned_station.id = b.departure_station_id
                  AND assigned_station.is_active = 1
            ))';
            $ticketParameters[':station_id'] = $stationId;
        }

        $query = "SELECT t.id, t.booking_id, t.qr_payload, t.status,
                         b.reservation_code, b.passenger_name, b.seat_number,
                         b.status AS booking_status, b.departure_station_id AS ticket_departure_station_id,
                         tr.company_id, tr.departure_date, tr.departure_time, tr.status AS trip_status,
                         tr.departure_station_id AS trip_departure_station_id,
                         c.name AS company_name
                  FROM {$this->table_name} t
                  INNER JOIN bookings b ON b.id = t.booking_id
                  INNER JOIN trips tr ON tr.id = b.trip_id
                  INNER JOIN companies c ON c.id = tr.company_id
                  WHERE (t.qr_payload = :qr_payload OR b.reservation_code = :reservation_code)
                    AND {$ticketAuthorizationSql}
                  LIMIT 1";
        $statement = $this->conn->prepare($query);
        $statement->execute($ticketParameters);
        $ticket = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            return ['success' => false, 'message' => 'Billet introuvable ou non autorisé.'];
        }
        if ($ticket['trip_status'] !== 'publie') {
            return ['success' => false, 'message' => 'Ce trajet n’accepte plus de validation de billet.'];
        }

        if (in_array($ticket['status'], ['utilise', 'utilisé'], true)) {
            return ['success' => false, 'message' => 'Ce billet a déjà été utilisé.'];
        }

        if (
            $ticket['status'] !== 'valide'
            || !in_array($ticket['booking_status'], ['paid', 'used'], true)
        ) {
            return ['success' => false, 'message' => 'Ce billet n’est pas valide ou n’est pas payé.'];
        }

        $stationToCheck = $stationId ?? (int) $ticket['ticket_departure_station_id'];
        if ((int) $stationToCheck !== (int) $ticket['ticket_departure_station_id']) {
            return ['success' => false, 'message' => 'Ce QR n’est pas valide pour cette gare de départ.'];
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
                'station_id' => (int) $stationToCheck,
            ],
        ];
    }

    public function getForClient(int $ticketId, int $clientId): ?array
    {
        $query = "SELECT t.id, t.booking_id, t.qr_payload, t.status, t.created_at,
                         b.reservation_code, b.seat_number, b.passenger_name,
                         b.passenger_phone, b.total_price, b.status AS booking_status,
                         tr.id AS trip_id, ds.city AS departure_city, da.city AS arrival_city,
                         ds.name AS departure_station, da.name AS arrival_station,
                         tr.departure_date, tr.departure_time, tr.arrival_date, tr.arrival_time,
                         c.name AS company_name,
                         c.contact_phone AS company_contact_phone, bus.bus_type
                  FROM {$this->table_name} t
                  INNER JOIN bookings b ON b.id = t.booking_id
                  INNER JOIN trips tr ON tr.id = b.trip_id
                  INNER JOIN companies c ON c.id = tr.company_id
                  LEFT JOIN buses bus ON bus.id = tr.bus_id
                  INNER JOIN stations ds ON ds.id = tr.departure_station_id
                  INNER JOIN stations da ON da.id = tr.arrival_station_id
                  WHERE t.id = :ticket_id AND b.client_id = :client_id
                  LIMIT 1";
        $statement = $this->conn->prepare($query);
        $statement->execute([
            ':ticket_id' => $ticketId,
            ':client_id' => $clientId,
        ]);

        $ticket = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$ticket) {
            return null;
        }
        if (!in_array($ticket['booking_status'], ['paid', 'confirmed', 'used'], true)) {
            return null;
        }

        $returnQuery = "SELECT r.qr_payload, r.ticket_status AS status, r.seat_number,
                               b.reservation_code,
                               r.trip_id, rt.departure_date, rt.departure_time, rt.arrival_date, rt.arrival_time,
                               rds.city AS departure_city, rda.city AS arrival_city,
                               rds.name AS departure_station, rda.name AS arrival_station,
                               rc.name AS company_name
                        FROM booking_return_legs r
                        INNER JOIN bookings b ON b.id = r.booking_id
                        INNER JOIN trips rt ON rt.id = r.trip_id
                        INNER JOIN companies rc ON rc.id = rt.company_id
                        INNER JOIN stations rds ON rds.id = rt.departure_station_id
                        INNER JOIN stations rda ON rda.id = rt.arrival_station_id
                        WHERE r.booking_id = :booking_id
                        LIMIT 1";
        $returnStatement = $this->conn->prepare($returnQuery);
        $returnStatement->execute([':booking_id' => $ticket['booking_id']]);
        $ticket['return_leg'] = $returnStatement->fetch(PDO::FETCH_ASSOC) ?: null;

        return $ticket;
    }
}
?>