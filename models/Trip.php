<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Trip
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Recherche les trajets selon la ville de départ et d'arrivée.
     * Supporte aussi les filtres de gare et de date.
     */
    private function normalizeLocationValue(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        $separator = ' - ';
        if (str_contains($trimmed, $separator)) {
            $parts = explode($separator, $trimmed, 2);
            return trim($parts[0]);
        }

        return $trimmed;
    }

    public function getTrips(
        string $departureCity,
        string $arrivalCity,
        int $limit = 20,
        ?int $departureStationId = null,
        ?int $arrivalStationId = null,
        ?string $date = null,
        ?int $companyId = null,
        int $offset = 0,
        ?string $departurePeriod = null,
        string $sortBy = 'time',
        bool $compact = false,
        ?int $selectedCompanyId = null
    ): array {
        $departureValue = $this->normalizeLocationValue($departureCity);
        $arrivalValue = $this->normalizeLocationValue($arrivalCity);

        if ($departureValue === '' || $arrivalValue === '') {
            return [];
        }

        $sql = "
            SELECT
                t.id,
                t.company_id,
                c.name AS company_name,
                " . ($compact ? 'NULL AS company_logo_url' : 'c.logo_url AS company_logo_url') . ",
                ds.id AS departure_station_id,
                da.id AS arrival_station_id,
                ds.city AS departure_city,
                da.city AS arrival_city,
                ds.name AS departure_station,
                da.name AS arrival_station,
                t.departure_date,
                t.departure_time,
                t.arrival_date,
                t.arrival_time,
                t.price,
                t.available_seats,
                NULL AS schedule_id,
                0 AS is_schedule_template" . ($compact ? ",
                'publie' AS status" : ",
                c.rating AS company_rating,
                c.reviews_count AS company_reviews_count,
                t.status,
                b.label AS bus_label,
                b.bus_type,
                b.bus_features,
                b.total_seats,
                b.gold_seats,
                b.silver_seats,
                b.registration_number AS bus_registration") . "
            FROM trips t
            INNER JOIN companies c ON c.id = t.company_id
            INNER JOIN stations ds ON ds.id = t.departure_station_id
            INNER JOIN stations da ON da.id = t.arrival_station_id
            " . ($compact ? '' : 'LEFT JOIN buses b ON b.id = t.bus_id') . "
            WHERE t.status = 'publie'
              AND LOWER(ds.city) = LOWER(:departure_city)
              AND LOWER(da.city) = LOWER(:arrival_city)
              AND (:departure_station_id IS NULL OR ds.id = :departure_station_id_2)
              AND (:arrival_station_id IS NULL OR da.id = :arrival_station_id_2)
              AND (:company_id IS NULL OR t.company_id = :company_id_2)
              AND (:selected_company_id IS NULL OR t.company_id = :selected_company_id_2)
              AND (:departure_date IS NULL OR t.departure_date = :departure_date_2)
              AND (
                    :departure_period IS NULL
                    OR (:departure_period_morning = 'morning' AND t.departure_time < '12:00:00')
                    OR (:departure_period_evening = 'evening' AND t.departure_time >= '18:00:00')
              )
            ORDER BY " . ($sortBy === 'price'
                ? 't.price ASC, t.departure_date ASC, t.departure_time ASC, t.id ASC'
                : 't.departure_date ASC, t.departure_time ASC, t.id ASC') . "
            LIMIT :candidate_limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':departure_city', $departureValue, PDO::PARAM_STR);
        $stmt->bindValue(':arrival_city', $arrivalValue, PDO::PARAM_STR);
        $stmt->bindValue(':departure_station_id', $departureStationId, $departureStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':departure_station_id_2', $departureStationId, $departureStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':arrival_station_id', $arrivalStationId, $arrivalStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':arrival_station_id_2', $arrivalStationId, $arrivalStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':company_id', $companyId, $companyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':company_id_2', $companyId, $companyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':selected_company_id', $selectedCompanyId, $selectedCompanyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':selected_company_id_2', $selectedCompanyId, $selectedCompanyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':departure_date', $date ?? null, $date === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':departure_date_2', $date ?? null, $date === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':departure_period', $departurePeriod, $departurePeriod === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':departure_period_morning', $departurePeriod, $departurePeriod === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':departure_period_evening', $departurePeriod, $departurePeriod === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':candidate_limit', max(1, $offset + $limit), PDO::PARAM_INT);
        $stmt->execute();

        $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $scheduleDate = $date ?? (new DateTimeImmutable('today'))->format('Y-m-d');
        $scheduleTableCount = $this->pdo->query(
            "SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN ('station_trip_schedules', 'station_trip_schedule_departures')"
        )->fetchColumn();

        if ((int) $scheduleTableCount === 2) {
            $scheduleStatement = $this->pdo->prepare(
            "SELECT
                -s.id AS id,
                s.company_id,
                c.name AS company_name,
                " . ($compact ? 'NULL AS company_logo_url' : 'c.logo_url AS company_logo_url') . ",
                ds.id AS departure_station_id,
                da.id AS arrival_station_id,
                ds.city AS departure_city,
                da.city AS arrival_city,
                ds.name AS departure_station,
                da.name AS arrival_station,
                :schedule_date AS departure_date,
                s.departure_time,
                DATE_ADD(:arrival_schedule_date, INTERVAL s.arrival_day_offset DAY) AS arrival_date,
                s.arrival_time,
                s.price,
                0 AS available_seats,
                s.id AS schedule_id,
                1 AS is_schedule_template,
                " . ($compact ? "'indisponible' AS status" : "
                c.rating AS company_rating,
                c.reviews_count AS company_reviews_count,
                'indisponible' AS status,
                b.label AS bus_label,
                b.bus_type,
                b.bus_features,
                b.total_seats,
                b.gold_seats,
                b.silver_seats,
                b.registration_number AS bus_registration") . "
             FROM station_trip_schedules s
             INNER JOIN companies c ON c.id = s.company_id
             INNER JOIN stations ds ON ds.id = s.departure_station_id
             INNER JOIN stations da ON da.id = s.arrival_station_id
             " . ($compact ? '' : 'LEFT JOIN buses b ON b.id = s.bus_id') . "
             WHERE s.is_active = 1
               AND LOWER(ds.city) = LOWER(:schedule_departure_city)
               AND LOWER(da.city) = LOWER(:schedule_arrival_city)
               AND (:schedule_departure_station_id IS NULL OR ds.id = :schedule_departure_station_id_2)
               AND (:schedule_arrival_station_id IS NULL OR da.id = :schedule_arrival_station_id_2)
               AND (:schedule_company_id IS NULL OR s.company_id = :schedule_company_id_2)
               AND (:schedule_selected_company_id IS NULL OR s.company_id = :schedule_selected_company_id_2)
               AND (
                    :schedule_departure_period IS NULL
                    OR (:schedule_departure_period_morning = 'morning' AND s.departure_time < '12:00:00')
                    OR (:schedule_departure_period_evening = 'evening' AND s.departure_time >= '18:00:00')
               )
               AND NOT EXISTS (
                    SELECT 1 FROM station_trip_schedule_departures sd
                    INNER JOIN trips activated_trip ON activated_trip.id = sd.trip_id
                    WHERE sd.schedule_id = s.id AND sd.departure_date = :activation_date
                      AND activated_trip.status = 'publie'
               )
               AND NOT EXISTS (
                    SELECT 1 FROM trips existing_trip
                    WHERE existing_trip.company_id = s.company_id
                      AND existing_trip.departure_station_id = s.departure_station_id
                      AND existing_trip.arrival_station_id = s.arrival_station_id
                      AND existing_trip.departure_date = :existing_trip_date
                      AND existing_trip.departure_time = s.departure_time
                      AND existing_trip.status IN ('brouillon', 'publie')
                      AND NOT EXISTS (
                          SELECT 1 FROM station_trip_schedule_departures existing_schedule
                          WHERE existing_schedule.trip_id = existing_trip.id
                      )
               )"
            );
            $scheduleStatement->bindValue(':schedule_date', $scheduleDate, PDO::PARAM_STR);
            $scheduleStatement->bindValue(':arrival_schedule_date', $scheduleDate, PDO::PARAM_STR);
            $scheduleStatement->bindValue(':schedule_departure_city', $departureValue, PDO::PARAM_STR);
            $scheduleStatement->bindValue(':schedule_arrival_city', $arrivalValue, PDO::PARAM_STR);
            $scheduleStatement->bindValue(':schedule_departure_station_id', $departureStationId, $departureStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_departure_station_id_2', $departureStationId, $departureStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_arrival_station_id', $arrivalStationId, $arrivalStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_arrival_station_id_2', $arrivalStationId, $arrivalStationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_company_id', $companyId, $companyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_company_id_2', $companyId, $companyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_selected_company_id', $selectedCompanyId, $selectedCompanyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_selected_company_id_2', $selectedCompanyId, $selectedCompanyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $scheduleStatement->bindValue(':schedule_departure_period', $departurePeriod, $departurePeriod === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $scheduleStatement->bindValue(':schedule_departure_period_morning', $departurePeriod, $departurePeriod === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $scheduleStatement->bindValue(':schedule_departure_period_evening', $departurePeriod, $departurePeriod === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $scheduleStatement->bindValue(':activation_date', $scheduleDate, PDO::PARAM_STR);
            $scheduleStatement->bindValue(':existing_trip_date', $scheduleDate, PDO::PARAM_STR);
            $scheduleStatement->execute();

            $trips = array_merge($trips, $scheduleStatement->fetchAll(PDO::FETCH_ASSOC));
        }
        usort($trips, static function (array $left, array $right) use ($sortBy): int {
            if ($sortBy === 'price') {
                $priceOrder = (float) $left['price'] <=> (float) $right['price'];
                if ($priceOrder !== 0) return $priceOrder;
            }

            return strcmp((string) $left['departure_date'], (string) $right['departure_date'])
                ?: strcmp((string) $left['departure_time'], (string) $right['departure_time'])
                ?: ((int) $left['id'] <=> (int) $right['id']);
        });

        return array_map(static function (array $trip) use ($compact): array {
            if (!$compact) {
                $trip['bus_features'] = json_decode((string) ($trip['bus_features'] ?? '[]'), true) ?: [];
            }
            $trip['is_schedule_template'] = (bool) $trip['is_schedule_template'];
            $trip['schedule_id'] = $trip['schedule_id'] !== null ? (int) $trip['schedule_id'] : null;
            return $trip;
        }, array_slice($trips, max(0, $offset), $limit));
    }

    public function getUpcomingTrips(): array
    {
        $sql = "
            SELECT
                t.id,
                t.company_id,
                c.name AS company_name,
                c.logo_url AS company_logo_url,
                c.rating AS company_rating,
                c.reviews_count AS company_reviews_count,
                ds.id AS departure_station_id,
                da.id AS arrival_station_id,
                ds.city AS departure_city,
                da.city AS arrival_city,
                ds.name AS departure_station,
                da.name AS arrival_station,
                t.departure_date,
                t.departure_time,
                t.arrival_date,
                t.arrival_time,
                t.price,
                t.available_seats,
                t.status,
                b.label AS bus_label,
                b.bus_type,
                b.bus_features,
                b.total_seats,
                b.gold_seats,
                b.silver_seats,
                b.registration_number AS bus_registration
            FROM trips t
            INNER JOIN companies c ON c.id = t.company_id
            INNER JOIN stations ds ON ds.id = t.departure_station_id
            INNER JOIN stations da ON da.id = t.arrival_station_id
            LEFT JOIN buses b ON b.id = t.bus_id
            WHERE t.status = 'publie'
              AND (
                    t.departure_date > CURDATE()
                    OR (t.departure_date = CURDATE() AND t.departure_time >= CURTIME())
              )
            ORDER BY t.departure_date ASC, t.departure_time ASC, c.name ASC
        ";

        $stmt = $this->pdo->query($sql);
        return array_map(static function (array $trip): array {
            $trip['bus_features'] = json_decode((string) ($trip['bus_features'] ?? '[]'), true) ?: [];
            return $trip;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Récupère un trajet détaillé par son ID.
     */
    public function getTripById(int $id): ?array
    {
        $sql = "
            SELECT
                t.id,
                t.company_id,
                c.name AS company_name,
                c.logo_url AS company_logo_url,
                c.rating AS company_rating,
                c.reviews_count AS company_reviews_count,
                ds.id AS departure_station_id,
                da.id AS arrival_station_id,
                ds.city AS departure_city,
                da.city AS arrival_city,
                ds.name AS departure_station,
                da.name AS arrival_station,
                t.departure_date,
                t.departure_time,
                t.arrival_date,
                t.arrival_time,
                t.price,
                t.available_seats,
                t.status,
                b.label AS bus_label,
                b.bus_type,
                b.bus_features,
                b.total_seats,
                b.gold_seats,
                b.silver_seats,
                b.registration_number AS bus_registration
            FROM trips t
            INNER JOIN companies c ON c.id = t.company_id
            INNER JOIN stations ds ON ds.id = t.departure_station_id
            INNER JOIN stations da ON da.id = t.arrival_station_id
            LEFT JOIN buses b ON b.id = t.bus_id
            WHERE t.id = :id AND t.status = 'publie'
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        $trip = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$trip) {
            return null;
        }
        $trip['bus_features'] = json_decode((string) ($trip['bus_features'] ?? '[]'), true) ?: [];
        return $trip;
    }

    public function getSeatMap(int $tripId): ?array
    {
        $tripStatement = $this->pdo->prepare(
            'SELECT t.bus_id, COALESCE(b.total_seats, t.total_seats, 0) AS total_seats
             FROM trips t
             LEFT JOIN buses b ON b.id = t.bus_id
             WHERE t.id = :trip_id AND t.status = \'publie\'
             LIMIT 1'
        );
        $tripStatement->execute([':trip_id' => $tripId]);
        $trip = $tripStatement->fetch(PDO::FETCH_ASSOC);
        if (!$trip) {
            return null;
        }

        $seats = [];
        if ($trip['bus_id'] !== null) {
            $seatStatement = $this->pdo->prepare(
                'SELECT seat_number, is_active FROM bus_seats WHERE bus_id = :bus_id ORDER BY id'
            );
            $seatStatement->execute([':bus_id' => (int) $trip['bus_id']]);
            $seats = $seatStatement->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($seats === []) {
            $seatCount = (int) $trip['total_seats'];
            if ($seatCount <= 0) {
                return [];
            }

            $columns = ['A', 'B', 'C', 'D'];
            for ($index = 0; $index < $seatCount; $index++) {
                $seats[] = [
                    'seat_number' => ((int) floor($index / count($columns)) + 1) . $columns[$index % count($columns)],
                    'is_active' => 1,
                ];
            }
        }

        $occupiedStatement = $this->pdo->prepare(
            "SELECT b.seat_number
             FROM bookings b
             WHERE b.trip_id = :outbound_trip_id
               AND b.status IN ('pending', 'confirmed', 'paid', 'used')
             UNION
             SELECT r.seat_number
             FROM booking_return_legs r
             INNER JOIN bookings b ON b.id = r.booking_id
             WHERE r.trip_id = :return_trip_id
               AND r.ticket_status IN ('valide', 'utilise')
               AND b.status IN ('pending', 'confirmed', 'paid', 'used')"
        );
        $occupiedStatement->execute([
            ':outbound_trip_id' => $tripId,
            ':return_trip_id' => $tripId,
        ]);
        $occupiedSeats = array_fill_keys($occupiedStatement->fetchAll(PDO::FETCH_COLUMN), true);

        return array_map(
            static fn(array $seat): array => [
                'seat_number' => (string) $seat['seat_number'],
                'occupied' => (int) $seat['is_active'] !== 1 || isset($occupiedSeats[$seat['seat_number']]),
            ],
            $seats
        );
    }
}