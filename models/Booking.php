<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Trip.php';

class Booking {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Vérifie si un siège est déjà réservé pour un trajet.
     */
    public function isSeatTaken($tripId, $seatNumber) {
        $sql = "SELECT 1
                FROM bookings b
                LEFT JOIN booking_return_legs r ON r.booking_id = b.id
                WHERE b.status IN ('pending', 'confirmed', 'paid')
                  AND (
                    (b.trip_id = :outbound_trip_id AND b.seat_number = :outbound_seat)
                    OR (r.trip_id = :return_trip_id AND r.seat_number = :return_seat)
                  )
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':outbound_trip_id' => $tripId,
            ':outbound_seat' => $seatNumber,
            ':return_trip_id' => $tripId,
            ':return_seat' => $seatNumber,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    private function isSeatAvailableOnTrip(Trip $tripModel, int $tripId, string $seatNumber): bool
    {
        foreach ($tripModel->getSeatMap($tripId) ?? [] as $seat) {
            if ($seat['seat_number'] === $seatNumber) {
                return !$seat['occupied'];
            }
        }

        return false;
    }

    private function hasDeparturePassed(array $trip): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT TIMESTAMP(:departure_date, :departure_time) <= NOW()'
        );
        $statement->execute([
            ':departure_date' => $trip['departure_date'],
            ':departure_time' => $trip['departure_time'],
        ]);

        return (bool) $statement->fetchColumn();
    }

    /**
     * Crée une réservation comptant qui reste en attente jusqu'au paiement au guichet.
     */
    public function createBooking(
        $tripId,
        $seatNumber,
        $passengerName,
        $passengerPhone,
        $clientId,
        $departureStationId = null,
        $arrivalStationId = null,
        $returnTripId = null,
        $returnSeatNumber = null,
        $returnDepartureStationId = null,
        $returnArrivalStationId = null,
        $extraLuggage = 0
    ) {
        $tripId = (int) $tripId;
        $returnTripId = $returnTripId !== null ? (int) $returnTripId : null;
        $seatNumber = trim((string) $seatNumber);
        $returnSeatNumber = $returnSeatNumber !== null ? trim((string) $returnSeatNumber) : null;
        $extraLuggage = filter_var($extraLuggage, FILTER_VALIDATE_INT);
        if ($extraLuggage === false || $extraLuggage < 0 || $extraLuggage > 5) {
            return ['error' => 'Le nombre de bagages supplémentaires est invalide.'];
        }
        $tripModel = new Trip();

        $this->pdo->beginTransaction();

        try {
            $tripIds = array_values(array_unique(array_filter([$tripId, $returnTripId])));
            sort($tripIds);
            $lockParameters = [];
            $placeholders = [];
            foreach ($tripIds as $index => $id) {
                $placeholder = ':trip_id_' . $index;
                $placeholders[] = $placeholder;
                $lockParameters[$placeholder] = $id;
            }
            $lockTrips = $this->pdo->prepare(
                'SELECT id FROM trips WHERE id IN (' . implode(', ', $placeholders) . ') ORDER BY id FOR UPDATE'
            );
            $lockTrips->execute($lockParameters);
            if (count($lockTrips->fetchAll(PDO::FETCH_COLUMN)) !== count($tripIds)) {
                return $this->bookingError('Trajet introuvable.');
            }

            $trip = $tripModel->getTripById($tripId);
            if (!$trip) {
                return $this->bookingError('Trajet introuvable.');
            }
            if (($trip['status'] ?? '') !== 'publie') {
                return $this->bookingError('Ce trajet n’accepte plus de réservations.');
            }
            if ($this->hasDeparturePassed($trip)) {
                return $this->bookingError('L’heure de départ de ce trajet est passée.');
            }
            $tripDepartureStationId = (int) ($trip['departure_station_id'] ?? 0);
            $tripArrivalStationId = (int) ($trip['arrival_station_id'] ?? 0);
            $departureStationId = $departureStationId === null
                ? $tripDepartureStationId
                : (int) $departureStationId;
            $arrivalStationId = $arrivalStationId === null
                ? $tripArrivalStationId
                : (int) $arrivalStationId;

            if ($departureStationId !== $tripDepartureStationId || $arrivalStationId !== $tripArrivalStationId) {
                return $this->bookingError('Les gares sélectionnées ne correspondent pas au trajet choisi.');
            }
            if ((int) $trip['available_seats'] <= 0) {
                return $this->bookingError('Plus de places disponibles pour le trajet aller.');
            }

            $returnTrip = null;
            $returnDepartureStationId = null;
            $returnArrivalStationId = null;
            if ($returnTripId !== null) {
                if ($returnTripId <= 0 || $returnTripId === $tripId || $returnSeatNumber === '') {
                    return $this->bookingError('Les informations du trajet retour sont invalides.');
                }

                $returnTrip = $tripModel->getTripById($returnTripId);
                if (!$returnTrip) {
                    return $this->bookingError('Trajet retour introuvable.');
                }
                if (($returnTrip['status'] ?? '') !== 'publie') {
                    return $this->bookingError('Le trajet retour n’accepte plus de réservations.');
                }
                if ($this->hasDeparturePassed($returnTrip)) {
                    return $this->bookingError('L’heure de départ du trajet retour est passée.');
                }

                $returnDepartureStationId = $returnDepartureStationId === null
                    ? (int) ($returnTrip['departure_station_id'] ?? 0)
                    : (int) $returnDepartureStationId;
                $returnArrivalStationId = $returnArrivalStationId === null
                    ? (int) ($returnTrip['arrival_station_id'] ?? 0)
                    : (int) $returnArrivalStationId;

                if (
                    (int) $returnTrip['company_id'] !== (int) $trip['company_id']
                    || $returnDepartureStationId !== $tripArrivalStationId
                    || $returnArrivalStationId !== $tripDepartureStationId
                ) {
                    return $this->bookingError('Le trajet retour doit être assuré par la même compagnie et relier les gares en sens inverse.');
                }
                if (strcmp((string) $returnTrip['departure_date'], (string) $trip['departure_date']) < 0) {
                    return $this->bookingError('La date du retour ne peut pas précéder celle de l’aller.');
                }
                if ((int) $returnTrip['available_seats'] <= 0) {
                    return $this->bookingError('Plus de places disponibles pour le trajet retour.');
                }
            } elseif ($returnSeatNumber !== null && $returnSeatNumber !== '') {
                return $this->bookingError('Un siège retour ne peut pas être fourni sans trajet retour.');
            }

            if (!$this->isSeatAvailableOnTrip($tripModel, $tripId, $seatNumber)) {
                return $this->bookingError('Ce siège est inexistant ou déjà réservé pour le trajet aller.');
            }
            if (
                $returnTripId !== null
                && !$this->isSeatAvailableOnTrip($tripModel, $returnTripId, (string) $returnSeatNumber)
            ) {
                return $this->bookingError('Ce siège est inexistant ou déjà réservé pour le trajet retour.');
            }

            $totalPrice = (float) $trip['price']
                + ($returnTrip ? (float) $returnTrip['price'] : 0)
                + ($extraLuggage * 1000 * ($returnTrip ? 2 : 1));
            $reservationCode = 'TR-' . strtoupper(bin2hex(random_bytes(5)));

            $sql = "INSERT INTO bookings (client_id, trip_id, departure_station_id, arrival_station_id, seat_number, passenger_name, passenger_phone, reservation_code, total_price, status)
                    VALUES (:client_id, :trip_id, :departure_station_id, :arrival_station_id, :seat_number, :passenger_name, :passenger_phone, :reservation_code, :total_price, 'pending')";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':client_id' => $clientId,
                ':trip_id' => $tripId,
                ':departure_station_id' => $departureStationId,
                ':arrival_station_id' => $arrivalStationId,
                ':seat_number' => $seatNumber,
                ':passenger_name' => $passengerName,
                ':passenger_phone' => $passengerPhone,
                ':reservation_code' => $reservationCode,
                ':total_price' => $totalPrice,
            ]);
            $bookingId = (int) $this->pdo->lastInsertId();

            $sqlPayment = "INSERT INTO payments (booking_id, amount, payment_method, status)
                           VALUES (:booking_id, :amount, 'cash', 'pending')";
            $stmtPayment = $this->pdo->prepare($sqlPayment);
            $stmtPayment->execute([
                ':booking_id' => $bookingId,
                ':amount' => $totalPrice,
            ]);

            $updateTrip = $this->pdo->prepare(
                'UPDATE trips SET available_seats = available_seats - 1 WHERE id = :trip_id AND available_seats > 0'
            );
            foreach ($tripIds as $lockedTripId) {
                $updateTrip->execute([':trip_id' => $lockedTripId]);
                if ($updateTrip->rowCount() !== 1) {
                    return $this->bookingError('Une place vient d’être prise. Veuillez sélectionner un autre trajet.');
                }
            }

            $returnLeg = null;
            if ($returnTrip) {
                $returnQrPayload = 'TCI-' . strtoupper(bin2hex(random_bytes(16)));
                $returnInsert = $this->pdo->prepare(
                    "INSERT INTO booking_return_legs
                     (booking_id, trip_id, departure_station_id, arrival_station_id, seat_number, qr_payload, ticket_status)
                     VALUES (:booking_id, :trip_id, :departure_station_id, :arrival_station_id, :seat_number, :qr_payload, 'valide')"
                );
                $returnInsert->execute([
                    ':booking_id' => $bookingId,
                    ':trip_id' => $returnTripId,
                    ':departure_station_id' => $returnDepartureStationId,
                    ':arrival_station_id' => $returnArrivalStationId,
                    ':seat_number' => $returnSeatNumber,
                    ':qr_payload' => $returnQrPayload,
                ]);
                $returnLeg = [
                    'trip' => $returnTrip,
                    'seat_number' => $returnSeatNumber,
                    'departure_station_id' => $returnDepartureStationId,
                    'arrival_station_id' => $returnArrivalStationId,
                ];
            }

            $routeLabel = $trip['departure_city'] . ' → ' . $trip['arrival_city'];
            if ($returnTrip) {
                $routeLabel .= ' · Retour : ' . $returnTrip['departure_city'] . ' → ' . $returnTrip['arrival_city'];
            }
            $notification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                VALUES (:user_id, :title, :message, 'info', 0, NOW())"
            );
            $notification->execute([
                ':user_id' => $clientId,
                ':title' => 'Réservation en attente de paiement',
                ':message' => 'Votre réservation ' . $reservationCode . ' pour ' . $routeLabel
                    . ' est en attente de paiement au guichet.',
            ]);

            $ownerNotification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                 SELECT user_id, :title, :message, 'info', 0, NOW()
                 FROM company_users
                 WHERE company_id = :company_id AND role = 'owner'"
            );
            $ownerNotification->execute([
                ':title' => 'Nouvelle réservation en attente',
                ':message' => 'Une réservation en attente de paiement a été enregistrée pour ' . $routeLabel . ', siège ' . $seatNumber
                    . ($returnLeg ? ' (retour : siège ' . $returnSeatNumber . ')' : '') . '.',
                ':company_id' => (int) $trip['company_id'],
            ]);

            $stationNotification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                 SELECT id, :title, :message, 'info', 0, NOW()
                 FROM users
                 WHERE id_gare = :station_id AND role IN ('chef_gare', 'guichetier') AND is_active = 1"
            );
            $stationNotification->execute([
                ':title' => 'Nouvelle réservation à votre gare',
                ':message' => 'Une réservation en attente de paiement a été enregistrée pour ' . $trip['departure_city'] . ' → ' . $trip['arrival_city'] . ', siège ' . $seatNumber . '.',
                ':station_id' => $departureStationId,
            ]);
            if ($returnLeg) {
                $stationNotification->execute([
                    ':title' => 'Nouvelle réservation à votre gare',
                    ':message' => 'Une réservation retour en attente de paiement a été enregistrée pour ' . $returnTrip['departure_city'] . ' → ' . $returnTrip['arrival_city'] . ', siège ' . $returnSeatNumber . '.',
                    ':station_id' => $returnDepartureStationId,
                ]);
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'booking_id' => $bookingId,
                'reservation_code' => $reservationCode,
                'seat_number' => $seatNumber,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => 'cash',
                'trip' => $trip,
                'return_leg' => $returnLeg,
                'departure_station_id' => $departureStationId,
                'arrival_station_id' => $arrivalStationId,
                'total_price' => $totalPrice,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Booking creation failed: ' . $exception->getMessage());
            return ['error' => 'Erreur lors de la création de la réservation. Veuillez réessayer.'];
        }
    }

    private function bookingError(string $message): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        return ['error' => $message];
    }

    public function cancelBooking(int $bookingId, int $clientId): array
    {
        $bookingStmt = $this->pdo->prepare(
            "SELECT b.id, b.status, t.id AS trip_id, t.company_id,
                    ds.city AS departure_city, da.city AS arrival_city,
                    r.trip_id AS return_trip_id, r.ticket_status AS return_ticket_status,
                    tk.status AS outbound_ticket_status
             FROM bookings b
             INNER JOIN trips t ON t.id = b.trip_id
             INNER JOIN stations ds ON ds.id = t.departure_station_id
             INNER JOIN stations da ON da.id = t.arrival_station_id
             LEFT JOIN booking_return_legs r ON r.booking_id = b.id
             LEFT JOIN tickets tk ON tk.booking_id = b.id
             WHERE b.id = :booking_id AND b.client_id = :client_id LIMIT 1"
        );
        $bookingStmt->execute([
            ':booking_id' => $bookingId,
            ':client_id' => $clientId,
        ]);
        $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            return ['success' => false, 'message' => 'Réservation introuvable.'];
        }

        if (in_array($booking['status'], ['cancelled', 'used'], true)) {
            return ['success' => false, 'message' => 'Cette réservation ne peut plus être annulée.'];
        }
        if (
            in_array($booking['outbound_ticket_status'], ['utilise', 'utilisé'], true)
            || in_array($booking['return_ticket_status'], ['utilise', 'utilisé'], true)
        ) {
            return ['success' => false, 'message' => 'Un trajet de cette réservation a déjà été effectué.'];
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE bookings SET status = 'cancelled', updated_at = NOW() WHERE id = :booking_id AND client_id = :client_id"
            );
            $stmt->execute([
                ':booking_id' => $bookingId,
                ':client_id' => $clientId,
            ]);

            $ticketStmt = $this->pdo->prepare(
                "UPDATE tickets SET status = 'annule', validated_at = NOW() WHERE booking_id = :booking_id AND status = 'valide'"
            );
            $ticketStmt->execute([':booking_id' => $bookingId]);

            $returnTicketStmt = $this->pdo->prepare(
                "UPDATE booking_return_legs
                 SET ticket_status = 'annule', validated_at = NOW()
                 WHERE booking_id = :booking_id AND ticket_status = 'valide'"
            );
            $returnTicketStmt->execute([':booking_id' => $bookingId]);

            $restoreSeats = $this->pdo->prepare(
                'UPDATE trips SET available_seats = available_seats + 1 WHERE id = :trip_id'
            );
            $restoreSeats->execute([':trip_id' => (int) $booking['trip_id']]);
            if ($booking['return_trip_id'] !== null) {
                $restoreSeats->execute([':trip_id' => (int) $booking['return_trip_id']]);
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Réservation annulée avec succès.',
                'activity' => [
                    'company_id' => (int) $booking['company_id'],
                    'trip_id' => (int) $booking['trip_id'],
                    'departure_city' => $booking['departure_city'],
                    'arrival_city' => $booking['arrival_city'],
                    'return_trip_id' => $booking['return_trip_id'] !== null ? (int) $booking['return_trip_id'] : null,
                ],
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Erreur lors de l’annulation : ' . $e->getMessage()];
        }
    }

    public function getByClient(int $clientId): array
    {
        $sql = "SELECT b.id, b.reservation_code, b.seat_number, b.passenger_name,
                       b.passenger_phone, b.total_price, b.status, b.created_at,
                       t.id AS trip_id,
                       ds.city AS departure_city, da.city AS arrival_city,
                       ds.name AS departure_station, da.name AS arrival_station,
                       t.departure_time, t.arrival_time, t.departure_date,
                       c.name AS company_name,
                       CASE WHEN b.status IN ('paid', 'confirmed', 'used') THEN tk.id ELSE NULL END AS ticket_id,
                       CASE WHEN b.status IN ('paid', 'confirmed', 'used') THEN tk.qr_payload ELSE NULL END AS qr_payload,
                       CASE WHEN b.status IN ('paid', 'confirmed', 'used') THEN tk.status ELSE NULL END AS ticket_status,
                       r.trip_id AS return_trip_id, r.seat_number AS return_seat_number,
                       CASE WHEN b.status IN ('paid', 'confirmed', 'used') THEN r.qr_payload ELSE NULL END AS return_qr_payload,
                       CASE WHEN b.status IN ('paid', 'confirmed', 'used') THEN r.ticket_status ELSE NULL END AS return_ticket_status,
                       rds.city AS return_departure_city, rda.city AS return_arrival_city,
                       rds.name AS return_departure_station, rda.name AS return_arrival_station,
                       rt.departure_date AS return_departure_date,
                       rt.departure_time AS return_departure_time, rt.arrival_time AS return_arrival_time,
                       rc.name AS return_company_name
                FROM bookings b
                INNER JOIN trips t ON t.id = b.trip_id
                INNER JOIN companies c ON c.id = t.company_id
                INNER JOIN stations ds ON ds.id = t.departure_station_id
                INNER JOIN stations da ON da.id = t.arrival_station_id
                LEFT JOIN tickets tk ON tk.booking_id = b.id
                LEFT JOIN booking_return_legs r ON r.booking_id = b.id
                LEFT JOIN trips rt ON rt.id = r.trip_id
                LEFT JOIN companies rc ON rc.id = rt.company_id
                LEFT JOIN stations rds ON rds.id = rt.departure_station_id
                LEFT JOIN stations rda ON rda.id = rt.arrival_station_id
                WHERE b.client_id = :client_id
                ORDER BY b.created_at DESC";
        $statement = $this->pdo->prepare($sql);
        $statement->execute([':client_id' => $clientId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}