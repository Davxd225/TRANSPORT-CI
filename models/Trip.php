<?php

require_once __DIR__ . '/../config/database.php';

class Trip {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Récupère les trajets selon les villes de départ et d'arrivée.
     */
    public function getTrips($departureCity, $arrivalCity) {
        $sql = "SELECT t.id, c.name AS company_name, t.departure_city, t.arrival_city,
                       t.departure_time, t.arrival_time, t.price, t.available_seats
                FROM trips t
                JOIN companies c ON t.company_id = c.id
                WHERE t.departure_city = :departure_city
                  AND t.arrival_city = :arrival_city
                ORDER BY t.departure_time ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':departure_city' => $departureCity,
            ':arrival_city' => $arrivalCity,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Récupère un trajet par son ID.
     */
    public function getTripById($id) {
        $sql = "SELECT t.id, c.name AS company_name, t.departure_city, t.arrival_city,
                       t.departure_time, t.arrival_time, t.price, t.total_seats, t.available_seats
                FROM trips t
                JOIN companies c ON t.company_id = c.id
                WHERE t.id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }
}