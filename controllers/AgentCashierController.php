<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';

class AgentCashierController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getPendingBookings(array $user): void
    {
        $stationId = $this->getStationId($user);
        $statement = $this->pdo->prepare(
            "SELECT b.id AS booking_id, b.reservation_code, b.passenger_name,
                    b.passenger_phone, b.seat_number, b.total_price,
                    t.id AS trip_id, t.departure_date, t.departure_time,
                    ds.city AS departure_city, da.city AS arrival_city,
                    c.name AS company_name, p.amount
             FROM bookings b
             INNER JOIN trips t ON t.id = b.trip_id
             INNER JOIN stations ds ON ds.id = t.departure_station_id
             INNER JOIN stations da ON da.id = t.arrival_station_id
             INNER JOIN companies c ON c.id = t.company_id
             INNER JOIN payments p ON p.booking_id = b.id
             WHERE t.departure_station_id = :station_id
               AND t.status = 'publie'
               AND t.departure_date >= CURRENT_DATE
               AND b.status = 'pending'
               AND p.payment_method = 'cash' AND p.status = 'pending'
             ORDER BY t.departure_date, t.departure_time, b.created_at
             LIMIT 100"
        );
        $statement->execute([':station_id' => $stationId]);

        $bookings = array_map(static function (array $booking): array {
            return [
                'booking_id' => (int) $booking['booking_id'],
                'reservation_code' => $booking['reservation_code'],
                'passenger_name' => $booking['passenger_name'],
                'passenger_phone' => $booking['passenger_phone'],
                'seat_number' => $booking['seat_number'],
                'amount' => (float) $booking['amount'],
                'trip_id' => (int) $booking['trip_id'],
                'departure_date' => $booking['departure_date'],
                'departure_time' => substr((string) $booking['departure_time'], 0, 5),
                'departure_city' => $booking['departure_city'],
                'arrival_city' => $booking['arrival_city'],
                'company_name' => $booking['company_name'],
            ];
        }, $statement->fetchAll(PDO::FETCH_ASSOC));

        $this->respond(200, ['success' => true, 'data' => $bookings]);
    }

    public function collectCashPayment(array $user, int $bookingId): void
    {
        $stationId = $this->getStationId($user);
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                "SELECT b.id, b.status AS booking_status, b.reservation_code,
                        b.passenger_name, b.seat_number, b.total_price,
                        t.id AS trip_id, t.company_id, t.status AS trip_status,
                        p.id AS payment_id, p.status AS payment_status,
                        p.payment_method, p.amount
                 FROM bookings b
                 INNER JOIN trips t ON t.id = b.trip_id
                 INNER JOIN payments p ON p.booking_id = b.id
                 WHERE b.id = :booking_id AND t.departure_station_id = :station_id
                 LIMIT 1 FOR UPDATE"
            );
            $statement->execute([
                ':booking_id' => $bookingId,
                ':station_id' => $stationId,
            ]);
            $booking = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                $this->rollbackAndRespond(404, 'Réservation introuvable pour votre gare.');
            }
            if (
                $booking['booking_status'] !== 'pending'
                || $booking['payment_status'] !== 'pending'
                || $booking['payment_method'] !== 'cash'
            ) {
                $this->rollbackAndRespond(409, 'Cette réservation n’est plus en attente de paiement comptant.');
            }
            if ($booking['trip_status'] !== 'publie') {
                $this->rollbackAndRespond(409, 'Le trajet n’est plus ouvert aux paiements.');
            }

            $ticketCheck = $this->pdo->prepare(
                'SELECT id FROM tickets WHERE booking_id = :booking_id LIMIT 1 FOR UPDATE'
            );
            $ticketCheck->execute([':booking_id' => $bookingId]);
            if ($ticketCheck->fetchColumn()) {
                $this->rollbackAndRespond(409, 'Un billet existe déjà pour cette réservation.');
            }

            $paymentUpdate = $this->pdo->prepare(
                "UPDATE payments
                 SET status = 'success', paid_at = NOW()
                 WHERE id = :payment_id AND status = 'pending' AND payment_method = 'cash'"
            );
            $paymentUpdate->execute([':payment_id' => (int) $booking['payment_id']]);
            if ($paymentUpdate->rowCount() !== 1) {
                $this->rollbackAndRespond(409, 'Le paiement a déjà été traité.');
            }

            $bookingUpdate = $this->pdo->prepare(
                "UPDATE bookings SET status = 'paid', updated_at = NOW()
                 WHERE id = :booking_id AND status = 'pending'"
            );
            $bookingUpdate->execute([':booking_id' => $bookingId]);
            if ($bookingUpdate->rowCount() !== 1) {
                $this->rollbackAndRespond(409, 'La réservation a déjà été modifiée.');
            }

            $qrPayload = 'TCI-' . strtoupper(bin2hex(random_bytes(16)));
            $ticketInsert = $this->pdo->prepare(
                "INSERT INTO tickets
                    (booking_id, qr_payload, passenger_name, seat_number, trip_id, status, price)
                 VALUES
                    (:booking_id, :qr_payload, :passenger_name, :seat_number, :trip_id, 'valide', :price)"
            );
            $ticketInsert->execute([
                ':booking_id' => $bookingId,
                ':qr_payload' => $qrPayload,
                ':passenger_name' => $booking['passenger_name'],
                ':seat_number' => $booking['seat_number'],
                ':trip_id' => (int) $booking['trip_id'],
                ':price' => (int) round((float) $booking['amount']),
            ]);
            $ticketId = (int) $this->pdo->lastInsertId();

            $notification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                 SELECT client_id, 'Paiement reçu', :message, 'info', 0, NOW()
                 FROM bookings WHERE id = :booking_id AND client_id IS NOT NULL"
            );
            $notification->execute([
                ':message' => 'Le paiement de votre réservation ' . $booking['reservation_code']
                    . ' a été enregistré. Votre billet est disponible dans vos voyages.',
                ':booking_id' => $bookingId,
            ]);

            $this->pdo->commit();

            try {
                (new CompanyActivityLog())->record(
                    (int) $booking['company_id'],
                    $user,
                    'booking.cash_payment_received',
                    "Paiement comptant reçu pour la réservation {$booking['reservation_code']}.",
                    'booking',
                    (string) $bookingId,
                    ['amount' => (float) $booking['amount'], 'station_id' => $stationId]
                );
            } catch (Throwable $exception) {
                error_log('Enregistrement du paiement dans le journal impossible : ' . $exception->getMessage());
            }

            $this->respond(200, [
                'success' => true,
                'message' => 'Paiement encaissé et billet émis.',
                'data' => [
                    'booking_id' => $bookingId,
                    'reservation_code' => $booking['reservation_code'],
                    'ticket_id' => $ticketId,
                    'qr_payload' => $qrPayload,
                ],
            ]);
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erreur encaissement guichet : ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'L’encaissement a échoué. Réessayez.']);
        }
    }

    private function getStationId(array $user): int
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        if ($stationId <= 0) {
            $this->respond(403, ['success' => false, 'message' => 'Aucune gare n’est associée à ce compte.']);
        }

        return $stationId;
    }

    private function rollbackAndRespond(int $status, string $message): never
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        $this->respond($status, ['success' => false, 'message' => $message]);
    }

    private function respond(int $status, array $payload): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
