<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/CityName.php';

class Company
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    // ========== NOUVELLE MÉTHODE AJOUTÉE ==========

    /**
     * Récupère la compagnie associée à un utilisateur
     * et inclut son rôle dans la compagnie (membership_role)
     * Récupère la compagnie associée à un utilisateur
     * et inclut son rôle dans la compagnie (membership_role)
     */
    public function getForUser(int $userId)
    {
        $statement = $this->pdo->prepare('
            SELECT c.*, cu.role AS membership_role 
            FROM companies c
            INNER JOIN company_users cu ON c.id = cu.company_id
            WHERE cu.user_id = :user_id
            LIMIT 1
        ');

        $statement->execute([':user_id' => $userId]);
        
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function updateOwnerProfile(int $companyId, int $userId, string $name, string $firstName, string $lastName, string $email, string $phone, bool $allowAdmin = false): array
    {
        $this->pdo->beginTransaction();
        try {
            $membership = $this->pdo->prepare(
                'SELECT role FROM company_users WHERE company_id = :company_id AND user_id = :user_id FOR UPDATE'
            );
            $membership->execute([':company_id' => $companyId, ':user_id' => $userId]);
            if ($membership->fetchColumn() !== 'owner' && !$allowAdmin) {
                throw new DomainException('Seul le propriétaire peut modifier la fiche de la compagnie.');
            }

            $companyColumns = $this->pdo->query('SHOW COLUMNS FROM companies')->fetchAll(PDO::FETCH_COLUMN);
            $companyFields = ['name = :name'];
            $companyParams = [':name' => $name, ':company_id' => $companyId];
            if (in_array('contact_email', $companyColumns, true)) {
                $companyFields[] = 'contact_email = :contact_email';
                $companyParams[':contact_email'] = $email;
            }
            $companyUpdate = $this->pdo->prepare(
                'UPDATE companies SET ' . implode(', ', $companyFields) . ' WHERE id = :company_id'
            );
            $companyUpdate->execute($companyParams);

            $userUpdate = $this->pdo->prepare(
                'UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, phone_number = :phone_number
                 WHERE id = :user_id AND is_active = 1'
            );
            $userUpdate->execute([
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':email' => $email,
                ':phone_number' => $phone !== '' ? $phone : null,
                ':user_id' => $userId,
            ]);
            if ($userUpdate->rowCount() === 0) {
                $userCheck = $this->pdo->prepare('SELECT id FROM users WHERE id = :user_id AND is_active = 1');
                $userCheck->execute([':user_id' => $userId]);
                if (!$userCheck->fetchColumn()) {
                    throw new DomainException('Le compte du propriétaire est introuvable ou inactif.');
                }
            }

            $company = $this->pdo->prepare('SELECT * FROM companies WHERE id = :company_id');
            $company->execute([':company_id' => $companyId]);
            $updatedCompany = $company->fetch(PDO::FETCH_ASSOC);
            $user = $this->pdo->prepare(
                'SELECT id, first_name, last_name, email, phone_number AS phone, role FROM users WHERE id = :user_id'
            );
            $user->execute([':user_id' => $userId]);
            $updatedUser = $user->fetch(PDO::FETCH_ASSOC);

            $this->pdo->commit();
            return ['company' => $updatedCompany ?: [], 'user' => $updatedUser ?: []];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function getForStationManager(int $stationId): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT c.*, \'station_manager\' AS membership_role
            FROM companies c
            INNER JOIN stations s ON s.company_id = c.id
            WHERE s.id = :station_id AND s.is_active = 1
            LIMIT 1
        ');
        $statement->execute([':station_id' => $stationId]);
        $company = $statement->fetch(PDO::FETCH_ASSOC);

        return $company ?: null;
    }

    public function getFleetLimit(int $companyId): array
    {
        $statement = $this->pdo->prepare('
            SELECT c.max_buses, COUNT(b.id) AS active_buses
            FROM companies c
            LEFT JOIN buses b ON b.company_id = c.id AND b.is_active = 1
            WHERE c.id = :company_id
            GROUP BY c.id, c.max_buses
        ');
        $statement->execute([':company_id' => $companyId]);
        $usage = $statement->fetch(PDO::FETCH_ASSOC) ?: ['max_buses' => 0, 'active_buses' => 0];
        $limit = (int) $usage['max_buses'];
        $active = (int) $usage['active_buses'];

        return ['max_buses' => $limit, 'active_buses' => $active, 'available_slots' => max(0, $limit - $active)];
    }

    public function setFleetLimit(int $companyId, int $maxBuses): array
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM companies WHERE id = :company_id FOR UPDATE');
            $lock->execute([':company_id' => $companyId]);
            if (!$lock->fetchColumn()) {
                throw new DomainException('Compagnie introuvable.');
            }

            $usage = $this->getFleetLimit($companyId);
            if ($maxBuses < $usage['active_buses']) {
                throw new DomainException('La limite ne peut pas être inférieure au nombre de cars actuellement actifs.');
            }

            $update = $this->pdo->prepare('UPDATE companies SET max_buses = :max_buses WHERE id = :company_id');
            $update->execute([':max_buses' => $maxBuses, ':company_id' => $companyId]);
            $this->pdo->commit();

            return $this->getFleetLimit($companyId);
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function createCompanyForAssistant(int $userId, string $companyName): array
    {
        $companyName = trim($companyName);
        if ($companyName === '') {
            throw new InvalidArgumentException('Le nom de la compagnie est obligatoire.');
        }

        $existingCompanyStmt = $this->pdo->prepare('SELECT company_id FROM company_users WHERE user_id = :user_id LIMIT 1');
        $existingCompanyStmt->execute([':user_id' => $userId]);
        $existingCompany = $existingCompanyStmt->fetchColumn();
        if ($existingCompany !== false) {
            throw new InvalidArgumentException('Ce compte est déjà rattaché à une compagnie.');
        }

        try {
            $this->pdo->beginTransaction();

            $companyStmt = $this->pdo->prepare('INSERT INTO companies (name, is_active, rating, reviews_count) VALUES (:name, 1, 0, 0)');
            $companyStmt->execute([':name' => $companyName]);
            $companyId = (int) $this->pdo->lastInsertId();

            $membershipStmt = $this->pdo->prepare('INSERT INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, :role)');
            $membershipStmt->execute([
                ':company_id' => $companyId,
                ':user_id' => $userId,
                ':role' => 'owner',
            ]);

            $this->pdo->commit();

            return [
                'id' => $companyId,
                'name' => $companyName,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function createPartnerCompany(string $companyName, string $contactEmail): array
    {
        $companyName = trim($companyName);
        $contactEmail = trim($contactEmail);
        if ($companyName === '') {
            throw new InvalidArgumentException('Le nom de la compagnie est obligatoire.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO companies (name, contact_email, is_active, rating, reviews_count)
             VALUES (:name, :contact_email, 1, 0, 0)'
        );
        $statement->execute([
            ':name' => $companyName,
            ':contact_email' => $contactEmail !== '' ? $contactEmail : null,
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'name' => $companyName,
            'contact_email' => $contactEmail,
        ];
    }

    public function getPublicCompanies(): array
    {
        $statement = $this->pdo->query('
                        SELECT c.id, c.name, c.logo_url, c.contact_phone, c.contact_email,
                               c.rating, c.reviews_count,
                               GROUP_CONCAT(DISTINCT v.nom ORDER BY v.nom SEPARATOR ", ") AS cities
            FROM companies c
                        LEFT JOIN villes v ON v.company_id = c.id AND v.is_active = 1
                        WHERE c.is_active = 1
                        GROUP BY c.id, c.name, c.logo_url, c.contact_phone, c.contact_email,
                                 c.rating, c.reviews_count
            ORDER BY c.rating DESC, c.reviews_count DESC, c.name ASC
        ');

        return $statement ? $statement->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // ==============================================

    public function getDashboardStats(int $companyId, ?int $cityId = null, ?string $cityName = null): array
    {
        $today = date('Y-m-d');
        $todayStart = date('Y-m-d 00:00:00');

        try {
            $tripsSql = "
                SELECT
                    COUNT(*) AS trips_total,
                    SUM(CASE WHEN status = 'publie' AND departure_date >= :trips_date_from THEN 1 ELSE 0 END) AS trips_published,
                    SUM(CASE WHEN status = 'publie' AND departure_date >= :trips_date_from AND available_seats > 0 THEN available_seats ELSE 0 END) AS available_seats
                FROM trips t
                WHERE t.company_id = :company_id
            ";
            $tripsParams = [
                ':company_id' => $companyId,
                ':trips_date_from' => $today,
            ];
            if ($cityId !== null) {
                $tripsSql .= " AND EXISTS (
                    SELECT 1 FROM stations s
                    WHERE s.id = t.departure_station_id
                      AND (s.id_ville = :id_ville OR LOWER(TRIM(s.city)) = LOWER(TRIM(:city_name)))
                )";
                $tripsParams[':id_ville'] = $cityId;
                if ($cityName !== null) $tripsParams[':city_name'] = $cityName;
            }
            $tripsStmt = $this->pdo->prepare($tripsSql);
            $tripsStmt->execute($tripsParams);
            $tripStats = $tripsStmt->fetch(PDO::FETCH_ASSOC) ?: ['trips_total' => 0, 'trips_published' => 0, 'available_seats' => 0];

            $reservationsSql = "
                SELECT COUNT(*) AS reservations_today
                FROM bookings b
                INNER JOIN trips t ON t.id = b.trip_id
                WHERE t.company_id = :company_id
                  AND b.created_at >= :today_start
            ";
            $reservationsParams = ['company_id' => $companyId, ':today_start' => $todayStart];
            if ($cityId !== null) {
                $reservationsSql .= " AND EXISTS (
                    SELECT 1 FROM stations s
                    WHERE s.id = t.departure_station_id
                        AND (s.id_ville = :id_ville OR LOWER(TRIM(s.city)) = LOWER(TRIM(:city_name)))
                )";
                $reservationsParams[':id_ville'] = $cityId;
                    if ($cityName !== null) $reservationsParams[':city_name'] = $cityName;
            }
            $reservationsStmt = $this->pdo->prepare($reservationsSql);
            $reservationsStmt->execute($reservationsParams);
            $reservationStats = $reservationsStmt->fetch(PDO::FETCH_ASSOC) ?: ['reservations_today' => 0];

            $reviewSql = "
                SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS reviews_count
                FROM reviews
                WHERE company_id = :company_id
            ";
            $reviewStmt = $this->pdo->prepare($reviewSql);
            $reviewStmt->execute([':company_id' => $companyId]);
            $reviewStats = $reviewStmt->fetch(PDO::FETCH_ASSOC) ?: ['avg_rating' => 0, 'reviews_count' => 0];

            $revenueSql = "SELECT COALESCE(SUM(p.amount), 0)
                 FROM payments p
                 INNER JOIN bookings b ON b.id = p.booking_id
                 INNER JOIN trips t ON t.id = b.trip_id
                 WHERE t.company_id = :company_id AND p.status = 'success'";
            $revenueParams = [':company_id' => $companyId];
            if ($cityId !== null) {
                $revenueSql .= " AND EXISTS (
                    SELECT 1 FROM stations s
                    WHERE s.id = t.departure_station_id
                        AND (s.id_ville = :id_ville OR LOWER(TRIM(s.city)) = LOWER(TRIM(:city_name)))
                )";
                $revenueParams[':id_ville'] = $cityId;
                    if ($cityName !== null) $revenueParams[':city_name'] = $cityName;
            }
            $revenueStmt = $this->pdo->prepare($revenueSql);
            $revenueStmt->execute($revenueParams);
            $grossRevenue = (float) $revenueStmt->fetchColumn();

            $trendSql = "SELECT DATE(COALESCE(p.paid_at, p.created_at)) AS activity_date, SUM(p.amount) AS revenue
                 FROM payments p
                 INNER JOIN bookings b ON b.id = p.booking_id
                 INNER JOIN trips t ON t.id = b.trip_id
                 WHERE t.company_id = :company_id AND p.status = 'success'
                   AND DATE(COALESCE(p.paid_at, p.created_at)) >= DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY)";
            $trendParams = [':company_id' => $companyId];
            if ($cityId !== null) {
                $trendSql .= " AND EXISTS (
                    SELECT 1 FROM stations s
                    WHERE s.id = t.departure_station_id
                        AND (s.id_ville = :id_ville OR LOWER(TRIM(s.city)) = LOWER(TRIM(:city_name)))
                )";
                $trendParams[':id_ville'] = $cityId;
                    if ($cityName !== null) $trendParams[':city_name'] = $cityName;
            }
            $trendSql .= " GROUP BY DATE(COALESCE(p.paid_at, p.created_at)) ORDER BY activity_date";
            $trendStmt = $this->pdo->prepare($trendSql);
            $trendStmt->execute($trendParams);
            $revenueByDay = $trendStmt->fetchAll(PDO::FETCH_ASSOC);

            $destinationsSql = "SELECT CONCAT(ds.city, ' → ', da.city) AS route,
                        COUNT(DISTINCT b.id) AS tickets,
                        COUNT(DISTINCT t.id) AS trips
                 FROM trips t
                 INNER JOIN stations ds ON ds.id = t.departure_station_id
                 INNER JOIN stations da ON da.id = t.arrival_station_id
                 LEFT JOIN bookings b ON b.trip_id = t.id AND b.status <> 'cancelled'
                 WHERE t.company_id = :company_id";
            $destinationsParams = [':company_id' => $companyId];
            if ($cityId !== null) {
                $destinationsSql .= " AND (ds.id_ville = :id_ville OR LOWER(TRIM(ds.city)) = LOWER(TRIM(:city_name)))";
                $destinationsParams[':id_ville'] = $cityId;
                if ($cityName !== null) $destinationsParams[':city_name'] = $cityName;
            }
            $destinationsSql .= " GROUP BY ds.city, da.city ORDER BY tickets DESC, trips DESC LIMIT 5";
            $destinationsStmt = $this->pdo->prepare($destinationsSql);
            $destinationsStmt->execute($destinationsParams);
            $topDestinations = $destinationsStmt->fetchAll(PDO::FETCH_ASSOC);

            $monthlyTicketsSql = "SELECT COUNT(DISTINCT tk.id)
                FROM tickets tk
                INNER JOIN bookings b ON b.id = tk.booking_id
                INNER JOIN payments p ON p.booking_id = b.id AND p.status = 'success'
                INNER JOIN trips t ON t.id = b.trip_id
                WHERE t.company_id = :company_id
                                    AND b.status <> 'cancelled' AND tk.status <> 'annule'
                  AND COALESCE(p.paid_at, p.created_at) >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
                  AND COALESCE(p.paid_at, p.created_at) < DATE_ADD(DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'), INTERVAL 1 MONTH)";
            $monthlyTicketsParams = [':company_id' => $companyId];
            if ($cityId !== null) {
                $monthlyTicketsSql .= " AND EXISTS (
                    SELECT 1 FROM stations s
                    WHERE s.id = t.departure_station_id
                      AND (s.id_ville = :id_ville OR LOWER(TRIM(s.city)) = LOWER(TRIM(:city_name)))
                )";
                $monthlyTicketsParams[':id_ville'] = $cityId;
                if ($cityName !== null) $monthlyTicketsParams[':city_name'] = $cityName;
            }
            $monthlyTicketsStmt = $this->pdo->prepare($monthlyTicketsSql);
            $monthlyTicketsStmt->execute($monthlyTicketsParams);
            $ticketsSoldThisMonth = (int) $monthlyTicketsStmt->fetchColumn();
        } catch (Throwable $exception) {
            error_log('Dashboard stats error: ' . $exception->getMessage());
            return [
                'trips_published' => 0,
                'reservations_today' => 0,
                'tickets_sold_this_month' => 0,
                'available_seats' => 0,
                'avg_rating' => 0.0,
                'reviews_count' => 0,
                'gross_revenue' => 0.0,
                'revenue_by_day' => [],
                'top_destinations' => [],
            ];
        }

        return [
            'trips_published' => (int) ($tripStats['trips_published'] ?? 0),
            'reservations_today' => (int) ($reservationStats['reservations_today'] ?? 0),
            'tickets_sold_this_month' => $ticketsSoldThisMonth,
            'available_seats' => (int) ($tripStats['available_seats'] ?? 0),
            'avg_rating' => round((float) ($reviewStats['avg_rating'] ?? 0), 1),
            'reviews_count' => (int) ($reviewStats['reviews_count'] ?? 0),
            'gross_revenue' => $grossRevenue,
            'revenue_by_day' => $revenueByDay,
            'top_destinations' => $topDestinations,
        ];
    }

    public function getTrips(int $companyId, ?int $cityId = null, ?string $cityName = null): array
    {
        $sql = 'SELECT t.id, t.departure_date, t.departure_time, t.arrival_date,
                    t.arrival_time, t.price, t.available_seats, t.status,
                    s1.name AS departure_station, s2.name AS arrival_station, 
                    b.label AS bus_label, b.registration_number
             FROM trips t
             INNER JOIN stations s1 ON s1.id = t.departure_station_id
             INNER JOIN stations s2 ON s2.id = t.arrival_station_id
             LEFT JOIN buses b ON b.id = t.bus_id
             WHERE t.company_id = :company_id';
        $params = [':company_id' => $companyId];

        if ($cityId !== null && $cityName !== null) {
            $sql .= ' AND (s1.id_ville = :id_ville OR LOWER(TRIM(s1.city)) = LOWER(TRIM(:city_name)))';
            $params[':id_ville'] = $cityId;
            $params[':city_name'] = $cityName;
        } elseif ($cityId !== null) {
            $sql .= ' AND s1.id_ville = :id_ville';
            $params[':id_ville'] = $cityId;
        }

        $sql .= ' ORDER BY t.departure_date DESC, t.departure_time DESC';

        return $this->getResources($sql, $params);
    }

    public function getTickets(int $companyId, ?int $cityId = null): array
    {
        $sql = "SELECT b.id, b.reservation_code, b.passenger_name, b.passenger_phone,
                    b.seat_number, b.total_price, b.status AS booking_status,
                    t.departure_date, t.departure_time,
                    CONCAT(ds.city, ' → ', da.city) AS route,
                    tk.status AS ticket_status, p.status AS payment_status,
                    p.payment_method, COALESCE(p.paid_at, p.created_at) AS sale_at
             FROM bookings b
             INNER JOIN trips t ON t.id = b.trip_id
             INNER JOIN stations ds ON ds.id = t.departure_station_id
             INNER JOIN stations da ON da.id = t.arrival_station_id
             LEFT JOIN tickets tk ON tk.booking_id = b.id
             LEFT JOIN payments p ON p.id = (
                 SELECT p2.id FROM payments p2
                 WHERE p2.booking_id = b.id
                 ORDER BY p2.created_at DESC, p2.id DESC
                 LIMIT 1
             )
             WHERE t.company_id = :company_id";
        $params = [':company_id' => $companyId];

        if ($cityId !== null) {
            $sql .= ' AND ds.id_ville = :id_ville';
            $params[':id_ville'] = $cityId;
        }

        $sql .= " ORDER BY t.departure_date DESC, t.departure_time DESC, b.created_at DESC LIMIT 500";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getSales(int $companyId, array $filters = [], ?int $cityId = null): array
    {
        $params = [':company_id' => $companyId];
        $conditions = [
            't.company_id = :company_id',
            "b.status <> 'cancelled'",
            "COALESCE(p.status, '') <> 'refunded'",
        ];
        $hasSuccessfulPayment = "EXISTS (
            SELECT 1 FROM payments ps
            WHERE ps.booking_id = b.id AND ps.status = 'success'
        )";
        $conditions[] = "({$hasSuccessfulPayment} OR (p.status = 'failed' AND NOT {$hasSuccessfulPayment}))";

        if (($filters['status'] ?? 'all') === 'paid') {
            $conditions[] = $hasSuccessfulPayment;
        } elseif (($filters['status'] ?? 'all') === 'rejected') {
            $conditions[] = "p.status = 'failed' AND NOT {$hasSuccessfulPayment}";
        }

        $saleDate = "CASE WHEN {$hasSuccessfulPayment} THEN (
            SELECT COALESCE(ps.paid_at, ps.created_at)
            FROM payments ps
            WHERE ps.booking_id = b.id AND ps.status = 'success'
            ORDER BY COALESCE(ps.paid_at, ps.created_at) DESC, ps.id DESC
            LIMIT 1
        ) ELSE p.created_at END";
        if (!empty($filters['from'])) {
            $conditions[] = "DATE({$saleDate}) >= :date_from";
            $params[':date_from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $conditions[] = "DATE({$saleDate}) <= :date_to";
            $params[':date_to'] = $filters['to'];
        }
        if (!empty($filters['trip_id'])) {
            $conditions[] = 't.id = :trip_id';
            $params[':trip_id'] = (int) $filters['trip_id'];
        }
        if (!empty($filters['station_id'])) {
            $conditions[] = '(ds.id = :departure_station_id OR da.id = :arrival_station_id)';
            $params[':departure_station_id'] = (int) $filters['station_id'];
            $params[':arrival_station_id'] = (int) $filters['station_id'];
        }
        if ($cityId !== null) {
            $conditions[] = 'ds.id_ville = :city_id';
            $params[':city_id'] = $cityId;
        }

        $fromSql = '
            FROM bookings b
            INNER JOIN trips t ON t.id = b.trip_id
            INNER JOIN stations ds ON ds.id = t.departure_station_id
            INNER JOIN stations da ON da.id = t.arrival_station_id
            LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2
                WHERE p2.booking_id = b.id
                ORDER BY p2.created_at DESC, p2.id DESC
                LIMIT 1
            )
            LEFT JOIN tickets tk ON tk.booking_id = b.id
        ';
        $whereSql = ' WHERE ' . implode(' AND ', $conditions);

        $countStatement = $this->pdo->prepare('SELECT COUNT(*) ' . $fromSql . $whereSql);
        $countStatement->execute($params);
        $total = (int) $countStatement->fetchColumn();

        $paidConditions = $conditions;
        $paidConditions[] = $hasSuccessfulPayment;
        $paidWhereSql = ' WHERE ' . implode(' AND ', $paidConditions);
        $paidRowsSql = "SELECT DISTINCT b.id, b.total_price, {$saleDate} AS sale_at
            {$fromSql}{$paidWhereSql}
            ";
        $summaryStatement = $this->pdo->prepare(
            "SELECT COUNT(*) AS paid_count, COALESCE(SUM(paid_rows.total_price), 0) AS paid_amount
             FROM ({$paidRowsSql}) paid_rows"
        );
        $summaryStatement->execute($params);
        $paidSummary = $summaryStatement->fetch(PDO::FETCH_ASSOC) ?: ['paid_count' => 0, 'paid_amount' => 0];

        $dailyStatement = $this->pdo->prepare(
            "SELECT DATE(paid_rows.sale_at) AS activity_date, SUM(paid_rows.total_price) AS revenue
             FROM ({$paidRowsSql}) paid_rows
             GROUP BY DATE(paid_rows.sale_at)
             ORDER BY activity_date"
        );
        $dailyStatement->execute($params);
        $revenueByDay = $dailyStatement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $limit = max(1, min(100, (int) ($filters['limit'] ?? 25)));
        $offset = max(0, (int) ($filters['offset'] ?? 0));
        $saleRows = $this->pdo->prepare("SELECT b.id, b.reservation_code, b.passenger_name,
                b.passenger_phone, b.seat_number, b.total_price, b.status AS booking_status,
                t.id AS trip_id, t.departure_date, t.departure_time, t.arrival_date, t.arrival_time,
                CONCAT(ds.city, ' → ', da.city) AS route,
                ds.id AS departure_station_id, ds.name AS departure_station,
                ds.city AS departure_city, ds.latitude AS departure_latitude,
                ds.longitude AS departure_longitude,
                da.id AS arrival_station_id, da.name AS arrival_station,
                da.city AS arrival_city, da.latitude AS arrival_latitude,
                da.longitude AS arrival_longitude,
                tk.status AS ticket_status, p.status AS payment_status,
                p.payment_method, p.transaction_id,
                CASE WHEN {$hasSuccessfulPayment} THEN 'paid' ELSE 'rejected' END AS sale_status,
                {$saleDate} AS sale_at
            {$fromSql}{$whereSql}
            ORDER BY {$saleDate} DESC, b.id DESC
            LIMIT {$limit} OFFSET {$offset}");
        $saleRows->execute($params);

        $mapRows = $this->pdo->prepare("SELECT t.id AS trip_id,
                ds.id AS departure_station_id, ds.name AS departure_station,
                ds.city AS departure_city, ds.latitude AS departure_latitude,
                ds.longitude AS departure_longitude,
                da.id AS arrival_station_id, da.name AS arrival_station,
                da.city AS arrival_city, da.latitude AS arrival_latitude,
                da.longitude AS arrival_longitude,
                COUNT(*) AS sale_count,
                SUM(CASE WHEN {$hasSuccessfulPayment} THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN NOT {$hasSuccessfulPayment} THEN 1 ELSE 0 END) AS rejected_count,
                SUM(CASE WHEN {$hasSuccessfulPayment} THEN b.total_price ELSE 0 END) AS paid_amount,
                SUM(CASE WHEN NOT {$hasSuccessfulPayment} THEN b.total_price ELSE 0 END) AS rejected_amount
            {$fromSql}{$whereSql}
            GROUP BY t.id, ds.id, ds.name, ds.city, ds.latitude, ds.longitude,
                da.id, da.name, da.city, da.latitude, da.longitude
            ORDER BY sale_count DESC");
        $mapRows->execute($params);

        return [
            'data' => $saleRows->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'map_routes' => $mapRows->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'paid_count' => (int) $paidSummary['paid_count'],
            'paid_amount' => (float) $paidSummary['paid_amount'],
            'revenue_by_day' => $revenueByDay,
        ];
    }

    public function createTrip(int $companyId, array $input): int
    {
        $statement = $this->pdo->prepare(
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
        $statement->execute([
            ':company_id' => $companyId,
            ':bus_id' => $input['bus_id'] ?: null,
            ':departure_station_id' => $input['departure_station_id'],
            ':arrival_station_id' => $input['arrival_station_id'],
            ':departure_date' => $input['departure_date'],
            ':departure_time' => $input['departure_time'],
            ':arrival_date' => $input['arrival_date'],
            ':arrival_time' => $input['arrival_time'],
            ':price' => $input['price'],
            ':available_seats' => $input['available_seats'],
            ':status' => $input['status'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Met à jour un trajet existant
     */
    public function updateTrip(int $companyId, int $tripId, array $input): bool
    {
        // Vérifier que le trajet appartient bien à la compagnie
        $check = $this->pdo->prepare(
            'SELECT id FROM trips WHERE id = :id AND company_id = :company_id LIMIT 1'
        );
        $check->execute([':id' => $tripId, ':company_id' => $companyId]);
        if (!$check->fetch()) {
            return false;
        }

        $statement = $this->pdo->prepare(
            'UPDATE trips SET
                bus_id = :bus_id,
                departure_station_id = :departure_station_id,
                arrival_station_id = :arrival_station_id,
                departure_date = :departure_date,
                departure_time = :departure_time,
                arrival_date = :arrival_date,
                arrival_time = :arrival_time,
                price = :price,
                available_seats = :available_seats,
                status = :status
             WHERE id = :id AND company_id = :company_id'
        );

        return $statement->execute([
            ':bus_id' => $input['bus_id'] ?: null,
            ':departure_station_id' => $input['departure_station_id'],
            ':arrival_station_id' => $input['arrival_station_id'],
            ':departure_date' => $input['departure_date'],
            ':departure_time' => $input['departure_time'],
            ':arrival_date' => $input['arrival_date'],
            ':arrival_time' => $input['arrival_time'],
            ':price' => $input['price'],
            ':available_seats' => $input['available_seats'],
            ':status' => $input['status'],
            ':id' => $tripId,
            ':company_id' => $companyId,
        ]);
    }

    /**
     * Supprime (annule) un trajet
     */
    public function deleteTrip(int $companyId, int $tripId): bool
    {
        // Vérifier que le trajet appartient bien à la compagnie
        $check = $this->pdo->prepare(
            'SELECT id FROM trips WHERE id = :id AND company_id = :company_id LIMIT 1'
        );
        $check->execute([':id' => $tripId, ':company_id' => $companyId]);
        if (!$check->fetch()) {
            return false;
        }

        // On annule le trajet (changement de statut) plutôt que de le supprimer
        $statement = $this->pdo->prepare(
            'UPDATE trips SET status = "annule" WHERE id = :id AND company_id = :company_id'
        );

        return $statement->execute([
            ':id' => $tripId,
            ':company_id' => $companyId,
        ]);
    }

    /**
     * Méthode utilitaire pour exécuter une requête SQL et retourner les résultats
     */
    private function getResources(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère les agents associés à une compagnie
     */
    public function getAgents(int $companyId): array
    {
        $statement = $this->pdo->prepare('
            SELECT u.id, u.first_name, u.last_name, u.email, cu.role
            FROM users u
            INNER JOIN company_users cu ON u.id = cu.user_id
            WHERE cu.company_id = :company_id
            ORDER BY u.first_name, u.last_name
        ');
        $statement->execute([':company_id' => $companyId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée une gare pour une compagnie.
     */
    public function createStation(int $companyId, array $input): int
    {
        $city = CityName::canonicalize((string) ($input['city'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        if ($city === '' || $name === '') {
            throw new InvalidArgumentException('La ville et le nom de la gare sont obligatoires.');
        }

        $latitude = $input['latitude'] ?? null;
        $longitude = $input['longitude'] ?? null;
        if ($latitude === '' || $latitude === null) $latitude = null;
        if ($longitude === '' || $longitude === null) $longitude = null;
        if (($latitude === null) !== ($longitude === null)) {
            throw new InvalidArgumentException('La latitude et la longitude doivent être renseignées ensemble.');
        }
        if ($latitude !== null) {
            $latitude = filter_var($latitude, FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($longitude, FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $latitude < -90 || $latitude > 90
                || $longitude === false || $longitude < -180 || $longitude > 180) {
                throw new InvalidArgumentException('Les coordonnées GPS ne sont pas valides.');
            }
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO stations (company_id, city, name, id_ville, quartier, address, latitude, longitude, is_active)
             VALUES (:company_id, :city, :name, :id_ville, :quartier, :address, :latitude, :longitude, 1)'
        );

        $statement->execute([
            ':company_id' => $companyId,
            ':city' => $city,
            ':name' => $name,
            ':id_ville' => $input['id_ville'] ?? null,
            ':quartier' => trim((string) ($input['quartier'] ?? '')) ?: null,
            ':address' => trim((string) ($input['address'] ?? '')),
            ':latitude' => $latitude,
            ':longitude' => $longitude,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Récupère les gares/stations associées à une compagnie
     */
    public function getStations(int $companyId, ?int $cityId = null, ?string $cityName = null): array
    {
        $sql = '
            SELECT id, city, name, quartier, address, latitude, longitude, id_ville, is_active
            FROM stations
            WHERE company_id = :company_id
        ';
        $params = [':company_id' => $companyId];

        if ($cityId !== null && $cityName !== null) {
            $sql .= ' AND (id_ville = :id_ville OR LOWER(TRIM(city)) = LOWER(TRIM(:city_name)))';
            $params[':id_ville'] = $cityId;
            $params[':city_name'] = $cityName;
        } elseif ($cityId !== null) {
            $sql .= ' AND id_ville = :id_ville';
            $params[':id_ville'] = $cityId;
        }

        $sql .= ' ORDER BY city, name';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée un car pour une compagnie.
     */
    public function createBus(int $companyId, array $input): int
    {
        $registrationNumber = trim((string) ($input['registration_number'] ?? ''));
        $label = trim((string) ($input['label'] ?? ''));
        $busType = trim((string) ($input['bus_type'] ?? 'Ordinaire'));
        $totalSeats = (int) ($input['total_seats'] ?? 40);
        $goldSeats = (int) ($input['gold_seats'] ?? 0);
        $silverSeats = (int) ($input['silver_seats'] ?? 0);

        if ($registrationNumber === '') {
            throw new InvalidArgumentException('L’immatriculation du car est obligatoire.');
        }

        if (!in_array($busType, ['Ordinaire', 'VIP', 'Premium', 'Classique', 'Climatisé'], true)) {
            throw new InvalidArgumentException('Type de car invalide.');
        }

        if ($busType === 'Premium') {
            if ($goldSeats < 1 || $silverSeats < 1 || $goldSeats + $silverSeats > 100) {
                throw new InvalidArgumentException('Indique le nombre de places Gold et Silver (100 places maximum au total).');
            }
            $totalSeats = $goldSeats + $silverSeats;
        } elseif ($totalSeats <= 0 || $totalSeats > 100) {
            throw new InvalidArgumentException('Le nombre de sièges doit être compris entre 1 et 100.');
        } elseif ($goldSeats !== 0 || $silverSeats !== 0) {
            throw new InvalidArgumentException('Les places Gold et Silver sont réservées aux cars Premium.');
        }

        $allowedFeatures = ['WiFi à bord', 'Prises USB', 'Sièges inclinables', 'Eau offerte', 'Toilettes', 'Bagages inclus'];
        $features = json_decode((string) ($input['bus_features'] ?? '[]'), true);
        if (!is_array($features) || array_diff($features, $allowedFeatures)) {
            throw new InvalidArgumentException('Un équipement sélectionné est invalide.');
        }
        $features = array_values(array_unique($features));

        $this->pdo->beginTransaction();
        try {
            $company = $this->pdo->prepare('SELECT max_buses FROM companies WHERE id = :company_id FOR UPDATE');
            $company->execute([':company_id' => $companyId]);
            $maxBuses = $company->fetchColumn();
            if ($maxBuses === false) {
                throw new DomainException('Compagnie introuvable.');
            }
            $usage = $this->pdo->prepare('SELECT COUNT(*) FROM buses WHERE company_id = :company_id AND is_active = 1');
            $usage->execute([':company_id' => $companyId]);
            $activeBuses = (int) $usage->fetchColumn();
            if ((int) $maxBuses <= $activeBuses) {
                throw new DomainException((int) $maxBuses === 0
                    ? 'Le propriétaire doit définir le nombre maximal de cars avant tout ajout.'
                    : 'La flotte a atteint sa limite. Demande au propriétaire d’augmenter le nombre de cars autorisés.');
            }

            $statement = $this->pdo->prepare(
                'INSERT INTO buses (company_id, registration_number, label, bus_type, bus_features, total_seats, gold_seats, silver_seats, photo_url, is_active)
                 VALUES (:company_id, :registration_number, :label, :bus_type, :bus_features, :total_seats, :gold_seats, :silver_seats, :photo_url, 1)'
            );

            $statement->execute([
                ':company_id' => $companyId,
                ':registration_number' => $registrationNumber,
                ':label' => $label,
                ':bus_type' => $busType,
                ':bus_features' => json_encode($features, JSON_UNESCAPED_UNICODE),
                ':total_seats' => $totalSeats,
                ':gold_seats' => $busType === 'Premium' ? $goldSeats : 0,
                ':silver_seats' => $busType === 'Premium' ? $silverSeats : 0,
                ':photo_url' => $input['photo_url'] ?? null,
            ]);

            $busId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $busId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updateBus(int $companyId, int $busId, array $input): bool
    {
        $check = $this->pdo->prepare('SELECT id FROM buses WHERE id = :id AND company_id = :company_id LIMIT 1');
        $check->execute([':id' => $busId, ':company_id' => $companyId]);
        if (!$check->fetch()) {
            return false;
        }

        $registrationNumber = trim((string) ($input['registration_number'] ?? ''));
        $label = trim((string) ($input['label'] ?? ''));
        $busType = trim((string) ($input['bus_type'] ?? 'Ordinaire'));
        $totalSeats = (int) ($input['total_seats'] ?? 0);
        $goldSeats = (int) ($input['gold_seats'] ?? 0);
        $silverSeats = (int) ($input['silver_seats'] ?? 0);

        if ($registrationNumber === '') {
            throw new InvalidArgumentException('L’immatriculation du car est obligatoire.');
        }

        if (!in_array($busType, ['Ordinaire', 'VIP', 'Premium', 'Classique', 'Climatisé'], true)) {
            throw new InvalidArgumentException('Type de car invalide.');
        }

        if ($busType === 'Premium') {
            if ($goldSeats < 1 || $silverSeats < 1 || $goldSeats + $silverSeats > 100) {
                throw new InvalidArgumentException('Indique le nombre de places Gold et Silver (100 places maximum au total).');
            }
            $totalSeats = $goldSeats + $silverSeats;
        } elseif ($totalSeats <= 0 || $totalSeats > 100) {
            throw new InvalidArgumentException('Le nombre de sièges doit être compris entre 1 et 100.');
        } elseif ($goldSeats !== 0 || $silverSeats !== 0) {
            throw new InvalidArgumentException('Les places Gold et Silver sont réservées aux cars Premium.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE buses SET registration_number = :registration_number, label = :label, bus_type = :bus_type, total_seats = :total_seats,
                 gold_seats = :gold_seats, silver_seats = :silver_seats
             WHERE id = :id AND company_id = :company_id'
        );

        return $statement->execute([
            ':registration_number' => $registrationNumber,
            ':label' => $label,
            ':bus_type' => $busType,
            ':total_seats' => $totalSeats,
            ':gold_seats' => $busType === 'Premium' ? $goldSeats : 0,
            ':silver_seats' => $busType === 'Premium' ? $silverSeats : 0,
            ':id' => $busId,
            ':company_id' => $companyId,
        ]);
    }

    public function deactivateBus(int $companyId, int $busId): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE buses SET is_active = 0 WHERE id = :id AND company_id = :company_id'
        );

        return $statement->execute([
            ':id' => $busId,
            ':company_id' => $companyId,
        ]);
    }

    /**
     * Récupère les autobus/cars associés à une compagnie
     */
    public function getBuses(int $companyId): array
    {
        $statement = $this->pdo->prepare('
            SELECT id, registration_number, label, bus_type, bus_features, total_seats, gold_seats, silver_seats, photo_url, is_active, created_at
            FROM buses
            WHERE company_id = :company_id
            ORDER BY registration_number
        ');
        $statement->execute([':company_id' => $companyId]);
        $buses = $statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($buses as &$bus) {
            $bus['bus_features'] = json_decode((string) ($bus['bus_features'] ?? '[]'), true) ?: [];
        }
        unset($bus);
        return $buses;
    }

    public function getStationsForCompany(int $companyId): array
    {
        $statement = $this->pdo->prepare('
            SELECT id, city, name, quartier, address, latitude, longitude, is_active
            FROM stations
            WHERE company_id = :company_id AND is_active = 1
            ORDER BY city ASC, name ASC
        ');

        $statement->execute([':company_id' => $companyId]);
        
        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
