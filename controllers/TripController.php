<?php

require_once __DIR__ . '/../models/Trip.php';

class TripController {
    private $tripModel;

    public function __construct() {
        $this->tripModel = new Trip();
    }

    public function getTrips() {
        // Récupérer les paramètres de requête
        $from = isset($_GET['from']) ? $_GET['from'] : '';
        $to = isset($_GET['to']) ? $_GET['to'] : '';

        if (empty($from) || empty($to)) {
            $this->jsonResponse(400, [
                'error' => 'Les paramètres "from" et "to" sont obligatoires.'
            ]);
            return;
        }

        $trips = $this->tripModel->getTrips($from, $to);

        if (empty($trips)) {
            $this->jsonResponse(404, [
                'message' => 'Aucun trajet trouvé pour ces villes.'
            ]);
            return;
        }

        $this->jsonResponse(200, $trips);
    }

    public function getTrip($id) {
        $trip = $this->tripModel->getTripById($id);

        if (!$trip) {
            $this->jsonResponse(404, [
                'message' => 'Trajet introuvable.'
            ]);
            return;
        }

        $this->jsonResponse(200, $trip);
    }

    private function jsonResponse($statusCode, $data) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }
}