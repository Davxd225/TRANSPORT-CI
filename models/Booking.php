<?php

require_once __DIR__ . '/../config/database.php';

class Booking {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Vérifie si un siège est déjà réservé pour un trajet.
     */
    public function isSeatTaken($tripId, $seatNumber) {
        $sql = "SELECT COUNT(*) FROM bookings 
                WHERE trip_id = :trip_id AND seat_number = :seat_number 
                AND status IN ('pending', 'confirmed')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':trip_id' => $tripId,
            ':seat_number' => $seatNumber,
        ]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Crée une réservation et simule un paiement réussi.
     */
    public function createBooking($tripId, $seatNumber, $passengerName, $passengerPhone, $clientId) {
        // 1. Vérifier que le siège est libre
        if ($this->isSeatTaken($tripId, $seatNumber)) {
            return ['error' => 'Ce siège est déjà réservé.'];
        }

        // 2. Récupérer les informations du trajet
        $tripModel = new Trip();
        $trip = $tripModel->getTripById($tripId);
        if (!$trip) {
            return ['error' => 'Trajet introuvable.'];
        }
        if ($trip['available_seats'] <= 0) {
            return ['error' => 'Plus de places disponibles.'];
        }

        // 3. Générer un code de réservation unique
        $reservationCode = 'TR-' . strtoupper(substr(uniqid(), -6));

        // 4. Démarrer une transaction pour assurer la cohérence
        $this->pdo->beginTransaction();

        try {
            // 5. Insérer la réservation
                $sql = "INSERT INTO bookings (client_id, trip_id, seat_number, passenger_name, passenger_phone, reservation_code, total_price, status)
                    VALUES (:client_id, :trip_id, :seat_number, :passenger_name, :passenger_phone, :reservation_code, :total_price, 'paid')";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':client_id' => $clientId,
                ':trip_id' => $tripId,
                ':seat_number' => $seatNumber,
                ':passenger_name' => $passengerName,
                ':passenger_phone' => $passengerPhone,
                ':reservation_code' => $reservationCode,
                ':total_price' => $trip['price'],
            ]);
            $bookingId = $this->pdo->lastInsertId();

            // 6. Enregistrer le paiement simulé
            $sqlPayment = "INSERT INTO payments (booking_id, amount, payment_method, status, transaction_id, paid_at)
                           VALUES (:booking_id, :amount, 'mobile_money', 'success', :transaction_id, NOW())";
            $stmtPayment = $this->pdo->prepare($sqlPayment);
            $transactionId = 'SIM-' . strtoupper(uniqid());
            $stmtPayment->execute([
                ':booking_id' => $bookingId,
                ':amount' => $trip['price'],
                ':transaction_id' => $transactionId,
            ]);

            // 7. Décrémenter le nombre de places disponibles
            $sqlUpdate = "UPDATE trips SET available_seats = available_seats - 1 WHERE id = :trip_id";
            $stmtUpdate = $this->pdo->prepare($sqlUpdate);
            $stmtUpdate->execute([':trip_id' => $tripId]);

            // Le billet est cree uniquement apres le paiement confirme.
            $ticketPayload = 'TCI-' . strtoupper(bin2hex(random_bytes(16)));
            $sqlTicket = "INSERT INTO tickets (booking_id, qr_payload, status)
                          VALUES (:booking_id, :qr_payload, 'valide')";
            $stmtTicket = $this->pdo->prepare($sqlTicket);
            $stmtTicket->execute([
                ':booking_id' => $bookingId,
                ':qr_payload' => $ticketPayload,
            ]);

            // 8. Valider la transaction
            $this->pdo->commit();

            return [
                'success' => true,
                'booking_id' => $bookingId,
                'reservation_code' => $reservationCode,
                'seat_number' => $seatNumber,
                'ticket_id' => (int) $this->pdo->lastInsertId(),
                'qr_payload' => $ticketPayload,
                'trip' => $trip,
            ];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['error' => 'Erreur lors de la création de la réservation : ' . $e->getMessage()];
        }
    }

    public function getByClient(int $clientId): array
    {
        $sql = "SELECT b.id, b.reservation_code, b.seat_number, b.passenger_name,
                       b.passenger_phone, b.total_price, b.status, b.created_at,
                       t.id AS trip_id, t.departure_city, t.arrival_city,
                       t.departure_time, t.arrival_time, t.departure_date,
                       c.name AS company_name, tk.id AS ticket_id,
                       tk.qr_payload, tk.status AS ticket_status
                FROM bookings b
                INNER JOIN trips t ON t.id = b.trip_id
                INNER JOIN companies c ON c.id = t.company_id
                LEFT JOIN tickets tk ON tk.booking_id = b.id
                WHERE b.client_id = :client_id
                ORDER BY b.created_at DESC";
        $statement = $this->pdo->prepare($sql);
        $statement->execute([':client_id' => $clientId]);

        return $statement->fetchAll();
    }
}