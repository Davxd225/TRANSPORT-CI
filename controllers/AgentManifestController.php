<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Ticket.php';

class AgentManifestController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function get(array $user): void
    {
        $tripId = isset($_GET['trip_id']) ? filter_var($_GET['trip_id'], FILTER_VALIDATE_INT) : null;
        if ($tripId === false || ($tripId !== null && $tripId <= 0)) {
            $this->respond(400, ['success' => false, 'message' => 'Identifiant de trajet invalide.']);
        }

        $authorizationSql = 'EXISTS (
            SELECT 1 FROM company_users cu
            WHERE cu.company_id = t.company_id AND cu.user_id = :user_id
        )';
        $authorizationParameters = [':user_id' => (int) $user['id']];
        $stationId = isset($user['id_gare']) && (int) $user['id_gare'] > 0
            ? (int) $user['id_gare']
            : null;
        if ($stationId !== null) {
            $authorizationSql = '(' . $authorizationSql . ' OR EXISTS (
                SELECT 1 FROM stations assigned_station
                WHERE assigned_station.id = :station_id
                  AND assigned_station.company_id = t.company_id
                  AND assigned_station.id = t.departure_station_id
                  AND assigned_station.is_active = 1
            ))';
            $authorizationParameters[':station_id'] = $stationId;
        }

        $tripQuery = "SELECT t.id, t.departure_date, t.departure_time, t.status,
                             ds.city AS departure_city, ds.name AS departure_station,
                             da.city AS arrival_city, da.name AS arrival_station,
                             c.name AS company_name, b.registration_number AS bus_number,
                             COALESCE(b.total_seats, 0) AS total_seats,
                             (
                               SELECT COUNT(*)
                               FROM bookings bk
                               INNER JOIN tickets tk ON tk.booking_id = bk.id
                               WHERE bk.trip_id = t.id AND bk.status IN ('paid', 'used')
                                 AND tk.status IN ('valide', 'utilise')
                             ) + (
                               SELECT COUNT(*)
                               FROM booking_return_legs br
                               INNER JOIN bookings rb ON rb.id = br.booking_id
                               WHERE br.trip_id = t.id AND rb.status IN ('paid', 'used')
                                 AND br.ticket_status IN ('valide', 'utilise')
                             ) AS passenger_count
                      FROM trips t
                      INNER JOIN stations ds ON ds.id = t.departure_station_id
                      INNER JOIN stations da ON da.id = t.arrival_station_id
                      INNER JOIN companies c ON c.id = t.company_id
                      LEFT JOIN buses b ON b.id = t.bus_id
                      WHERE {$authorizationSql}
                        AND t.departure_date >= CURRENT_DATE
                        AND t.status IN ('publie', 'termine')";
        $tripParameters = $authorizationParameters;
        if ($tripId !== null) {
            $tripQuery .= ' AND t.id = :trip_id';
            $tripParameters[':trip_id'] = $tripId;
        }
        $tripQuery .= ' ORDER BY t.departure_date ASC, t.departure_time ASC, t.id ASC
                        LIMIT 50';

        $tripStatement = $this->pdo->prepare($tripQuery);
        $tripStatement->execute($tripParameters);
        $trips = array_map(static function (array $trip): array {
            return [
                'id' => (int) $trip['id'],
                'departure_date' => $trip['departure_date'],
                'departure_time' => substr((string) $trip['departure_time'], 0, 5),
                'status' => $trip['status'],
                'departure_city' => $trip['departure_city'],
                'departure_station' => $trip['departure_station'],
                'arrival_city' => $trip['arrival_city'],
                'arrival_station' => $trip['arrival_station'],
                'company_name' => $trip['company_name'],
                'bus_number' => $trip['bus_number'],
                'total_seats' => (int) $trip['total_seats'],
                'passenger_count' => (int) $trip['passenger_count'],
            ];
        }, $tripStatement->fetchAll(PDO::FETCH_ASSOC));

        if ($tripId !== null && !$trips) {
            $this->respond(404, ['success' => false, 'message' => 'Trajet introuvable ou non autorisé.']);
        }

        $passengers = [];
        if ($tripId !== null) {
            $passengerQuery = $this->pdo->prepare(
                "SELECT CONVERT(CONCAT('out-', b.id) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS id,
                        CONVERT(b.seat_number USING utf8mb4) COLLATE utf8mb4_unicode_ci AS seat_number,
                        CONVERT(b.passenger_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS passenger_name,
                        CONVERT(b.passenger_phone USING utf8mb4) COLLATE utf8mb4_unicode_ci AS passenger_phone,
                        CONVERT(b.reservation_code USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reservation_code,
                        CONVERT(tk.qr_payload USING utf8mb4) COLLATE utf8mb4_unicode_ci AS qr_payload,
                        CONVERT(tk.status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ticket_status,
                        CONVERT('aller' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS leg
                 FROM bookings b
                 INNER JOIN tickets tk ON tk.booking_id = b.id
                 WHERE b.trip_id = :outbound_trip_id
                   AND b.status IN ('paid', 'used')
                   AND tk.status IN ('valide', 'utilise')
                 UNION ALL
                 SELECT CONVERT(CONCAT('return-', b.id) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS id,
                        CONVERT(r.seat_number USING utf8mb4) COLLATE utf8mb4_unicode_ci AS seat_number,
                        CONVERT(b.passenger_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS passenger_name,
                        CONVERT(b.passenger_phone USING utf8mb4) COLLATE utf8mb4_unicode_ci AS passenger_phone,
                        CONVERT(b.reservation_code USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reservation_code,
                        CONVERT(r.qr_payload USING utf8mb4) COLLATE utf8mb4_unicode_ci AS qr_payload,
                        CONVERT(r.ticket_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ticket_status,
                        CONVERT('retour' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS leg
                 FROM booking_return_legs r
                 INNER JOIN bookings b ON b.id = r.booking_id
                 WHERE r.trip_id = :return_trip_id
                   AND b.status IN ('paid', 'used')
                   AND r.ticket_status IN ('valide', 'utilise')
                 ORDER BY seat_number"
            );
            $passengerQuery->execute([
                ':outbound_trip_id' => $tripId,
                ':return_trip_id' => $tripId,
            ]);
            $passengers = array_map(static function (array $passenger): array {
                return array_merge($passenger, [
                    'status' => in_array($passenger['ticket_status'], ['utilise', 'utilisé'], true) ? 'boarded' : 'waiting',
                ]);
            }, $passengerQuery->fetchAll(PDO::FETCH_ASSOC));
        }

        $this->respond(200, [
            'success' => true,
            'data' => [
                'trips' => $trips,
                'selected_trip' => $tripId !== null ? $trips[0] : null,
                'passengers' => $passengers,
            ],
        ]);
    }

    public function validate(array $user): void
    {
        $data = json_decode((string) file_get_contents('php://input'), true);
        $qrPayload = is_array($data) ? trim((string) ($data['qr_payload'] ?? '')) : '';
        if ($qrPayload === '') {
            $this->respond(400, ['success' => false, 'message' => 'Le code QR est obligatoire.']);
        }

        try {
            $stationId = isset($user['id_gare']) && (int) $user['id_gare'] > 0
                ? (int) $user['id_gare']
                : null;
            $result = (new Ticket($this->pdo))->validate($qrPayload, (int) $user['id'], $stationId);
            $this->respond(200, $result);
        } catch (Throwable $exception) {
            error_log('Erreur validation manifeste agent : ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'La validation du billet a échoué.']);
        }
    }

    public function closeTrip(array $user): void
    {
        $input = json_decode((string) file_get_contents('php://input'), true);
        $tripId = is_array($input) ? filter_var($input['trip_id'] ?? null, FILTER_VALIDATE_INT) : false;
        if ($tripId === false || $tripId <= 0) {
            $this->respond(400, ['success' => false, 'message' => 'Identifiant de trajet invalide.']);
        }

        $authorizationSql = 'EXISTS (
            SELECT 1 FROM company_users cu
            WHERE cu.company_id = t.company_id AND cu.user_id = :user_id
        )';
        $parameters = [
            ':user_id' => (int) $user['id'],
            ':trip_id' => $tripId,
        ];
        if (($user['role'] ?? '') === 'chef_gare' && (int) ($user['id_gare'] ?? 0) > 0) {
            $authorizationSql = '(' . $authorizationSql . ' OR t.departure_station_id = :station_id)';
            $parameters[':station_id'] = (int) $user['id_gare'];
        }

        $tripQuery = $this->pdo->prepare(
            'SELECT t.status
             FROM trips t
             WHERE t.id = :trip_id AND ' . $authorizationSql . '
             LIMIT 1'
        );
        $tripQuery->execute($parameters);
        $trip = $tripQuery->fetch(PDO::FETCH_ASSOC);
        if (!$trip) {
            $this->respond(404, ['success' => false, 'message' => 'Trajet introuvable ou non autorisé.']);
        }
        if ($trip['status'] !== 'publie') {
            $this->respond(409, ['success' => false, 'message' => 'Seul un trajet publié peut être clôturé.']);
        }

        $closeStatement = $this->pdo->prepare(
            "UPDATE trips t
             SET t.status = 'termine', t.updated_at = NOW()
             WHERE t.id = :trip_id AND t.status = 'publie'
               AND " . $authorizationSql
        );
        $closeStatement->execute($parameters);
        if ($closeStatement->rowCount() !== 1) {
            $this->respond(409, ['success' => false, 'message' => 'Le trajet a déjà été clôturé ou modifié.']);
        }

        $this->respond(200, [
            'success' => true,
            'message' => 'Le trajet a été clôturé.',
            'trip_id' => (int) $tripId,
            'status' => 'termine',
        ]);
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
