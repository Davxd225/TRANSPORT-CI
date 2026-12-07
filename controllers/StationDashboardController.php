<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';
require_once __DIR__ . '/../services/EmailService.php';

class StationDashboardController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getDashboard(array $user): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        if ($stationId <= 0) {
            $this->respond(403, ['success' => false, 'message' => 'Aucune gare n’est associée à ce compte.']);
        }

        $stationStatement = $this->pdo->prepare(
            'SELECT s.id, s.company_id, s.name, s.city, c.name AS company_name, c.max_buses
             FROM stations s INNER JOIN companies c ON c.id = s.company_id
             WHERE s.id = :station_id AND s.is_active = 1 LIMIT 1'
        );
        $stationStatement->execute([':station_id' => $stationId]);
        $station = $stationStatement->fetch(PDO::FETCH_ASSOC);
        if (!$station) {
            $this->respond(404, ['success' => false, 'message' => 'La gare associée à ce compte est introuvable ou inactive.']);
        }

        $tripStatement = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(t.departure_date = CURRENT_DATE), 0) AS departures_today,
                COALESCE(SUM(t.departure_date >= DATE_SUB(CURRENT_DATE, INTERVAL WEEKDAY(CURRENT_DATE) DAY)
                    AND t.departure_date < DATE_ADD(CURRENT_DATE, INTERVAL (7 - WEEKDAY(CURRENT_DATE)) DAY)), 0) AS departures_this_week,
                COALESCE(SUM(t.departure_date >= DATE_SUB(CURRENT_DATE, INTERVAL (WEEKDAY(CURRENT_DATE) + 7) DAY)
                    AND t.departure_date < DATE_SUB(CURRENT_DATE, INTERVAL WEEKDAY(CURRENT_DATE) DAY)), 0) AS departures_previous_week,
                COALESCE(SUM(CASE WHEN t.departure_date = CURRENT_DATE THEN
                    COALESCE(b.total_seats, t.available_seats + (
                        SELECT COUNT(*) FROM bookings booked
                        WHERE booked.trip_id = t.id AND booked.status <> 'cancelled'
                    )) ELSE 0 END), 0) AS seat_capacity_today,
                COALESCE(SUM(CASE WHEN t.departure_date = CURRENT_DATE THEN (
                    SELECT COUNT(*) FROM bookings booked
                    WHERE booked.trip_id = t.id AND booked.status IN ('confirmed', 'paid', 'used')
                ) ELSE 0 END), 0) AS reserved_seats_today
             FROM trips t
             LEFT JOIN buses b ON b.id = t.bus_id
             WHERE t.departure_station_id = :station_id AND t.status IN ('publie', 'termine')"
        );
        $tripStatement->execute([':station_id' => $stationId]);
        $tripStats = $tripStatement->fetch(PDO::FETCH_ASSOC) ?: [];

        $departuresStatement = $this->pdo->prepare(
            "SELECT t.id, DATE_FORMAT(t.departure_time, '%H:%i') AS time,
                    CONCAT(ds.city, ' → ', da.city) AS route,
                    CONCAT(c.name, ' · ', COALESCE(b.registration_number, 'Véhicule à affecter')) AS vehicle,
                    CONCAT(COUNT(DISTINCT CASE WHEN bk.status IN ('confirmed', 'paid', 'used') THEN bk.id END),
                        ' / ', COALESCE(b.total_seats, t.available_seats + COUNT(DISTINCT CASE WHEN bk.status <> 'cancelled' THEN bk.id END))) AS seats,
                    CASE
                        WHEN t.status = 'termine' OR TIMESTAMP(t.departure_date, t.departure_time) < NOW() THEN 'Parti'
                        WHEN TIMESTAMP(t.departure_date, t.departure_time) <= DATE_ADD(NOW(), INTERVAL 60 MINUTE) THEN 'Embarquement'
                        ELSE 'À préparer'
                    END AS status
             FROM trips t
             INNER JOIN stations ds ON ds.id = t.departure_station_id
             INNER JOIN stations da ON da.id = t.arrival_station_id
             INNER JOIN companies c ON c.id = t.company_id
             LEFT JOIN buses b ON b.id = t.bus_id
             LEFT JOIN bookings bk ON bk.trip_id = t.id
             WHERE t.departure_station_id = :station_id
               AND t.departure_date = CURRENT_DATE AND t.status IN ('publie', 'termine')
             GROUP BY t.id, t.departure_time, ds.city, da.city, c.name, b.registration_number,
                      b.total_seats, t.available_seats, t.status, t.departure_date
             ORDER BY t.departure_time ASC LIMIT 50"
        );
        $departuresStatement->execute([':station_id' => $stationId]);
        $departures = array_map(static function (array $trip): array {
            return [
                'id' => 'DEP-' . str_pad((string) $trip['id'], 4, '0', STR_PAD_LEFT),
                'time' => $trip['time'],
                'route' => $trip['route'],
                'vehicle' => $trip['vehicle'],
                'seats' => $trip['seats'],
                'status' => $trip['status'],
            ];
        }, $departuresStatement->fetchAll(PDO::FETCH_ASSOC));

        $operationalTripsStatement = $this->pdo->prepare(
            "SELECT t.id, DATE_FORMAT(t.departure_date, '%d/%m/%Y') AS date,
                    DATE_FORMAT(t.departure_time, '%H:%i') AS time,
                    CONCAT(ds.city, ' → ', da.city) AS route,
                    CONCAT(c.name, ' · ', COALESCE(b.registration_number, 'Véhicule à affecter')) AS vehicle,
                    CONCAT(COUNT(DISTINCT CASE WHEN bk.status IN ('confirmed', 'paid', 'used') THEN bk.id END),
                        ' / ', COALESCE(b.total_seats, t.available_seats + COUNT(DISTINCT CASE WHEN bk.status <> 'cancelled' THEN bk.id END))) AS seats,
                    CASE
                        WHEN t.status = 'brouillon' THEN 'Brouillon'
                        WHEN t.status = 'termine' OR TIMESTAMP(t.departure_date, t.departure_time) < NOW() THEN 'Parti'
                        WHEN TIMESTAMP(t.departure_date, t.departure_time) <= DATE_ADD(NOW(), INTERVAL 60 MINUTE) THEN 'Embarquement'
                        ELSE 'À préparer'
                    END AS status
             FROM trips t
             INNER JOIN stations ds ON ds.id = t.departure_station_id
             INNER JOIN stations da ON da.id = t.arrival_station_id
             INNER JOIN companies c ON c.id = t.company_id
             LEFT JOIN buses b ON b.id = t.bus_id
             LEFT JOIN bookings bk ON bk.trip_id = t.id
             WHERE t.departure_station_id = :station_id
               AND t.departure_date >= CURRENT_DATE AND t.status IN ('brouillon', 'publie', 'termine')
             GROUP BY t.id, t.departure_date, t.departure_time, ds.city, da.city, c.name,
                      b.registration_number, b.total_seats, t.available_seats, t.status
             ORDER BY t.departure_date ASC, t.departure_time ASC LIMIT 100"
        );
        $operationalTripsStatement->execute([':station_id' => $stationId]);
        $operationalTrips = array_map(static function (array $trip): array {
            $trip['id'] = 'TRJ-' . str_pad((string) $trip['id'], 4, '0', STR_PAD_LEFT);
            return $trip;
        }, $operationalTripsStatement->fetchAll(PDO::FETCH_ASSOC));

        $schedulesStatement = $this->pdo->prepare(
            "SELECT s.id, s.arrival_station_id, s.bus_id, s.departure_time, s.arrival_time,
                    s.arrival_day_offset, s.price, s.available_seats,
                    CONCAT(ds.city, ' → ', da.city) AS route,
                    CONCAT(c.name, ' · ', COALESCE(b.registration_number, 'Véhicule à affecter')) AS vehicle,
                    GROUP_CONCAT(DISTINCT DATE_FORMAT(activated_trip.departure_date, '%Y-%m-%d')
                        ORDER BY activated_trip.departure_date SEPARATOR ',') AS activated_dates
             FROM station_trip_schedules s
             INNER JOIN stations ds ON ds.id = s.departure_station_id
             INNER JOIN stations da ON da.id = s.arrival_station_id
             INNER JOIN companies c ON c.id = s.company_id
             LEFT JOIN buses b ON b.id = s.bus_id
             LEFT JOIN station_trip_schedule_departures sd ON sd.schedule_id = s.id
                AND sd.departure_date >= CURRENT_DATE
             LEFT JOIN trips activated_trip ON activated_trip.id = sd.trip_id
                AND activated_trip.status IN ('publie', 'termine')
             WHERE s.departure_station_id = :station_id AND s.is_active = 1
             GROUP BY s.id, s.arrival_station_id, s.bus_id, s.departure_time, s.arrival_time,
                      s.arrival_day_offset, s.price, s.available_seats, ds.city, da.city,
                      c.name, b.registration_number
             ORDER BY s.departure_time ASC"
        );
        $schedulesStatement->execute([':station_id' => $stationId]);
        $schedules = array_map(static function (array $schedule): array {
            $schedule['id'] = (int) $schedule['id'];
            $schedule['arrival_station_id'] = (int) $schedule['arrival_station_id'];
            $schedule['arrival_day_offset'] = (int) $schedule['arrival_day_offset'];
            $schedule['price'] = (float) $schedule['price'];
            $schedule['available_seats'] = (int) $schedule['available_seats'];
            $schedule['activated_dates'] = $schedule['activated_dates'] === null
                ? []
                : explode(',', (string) $schedule['activated_dates']);
            return $schedule;
        }, $schedulesStatement->fetchAll(PDO::FETCH_ASSOC));

        $vehiclesStatement = $this->pdo->prepare(
                "SELECT DISTINCT b.id, CONCAT(c.name, ' · ', b.registration_number) AS label,
                    CASE b.bus_type WHEN 'Climatisé' THEN 'Autocar climatisé'
                        WHEN 'VIP' THEN 'Autocar VIP' ELSE 'Autocar standard' END AS type,
                    b.bus_type,
                    b.bus_features,
                    b.total_seats AS seats,
                    CASE WHEN next_trip.id IS NULL THEN 'À affecter' ELSE 'Affecté à un trajet' END AS state,
                    COALESCE(CONCAT(DATE_FORMAT(next_trip.departure_time, '%H:%i'), ' · ', next_arrival.city), 'À planifier') AS nextTrip
             FROM buses b
             INNER JOIN companies c ON c.id = b.company_id
             LEFT JOIN trips next_trip ON next_trip.id = (
                 SELECT t2.id FROM trips t2
                 WHERE t2.bus_id = b.id AND t2.departure_station_id = :station_id_2
                   AND t2.departure_date >= CURRENT_DATE AND t2.status IN ('publie', 'termine')
                 ORDER BY t2.departure_date, t2.departure_time LIMIT 1
             )
             LEFT JOIN stations next_arrival ON next_arrival.id = next_trip.arrival_station_id
             WHERE b.company_id = :company_id AND b.is_active = 1
             ORDER BY b.id DESC LIMIT 30"
        );
        $vehiclesStatement->execute([':company_id' => (int) $station['company_id'], ':station_id_2' => $stationId]);
        $vehicles = $vehiclesStatement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($vehicles as &$vehicle) {
            $vehicle['bus_features'] = json_decode((string) ($vehicle['bus_features'] ?? '[]'), true) ?: [];
        }
        unset($vehicle);

        $fleetUsageStatement = $this->pdo->prepare('SELECT COUNT(*) FROM buses WHERE company_id = :company_id AND is_active = 1');
        $fleetUsageStatement->execute([':company_id' => (int) $station['company_id']]);
        $fleetLimit = (int) $station['max_buses'];
        $activeBuses = (int) $fleetUsageStatement->fetchColumn();

        $destinationsStatement = $this->pdo->prepare(
            'SELECT id, name, city FROM stations
             WHERE company_id = :company_id AND id <> :station_id AND is_active = 1
             ORDER BY city, name'
        );
        $destinationsStatement->execute([
            ':company_id' => (int) $station['company_id'],
            ':station_id' => $stationId,
        ]);
        $destinationStations = $destinationsStatement->fetchAll(PDO::FETCH_ASSOC);

        $ticketsStatement = $this->pdo->prepare(
            "SELECT b.reservation_code AS id, DATE_FORMAT(COALESCE(p.paid_at, p.created_at), '%H:%i') AS time,
                    CONCAT(ds.city, ' → ', da.city) AS trip, b.passenger_name AS passenger,
                    b.seat_number AS seat, b.total_price AS amount,
                    CASE WHEN p.status = 'success' THEN 'Payé' ELSE 'À vérifier' END AS state
             FROM bookings b
             INNER JOIN trips t ON t.id = b.trip_id
             INNER JOIN stations ds ON ds.id = t.departure_station_id
             INNER JOIN stations da ON da.id = t.arrival_station_id
             LEFT JOIN payments p ON p.booking_id = b.id
             WHERE t.departure_station_id = :station_id
            AND ((p.id IS NULL AND DATE(b.created_at) = CURRENT_DATE)
                OR DATE(COALESCE(p.paid_at, p.created_at)) = CURRENT_DATE)
             ORDER BY COALESCE(p.paid_at, p.created_at, b.created_at) DESC LIMIT 30"
        );
        $ticketsStatement->execute([':station_id' => $stationId]);
        $tickets = array_map(static function (array $ticket): array {
            return [
                ...$ticket,
                'amount' => (float) $ticket['amount'],
            ];
        }, $ticketsStatement->fetchAll(PDO::FETCH_ASSOC));

        $cashiersStatement = $this->pdo->prepare(
                "SELECT id, first_name AS firstName, last_name AS lastName, email, is_active,
                    password_hash, reset_token, reset_token_expires_at,
                    'Guichet' AS desk,
                    CASE WHEN is_active = 1 THEN 'En service' ELSE 'Invitation en attente' END AS state
             FROM users WHERE id_gare = :station_id AND role = 'guichetier'
             ORDER BY first_name, last_name LIMIT 50"
        );
        $cashiersStatement->execute([':station_id' => $stationId]);
        $cashiers = array_map(static function (array $cashier): array {
            $cashier['id'] = (int) $cashier['id'];
            $cashier['initials'] = strtoupper(substr($cashier['firstName'], 0, 1) . substr($cashier['lastName'], 0, 1));
            return $cashier;
        }, $cashiersStatement->fetchAll(PDO::FETCH_ASSOC));
        $canExposeActivationUrls = $this->canExposeTestActivationUrls();
        $emailService = new EmailService();
        foreach ($cashiers as &$cashier) {
            $passwordUnset = trim((string) ($cashier['password_hash'] ?? '')) === '';
            $resetToken = (string) ($cashier['reset_token'] ?? '');
            $expiresAt = (string) ($cashier['reset_token_expires_at'] ?? '');
            $invitationValid = $passwordUnset && $resetToken !== ''
                && $expiresAt !== '' && strtotime($expiresAt) > time();
            $cashier['invitation_status'] = $passwordUnset
                ? ($invitationValid ? 'pending' : 'expired')
                : ((int) $cashier['is_active'] === 1 ? 'active' : 'disabled');
            $cashier['state'] = match ($cashier['invitation_status']) {
                'pending' => 'Invitation en attente',
                'expired' => 'Lien expiré',
                'active' => 'En service',
                default => 'Désactivé',
            };
            unset($cashier['password_hash'], $cashier['reset_token'], $cashier['reset_token_expires_at']);
            if ($canExposeActivationUrls && $invitationValid) {
                $cashier['activation_url'] = $emailService->buildPasswordResetUrl($resetToken);
            }
        }
        unset($cashier);

        $ticketStatement = $this->pdo->prepare(
                "SELECT COUNT(DISTINCT b.id) AS tickets_today,
                    COALESCE(SUM(p.amount), 0) AS revenue_today
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             INNER JOIN trips t ON t.id = b.trip_id
             WHERE t.departure_station_id = :station_id
               AND p.status = 'success'
               AND DATE(COALESCE(p.paid_at, p.created_at)) = CURRENT_DATE"
        );
        $ticketStatement->execute([':station_id' => $stationId]);
        $ticketStats = $ticketStatement->fetch(PDO::FETCH_ASSOC) ?: [];

            $cashMovements = array_merge(
                $this->cashPaymentMovements($stationId),
                $this->cashManualMovements($stationId)
            );
            usort($cashMovements, static fn (array $left, array $right): int => strcmp($right['time'], $left['time']));
                $cashBalance = array_sum(array_column($cashMovements, 'amount'));

        $this->respond(200, [
            'success' => true,
            'data' => [
                'station' => $station,
                'manager' => [
                    'name' => trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))),
                ],
                'destination_stations' => $destinationStations,
                'departures' => $departures,
                'operational_trips' => $operationalTrips,
                'trip_schedules' => $schedules,
                'vehicles' => $vehicles,
                'fleet_limit' => [
                    'max_buses' => $fleetLimit,
                    'active_buses' => $activeBuses,
                    'available_slots' => max(0, $fleetLimit - $activeBuses),
                ],
                'tickets' => $tickets,
                'cashiers' => $cashiers,
                'cash_movements' => $cashMovements,
                'cash_balance' => $cashBalance,
                'stats' => [
                    'departures_today' => (int) ($tripStats['departures_today'] ?? 0),
                    'departures_this_week' => (int) ($tripStats['departures_this_week'] ?? 0),
                    'departures_previous_week' => (int) ($tripStats['departures_previous_week'] ?? 0),
                    'tickets_today' => (int) ($ticketStats['tickets_today'] ?? 0),
                    'revenue_today' => (float) ($ticketStats['revenue_today'] ?? 0),
                    'reserved_seats_today' => (int) ($tripStats['reserved_seats_today'] ?? 0),
                    'seat_capacity_today' => (int) ($tripStats['seat_capacity_today'] ?? 0),
                ],
                'updated_at' => date(DATE_ATOM),
            ],
        ]);
    }

    public function getReport(array $user): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        if ($stationId <= 0) {
            $this->respond(403, ['success' => false, 'message' => 'Aucune gare n’est associée à ce compte.']);
        }

        $period = (string) ($_GET['period'] ?? 'week');
        if (!in_array($period, ['week', 'month', 'year'], true)) {
            $this->respond(422, ['success' => false, 'message' => 'Période de bilan invalide.']);
        }

        $today = new DateTimeImmutable('today');
        if ($period === 'week') {
            $start = $today->modify('monday this week');
            $end = $start->modify('+7 days');
        } elseif ($period === 'month') {
            $start = $today->modify('first day of this month');
            $end = $start->modify('+1 month');
        } else {
            $start = $today->setDate((int) $today->format('Y'), 1, 1);
            $end = $start->modify('+1 year');
        }

        $paymentStatement = $this->pdo->prepare(
            "SELECT DATE(COALESCE(p.paid_at, p.created_at)) AS activity_date,
                    COUNT(DISTINCT b.id) AS tickets_sold, SUM(p.amount) AS revenue
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             INNER JOIN trips t ON t.id = b.trip_id
             WHERE t.departure_station_id = :station_id AND p.status = 'success'
               AND COALESCE(p.paid_at, p.created_at) >= :start_at
               AND COALESCE(p.paid_at, p.created_at) < :end_at
             GROUP BY DATE(COALESCE(p.paid_at, p.created_at))"
        );
        $paymentStatement->execute([
            ':station_id' => $stationId,
            ':start_at' => $start->format('Y-m-d 00:00:00'),
            ':end_at' => $end->format('Y-m-d 00:00:00'),
        ]);

        $tripStatement = $this->pdo->prepare(
            "SELECT departure_date AS activity_date, COUNT(*) AS departures,
                    SUM(status = 'termine') AS completed_departures
             FROM trips
             WHERE departure_station_id = :station_id
               AND departure_date >= :start_date AND departure_date < :end_date
               AND status IN ('publie', 'termine')
             GROUP BY departure_date"
        );
        $tripStatement->execute([
            ':station_id' => $stationId,
            ':start_date' => $start->format('Y-m-d'),
            ':end_date' => $end->format('Y-m-d'),
        ]);

        $buckets = [];
        $cursor = $start;
        while ($cursor < $end) {
            if ($period === 'week') {
                $bucketStart = $cursor;
                $key = $cursor->format('Y-m-d');
                $label = $cursor->format('D');
                $cursor = $cursor->modify('+1 day');
            } elseif ($period === 'month') {
                $bucketStart = $cursor->modify('monday this week');
                if ($bucketStart < $start) $bucketStart = $start;
                $key = $bucketStart->format('Y-m-d');
                $label = 'Sem. ' . $bucketStart->format('W');
                $cursor = $cursor->modify('+1 week');
            } else {
                $bucketStart = $cursor;
                $key = $cursor->format('Y-m');
                $label = $cursor->format('M');
                $cursor = $cursor->modify('+1 month');
            }
            $buckets[$key] = [
                'key' => $key,
                'label' => $label,
                'tickets_sold' => 0,
                'revenue' => 0.0,
                'departures' => 0,
                'completed_departures' => 0,
            ];
        }

        $bucketKeyForDate = static function (string $date) use ($period, $start): string {
            $activityDate = new DateTimeImmutable($date);
            if ($period === 'week') return $activityDate->format('Y-m-d');
            if ($period === 'year') return $activityDate->format('Y-m');
            $weekStart = $activityDate->modify('monday this week');
            if ($weekStart < $start) $weekStart = $start;
            return $weekStart->format('Y-m-d');
        };

        foreach ($paymentStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = $bucketKeyForDate((string) $row['activity_date']);
            if (isset($buckets[$key])) {
                $buckets[$key]['tickets_sold'] += (int) $row['tickets_sold'];
                $buckets[$key]['revenue'] += (float) $row['revenue'];
            }
        }
        foreach ($tripStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = $bucketKeyForDate((string) $row['activity_date']);
            if (isset($buckets[$key])) {
                $buckets[$key]['departures'] += (int) $row['departures'];
                $buckets[$key]['completed_departures'] += (int) $row['completed_departures'];
            }
        }

        $rows = array_values($buckets);
        $this->respond(200, [
            'success' => true,
            'data' => [
                'period' => $period,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->modify('-1 day')->format('Y-m-d'),
                'tickets_sold' => array_sum(array_column($rows, 'tickets_sold')),
                'revenue' => array_sum(array_column($rows, 'revenue')),
                'departures' => array_sum(array_column($rows, 'departures')),
                'completed_departures' => array_sum(array_column($rows, 'completed_departures')),
                'series' => $rows,
            ],
        ]);
    }

    public function getCashMovements(array $user): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        if ($stationId <= 0) {
            $this->respond(403, ['success' => false, 'message' => 'Aucune gare n’est associée à ce compte.']);
        }

        $movements = array_merge(
            $this->cashPaymentMovements($stationId),
            $this->cashManualMovements($stationId)
        );
        usort($movements, static fn (array $left, array $right): int => strcmp($right['time'], $left['time']));

        $this->respond(200, [
            'success' => true,
            'data' => [
                'movements' => $movements,
                'balance' => array_sum(array_column($movements, 'amount')),
            ],
        ]);
    }

    public function createCashMovement(array $user): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        $input = json_decode((string) file_get_contents('php://input'), true);
        if ($stationId <= 0 || !is_array($input)) {
            $this->respond(422, ['success' => false, 'message' => 'Compte de gare ou données invalides.']);
        }

        $direction = (string) ($input['direction'] ?? '');
        $reason = trim((string) ($input['reason'] ?? ''));
        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        if (!in_array($direction, ['in', 'out'], true) || $reason === '' || $amount === false || $amount <= 0) {
            $this->respond(422, ['success' => false, 'message' => 'Type, motif et montant positif sont obligatoires.']);
        }

        $stationStatement = $this->pdo->prepare('SELECT id, company_id, name FROM stations WHERE id = :id AND is_active = 1 LIMIT 1');
        $stationStatement->execute([':id' => $stationId]);
        $station = $stationStatement->fetch(PDO::FETCH_ASSOC);
        if (!$station) {
            $this->respond(403, ['success' => false, 'message' => 'Votre gare est introuvable ou inactive.']);
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO station_cash_movements (station_id, user_id, direction, amount, reason)
             VALUES (:station_id, :user_id, :direction, :amount, :reason)'
        );
        $statement->execute([
            ':station_id' => $stationId,
            ':user_id' => (int) $user['id'],
            ':direction' => $direction,
            ':amount' => $amount,
            ':reason' => mb_substr($reason, 0, 190),
        ]);

        $movementId = (int) $this->pdo->lastInsertId();
        $directionLabel = $direction === 'in' ? 'Entrée' : 'Sortie';
        $this->recordActivity((int) $station['company_id'], $user, 'cash.movement.created', "{$directionLabel} de caisse de {$amount} FCFA à {$station['name']}.", 'cash_movement', (string) $movementId, [
            'direction' => $direction,
            'amount' => (float) $amount,
            'reason' => mb_substr($reason, 0, 190),
            'station_id' => $stationId,
        ]);
        $this->respond(201, ['success' => true, 'movement_id' => $movementId]);
    }

    private function cashPaymentMovements(int $stationId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT CONCAT('payment-', p.id) AS id,
                    DATE_FORMAT(COALESCE(p.paid_at, p.created_at), '%H:%i') AS time,
                    CONCAT('Billet ', b.reservation_code) AS label,
                    'Vente de billet' AS cashier, p.amount, 'Entrée' AS type
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             INNER JOIN trips t ON t.id = b.trip_id
             WHERE t.departure_station_id = :station_id AND p.status = 'success'
               AND p.payment_method = 'cash' AND DATE(COALESCE(p.paid_at, p.created_at)) = CURRENT_DATE
             ORDER BY COALESCE(p.paid_at, p.created_at) DESC LIMIT 100"
        );
        $statement->execute([':station_id' => $stationId]);
        return array_map(static function (array $movement): array {
            $movement['amount'] = (float) $movement['amount'];
            return $movement;
        }, $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    private function cashManualMovements(int $stationId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT CONCAT('manual-', m.id) AS id,
                    DATE_FORMAT(m.created_at, '%H:%i') AS time,
                    m.reason AS label,
                    CONCAT(u.first_name, ' ', u.last_name) AS cashier,
                    CASE m.direction WHEN 'in' THEN m.amount ELSE -m.amount END AS amount,
                    CASE m.direction WHEN 'in' THEN 'Entrée' ELSE 'Sortie' END AS type
             FROM station_cash_movements m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.station_id = :station_id AND DATE(m.created_at) = CURRENT_DATE
             ORDER BY m.created_at DESC LIMIT 100"
        );
        $statement->execute([':station_id' => $stationId]);
        return array_map(static function (array $movement): array {
            $movement['amount'] = (float) $movement['amount'];
            return $movement;
        }, $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function createTrip(array $user): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        $input = json_decode((string) file_get_contents('php://input'), true);
        if ($stationId <= 0 || !is_array($input)) {
            $this->respond(422, ['success' => false, 'message' => 'Compte de gare ou données de trajet invalides.']);
        }

        $stationStatement = $this->pdo->prepare(
            'SELECT id, company_id, name, city FROM stations WHERE id = :station_id AND is_active = 1 LIMIT 1'
        );
        $stationStatement->execute([':station_id' => $stationId]);
        $station = $stationStatement->fetch(PDO::FETCH_ASSOC);
        if (!$station) {
            $this->respond(403, ['success' => false, 'message' => 'Votre gare est introuvable ou inactive.']);
        }

        $arrivalStationId = (int) ($input['arrival_station_id'] ?? 0);
        $arrivalStatement = $this->pdo->prepare(
            'SELECT id, city FROM stations
             WHERE id = :arrival_station_id AND company_id = :company_id
               AND id <> :departure_station_id AND is_active = 1 LIMIT 1'
        );
        $arrivalStatement->execute([
            ':arrival_station_id' => $arrivalStationId,
            ':company_id' => (int) $station['company_id'],
            ':departure_station_id' => $stationId,
        ]);
        $arrivalStation = $arrivalStatement->fetch(PDO::FETCH_ASSOC);
        if (!$arrivalStation) {
            $this->respond(422, ['success' => false, 'message' => 'La gare d’arrivée doit être une gare active de votre compagnie.']);
        }

        $departureDate = trim((string) ($input['departure_date'] ?? ''));
        $departureTime = trim((string) ($input['departure_time'] ?? ''));
        $arrivalDate = trim((string) ($input['arrival_date'] ?? ''));
        $arrivalTime = trim((string) ($input['arrival_time'] ?? ''));
        $departureAt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $departureDate . ' ' . $departureTime);
        $arrivalAt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $arrivalDate . ' ' . $arrivalTime);
        $departureErrors = DateTimeImmutable::getLastErrors();
        $arrivalErrors = DateTimeImmutable::getLastErrors();
        if (!$departureAt || !$arrivalAt
            || ($departureErrors && ($departureErrors['warning_count'] > 0 || $departureErrors['error_count'] > 0))
            || ($arrivalErrors && ($arrivalErrors['warning_count'] > 0 || $arrivalErrors['error_count'] > 0))
            || $departureAt <= new DateTimeImmutable('now')
            || $arrivalAt <= $departureAt) {
            $this->respond(422, ['success' => false, 'message' => 'Les dates et heures doivent être valides et l’arrivée postérieure au départ.']);
        }

        $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $availableSeats = filter_var($input['available_seats'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($input['status'] ?? 'publie');
        $busId = isset($input['bus_id']) && $input['bus_id'] !== '' ? (int) $input['bus_id'] : null;
        if ($price === false || $price <= 0 || $availableSeats === false || $availableSeats < 1
            || !in_array($status, ['brouillon', 'publie'], true)) {
            $this->respond(422, ['success' => false, 'message' => 'Prix, nombre de places ou statut invalide.']);
        }

        if ($busId !== null) {
            $busStatement = $this->pdo->prepare(
                'SELECT b.total_seats FROM buses b
                 WHERE b.id = :bus_id AND b.company_id = :company_id AND b.is_active = 1 LIMIT 1'
            );
            $busStatement->execute([
                ':bus_id' => $busId,
                ':company_id' => (int) $station['company_id'],
            ]);
            $busCapacity = $busStatement->fetchColumn();
            if ($busCapacity === false) {
                $this->respond(422, ['success' => false, 'message' => 'Le véhicule sélectionné n’est pas affecté à votre gare.']);
            }
            if ($availableSeats > (int) $busCapacity) {
                $this->respond(422, ['success' => false, 'message' => 'Le nombre de places dépasse la capacité du véhicule.']);
            }
        }

        $this->pdo->beginTransaction();
        try {
            $tripStatement = $this->pdo->prepare(
                'INSERT INTO trips (
                    company_id, bus_id, departure_station_id, arrival_station_id,
                    departure_date, departure_time, arrival_date, arrival_time,
                    price, available_seats, status
                 ) VALUES (
                    :company_id, :bus_id, :departure_station_id, :arrival_station_id,
                    :departure_date, :departure_time, :arrival_date, :arrival_time,
                    :price, :available_seats, :status
                 )'
            );
            $tripStatement->execute([
                ':company_id' => (int) $station['company_id'],
                ':bus_id' => $busId,
                ':departure_station_id' => $stationId,
                ':arrival_station_id' => $arrivalStationId,
                ':departure_date' => $departureDate,
                ':departure_time' => $departureTime,
                ':arrival_date' => $arrivalDate,
                ':arrival_time' => $arrivalTime,
                ':price' => $price,
                ':available_seats' => $availableSeats,
                ':status' => $status,
            ]);
            $tripId = (int) $this->pdo->lastInsertId();

            $ownerNotification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                 SELECT user_id, :title, :message, 'info', 0, NOW()
                 FROM company_users WHERE company_id = :company_id AND role = 'owner'"
            );
            $ownerNotification->execute([
                ':title' => 'Nouveau trajet planifié',
                ':message' => $station['city'] . ' → ' . $arrivalStation['city'] . ' · ' . $departureDate . ' à ' . $departureTime,
                ':company_id' => (int) $station['company_id'],
            ]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->respond(500, ['success' => false, 'message' => 'Impossible d’enregistrer ce trajet.']);
        }

        $this->recordActivity((int) $station['company_id'], $user, 'trip.created', "Trajet #{$tripId} créé depuis {$station['name']}.", 'trip', (string) $tripId, [
            'departure_station_id' => $stationId,
            'arrival_station_id' => $arrivalStationId,
            'departure_date' => $departureDate,
            'departure_time' => $departureTime,
            'status' => $status,
        ]);
        $this->respond(201, ['success' => true, 'trip_id' => $tripId]);
    }

    public function createTripSchedule(array $user): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        $input = json_decode((string) file_get_contents('php://input'), true);
        if ($stationId <= 0 || !is_array($input)) {
            $this->respond(422, ['success' => false, 'message' => 'Compte de gare ou données d’horaire invalides.']);
        }

        $stationStatement = $this->pdo->prepare(
            'SELECT id, company_id, name, city FROM stations WHERE id = :station_id AND is_active = 1 LIMIT 1'
        );
        $stationStatement->execute([':station_id' => $stationId]);
        $station = $stationStatement->fetch(PDO::FETCH_ASSOC);
        if (!$station) {
            $this->respond(403, ['success' => false, 'message' => 'Votre gare est introuvable ou inactive.']);
        }

        $arrivalStationId = (int) ($input['arrival_station_id'] ?? 0);
        $arrivalStatement = $this->pdo->prepare(
            'SELECT id, city FROM stations
             WHERE id = :arrival_station_id AND company_id = :company_id
               AND id <> :departure_station_id AND is_active = 1 LIMIT 1'
        );
        $arrivalStatement->execute([
            ':arrival_station_id' => $arrivalStationId,
            ':company_id' => (int) $station['company_id'],
            ':departure_station_id' => $stationId,
        ]);
        $arrivalStation = $arrivalStatement->fetch(PDO::FETCH_ASSOC);
        if (!$arrivalStation) {
            $this->respond(422, ['success' => false, 'message' => 'La gare d’arrivée doit être une gare active de votre compagnie.']);
        }

        $departureTime = trim((string) ($input['departure_time'] ?? ''));
        $arrivalTime = trim((string) ($input['arrival_time'] ?? ''));
        $arrivalDayOffset = filter_var($input['arrival_day_offset'] ?? 0, FILTER_VALIDATE_INT);
        $departureAt = DateTimeImmutable::createFromFormat('!H:i', $departureTime);
        $arrivalAt = DateTimeImmutable::createFromFormat('!H:i', $arrivalTime);
        $departureErrors = DateTimeImmutable::getLastErrors();
        $arrivalErrors = DateTimeImmutable::getLastErrors();
        if (!$departureAt || !$arrivalAt
            || ($departureErrors && ($departureErrors['warning_count'] > 0 || $departureErrors['error_count'] > 0))
            || ($arrivalErrors && ($arrivalErrors['warning_count'] > 0 || $arrivalErrors['error_count'] > 0))
            || !in_array($arrivalDayOffset, [0, 1], true)
            || $arrivalAt->modify('+' . $arrivalDayOffset . ' day') <= $departureAt) {
            $this->respond(422, ['success' => false, 'message' => 'Les heures doivent être valides et l’arrivée postérieure au départ.']);
        }

        $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $availableSeats = filter_var($input['available_seats'] ?? null, FILTER_VALIDATE_INT);
        $busId = isset($input['bus_id']) && $input['bus_id'] !== '' ? (int) $input['bus_id'] : null;
        if ($price === false || $price <= 0 || $availableSeats === false || $availableSeats < 1) {
            $this->respond(422, ['success' => false, 'message' => 'Le prix ou le nombre de places est invalide.']);
        }

        if ($busId !== null) {
            $busStatement = $this->pdo->prepare(
                'SELECT total_seats FROM buses
                 WHERE id = :bus_id AND company_id = :company_id AND is_active = 1 LIMIT 1'
            );
            $busStatement->execute([
                ':bus_id' => $busId,
                ':company_id' => (int) $station['company_id'],
            ]);
            $busCapacity = $busStatement->fetchColumn();
            if ($busCapacity === false || $availableSeats > (int) $busCapacity) {
                $this->respond(422, ['success' => false, 'message' => 'Le véhicule est invalide ou le nombre de places dépasse sa capacité.']);
            }
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO station_trip_schedules (
                company_id, departure_station_id, arrival_station_id, bus_id,
                departure_time, arrival_time, arrival_day_offset, price, available_seats
             ) VALUES (
                :company_id, :departure_station_id, :arrival_station_id, :bus_id,
                :departure_time, :arrival_time, :arrival_day_offset, :price, :available_seats
             )'
        );
        $statement->execute([
            ':company_id' => (int) $station['company_id'],
            ':departure_station_id' => $stationId,
            ':arrival_station_id' => $arrivalStationId,
            ':bus_id' => $busId,
            ':departure_time' => $departureTime,
            ':arrival_time' => $arrivalTime,
            ':arrival_day_offset' => $arrivalDayOffset,
            ':price' => $price,
            ':available_seats' => $availableSeats,
        ]);
        $scheduleId = (int) $this->pdo->lastInsertId();

        $this->recordActivity(
            (int) $station['company_id'],
            $user,
            'trip.schedule.created',
            "Horaire récurrent {$station['city']} → {$arrivalStation['city']} créé.",
            'trip_schedule',
            (string) $scheduleId
        );
        $this->respond(201, ['success' => true, 'schedule_id' => $scheduleId]);
    }

    public function activateTripSchedule(array $user, int $scheduleId): void
    {
        $stationId = (int) ($user['id_gare'] ?? 0);
        $input = json_decode((string) file_get_contents('php://input'), true);
        $departureDate = is_array($input) ? trim((string) ($input['departure_date'] ?? '')) : '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $departureDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($stationId <= 0 || $scheduleId <= 0 || !$date
            || $date->format('Y-m-d') !== $departureDate
            || ($dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            $this->respond(422, ['success' => false, 'message' => 'La date ou l’horaire sélectionné est invalide.']);
        }

        $scheduleStatement = $this->pdo->prepare(
            'SELECT s.*, ds.city AS departure_city, da.city AS arrival_city
             FROM station_trip_schedules s
             INNER JOIN stations ds ON ds.id = s.departure_station_id
             INNER JOIN stations da ON da.id = s.arrival_station_id
             WHERE s.id = :schedule_id AND s.departure_station_id = :station_id
               AND s.is_active = 1
             LIMIT 1'
        );
        $scheduleStatement->execute([
            ':schedule_id' => $scheduleId,
            ':station_id' => $stationId,
        ]);
        $schedule = $scheduleStatement->fetch(PDO::FETCH_ASSOC);
        if (!$schedule) {
            $this->respond(404, ['success' => false, 'message' => 'Horaire récurrent introuvable ou désactivé.']);
        }

        if ($schedule['bus_id'] !== null) {
            $busStatement = $this->pdo->prepare(
                'SELECT total_seats FROM buses
                 WHERE id = :bus_id AND company_id = :company_id AND is_active = 1 LIMIT 1'
            );
            $busStatement->execute([
                ':bus_id' => (int) $schedule['bus_id'],
                ':company_id' => (int) $schedule['company_id'],
            ]);
            $busCapacity = $busStatement->fetchColumn();
            if ($busCapacity === false || (int) $schedule['available_seats'] > (int) $busCapacity) {
                $this->respond(422, ['success' => false, 'message' => 'Le véhicule de cet horaire n’est plus disponible ou sa capacité a changé.']);
            }
        }

        $departureAt = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $departureDate . ' ' . substr((string) $schedule['departure_time'], 0, 5)
        );
        if (!$departureAt || $departureAt <= new DateTimeImmutable('now')) {
            $this->respond(422, ['success' => false, 'message' => 'La date et l’heure de départ doivent être dans le futur.']);
        }
        $arrivalDate = $date->modify('+' . (int) $schedule['arrival_day_offset'] . ' day')->format('Y-m-d');

        $this->pdo->beginTransaction();
        try {
            $lockStatement = $this->pdo->prepare(
                'SELECT id FROM station_trip_schedules
                 WHERE id = :schedule_id AND departure_station_id = :station_id AND is_active = 1
                 FOR UPDATE'
            );
            $lockStatement->execute([
                ':schedule_id' => $scheduleId,
                ':station_id' => $stationId,
            ]);
            if (!$lockStatement->fetchColumn()) {
                $this->pdo->rollBack();
                $this->respond(404, ['success' => false, 'message' => 'Horaire récurrent introuvable ou désactivé.']);
            }

            $existingStatement = $this->pdo->prepare(
                'SELECT sd.id, t.status
                 FROM station_trip_schedule_departures sd
                 INNER JOIN trips t ON t.id = sd.trip_id
                 WHERE sd.schedule_id = :schedule_id AND sd.departure_date = :departure_date
                 LIMIT 1'
            );
            $existingStatement->execute([
                ':schedule_id' => $scheduleId,
                ':departure_date' => $departureDate,
            ]);
            $existingActivation = $existingStatement->fetch(PDO::FETCH_ASSOC);
            if ($existingActivation && $existingActivation['status'] !== 'annule') {
                $this->pdo->rollBack();
                $this->respond(409, ['success' => false, 'message' => 'Cet horaire est déjà activé pour cette date.']);
            }

            $duplicateStatement = $this->pdo->prepare(
                "SELECT id FROM trips
                 WHERE company_id = :company_id AND departure_station_id = :departure_station_id
                   AND arrival_station_id = :arrival_station_id AND departure_date = :departure_date
                   AND departure_time = :departure_time AND status IN ('brouillon', 'publie')
                   AND NOT EXISTS (
                       SELECT 1 FROM station_trip_schedule_departures existing_schedule
                       WHERE existing_schedule.trip_id = trips.id
                   )
                 LIMIT 1"
            );
            $duplicateStatement->execute([
                ':company_id' => (int) $schedule['company_id'],
                ':departure_station_id' => $stationId,
                ':arrival_station_id' => (int) $schedule['arrival_station_id'],
                ':departure_date' => $departureDate,
                ':departure_time' => $schedule['departure_time'],
            ]);
            if ($duplicateStatement->fetchColumn()) {
                $this->pdo->rollBack();
                $this->respond(409, ['success' => false, 'message' => 'Un départ existe déjà à cet horaire pour cette date.']);
            }

            $tripStatement = $this->pdo->prepare(
                "INSERT INTO trips (
                    company_id, bus_id, departure_station_id, arrival_station_id,
                    departure_date, departure_time, arrival_date, arrival_time,
                    price, available_seats, status
                 ) VALUES (
                    :company_id, :bus_id, :departure_station_id, :arrival_station_id,
                    :departure_date, :departure_time, :arrival_date, :arrival_time,
                    :price, :available_seats, 'publie'
                 )"
            );
            $tripStatement->execute([
                ':company_id' => (int) $schedule['company_id'],
                ':bus_id' => $schedule['bus_id'] !== null ? (int) $schedule['bus_id'] : null,
                ':departure_station_id' => $stationId,
                ':arrival_station_id' => (int) $schedule['arrival_station_id'],
                ':departure_date' => $departureDate,
                ':departure_time' => $schedule['departure_time'],
                ':arrival_date' => $arrivalDate,
                ':arrival_time' => $schedule['arrival_time'],
                ':price' => $schedule['price'],
                ':available_seats' => (int) $schedule['available_seats'],
            ]);
            $tripId = (int) $this->pdo->lastInsertId();

            if ($existingActivation) {
                $activationStatement = $this->pdo->prepare(
                    'UPDATE station_trip_schedule_departures SET trip_id = :trip_id WHERE id = :activation_id'
                );
                $activationStatement->execute([
                    ':trip_id' => $tripId,
                    ':activation_id' => (int) $existingActivation['id'],
                ]);
            } else {
                $activationStatement = $this->pdo->prepare(
                    'INSERT INTO station_trip_schedule_departures (schedule_id, trip_id, departure_date)
                     VALUES (:schedule_id, :trip_id, :departure_date)'
                );
                $activationStatement->execute([
                    ':schedule_id' => $scheduleId,
                    ':trip_id' => $tripId,
                    ':departure_date' => $departureDate,
                ]);
            }

            $notificationStatement = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                 SELECT user_id, :title, :message, 'info', 0, NOW()
                 FROM company_users WHERE company_id = :company_id AND role = 'owner'"
            );
            $notificationStatement->execute([
                ':title' => 'Départ activé',
                ':message' => $schedule['departure_city'] . ' → ' . $schedule['arrival_city']
                    . ' · ' . $departureDate . ' à ' . substr((string) $schedule['departure_time'], 0, 5),
                ':company_id' => (int) $schedule['company_id'],
            ]);
            $this->pdo->commit();
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $this->respond(409, ['success' => false, 'message' => 'Cet horaire est déjà activé pour cette date.']);
            }
            error_log('Recurring trip activation failed: ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'Impossible d’activer ce départ.']);
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Recurring trip activation failed: ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'Impossible d’activer ce départ.']);
        }

        $this->recordActivity(
            (int) $schedule['company_id'],
            $user,
            'trip.schedule.activated',
            "Départ {$schedule['departure_city']} → {$schedule['arrival_city']} activé pour le {$departureDate}.",
            'trip',
            (string) $tripId,
            ['schedule_id' => $scheduleId, 'departure_date' => $departureDate]
        );
        $this->respond(201, ['success' => true, 'trip_id' => $tripId]);
    }

    private function recordActivity(int $companyId, array $user, string $action, string $summary, string $entityType, string $entityId, array $details = []): void
    {
        try {
            (new CompanyActivityLog())->record($companyId, $user, $action, $summary, $entityType, $entityId, $details);
        } catch (Throwable $exception) {
            error_log('Company activity log failed: ' . $exception->getMessage());
        }
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function canExposeTestActivationUrls(): bool
    {
        $environment = strtolower(trim((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development')));
        return in_array($environment, ['development', 'dev', 'test', 'testing', 'local'], true);
    }
}