<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Trip.php';

class TripController
{
    private Trip $tripModel;

    public function __construct()
    {
        $this->tripModel = new Trip();
    }

    public function getTrips(): void
    {
        if (($_GET['upcoming'] ?? '') === '1') {
            $trips = $this->tripModel->getUpcomingTrips();
            $this->jsonResponse(200, ['success' => true, 'data' => $trips]);
            return;
        }

        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));
        $departureStationId = isset($_GET['departure_station_id']) && $_GET['departure_station_id'] !== '' ? (int) $_GET['departure_station_id'] : null;
        $arrivalStationId = isset($_GET['arrival_station_id']) && $_GET['arrival_station_id'] !== '' ? (int) $_GET['arrival_station_id'] : null;
        $companyId = isset($_GET['company_id']) && $_GET['company_id'] !== '' ? (int) $_GET['company_id'] : null;
        $date = trim((string) ($_GET['date'] ?? ''));
        if ($date !== '') {
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date
                || ($dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                $this->jsonResponse(400, ['success' => false, 'message' => 'La date de départ est invalide.']);
                return;
            }
        }
        $isPaginated = isset($_GET['page_size']) || isset($_GET['offset']);
        $pageSize = $isPaginated ? min(10, max(1, (int) ($_GET['page_size'] ?? 10))) : 50;
        $offset = $isPaginated ? max(0, (int) ($_GET['offset'] ?? 0)) : 0;
        if ($offset > 10000) {
            $this->jsonResponse(400, ['success' => false, 'message' => 'Le décalage de pagination est trop élevé.']);
            return;
        }
        $selectedCompanyId = isset($_GET['selected_company_id']) && $_GET['selected_company_id'] !== ''
            ? (int) $_GET['selected_company_id']
            : null;
        $departurePeriod = trim((string) ($_GET['departure_period'] ?? ''));
        $departurePeriod = $departurePeriod !== '' ? $departurePeriod : null;
        $sortBy = (string) ($_GET['sort_by'] ?? 'time');

        if ($from === '' || $to === '') {
            $this->jsonResponse(400, ['success' => false, 'message' => 'Les paramètres "from" et "to" sont obligatoires.']);
            return;
        }

        if (!in_array($departurePeriod, [null, 'morning', 'evening'], true) || !in_array($sortBy, ['time', 'price'], true)) {
            $this->jsonResponse(400, ['success' => false, 'message' => 'Les filtres de recherche sont invalides.']);
            return;
        }

        $trips = $this->tripModel->getTrips(
            $from,
            $to,
            $isPaginated ? $pageSize + 1 : $pageSize,
            $departureStationId,
            $arrivalStationId,
            $date !== '' ? $date : null,
            $companyId,
            $offset,
            $departurePeriod,
            $sortBy,
            $isPaginated,
            $selectedCompanyId
        );

        if ($trips === [] && !$isPaginated) {
            $this->jsonResponse(404, ['success' => false, 'message' => 'Aucun trajet trouvé pour ces villes.']);
            return;
        }

        if ($isPaginated) {
            $hasMore = count($trips) > $pageSize;
            $trips = array_slice($trips, 0, $pageSize);
            $this->jsonResponse(200, [
                'success' => true,
                'data' => $trips,
                'has_more' => $hasMore,
            ]);
            return;
        }

        $this->jsonResponse(200, ['success' => true, 'data' => $trips]);
    }

    public function getTrip(int $id): void
    {
        $trip = $this->tripModel->getTripById($id);

        if ($trip === null) {
            $this->jsonResponse(404, ['success' => false, 'message' => 'Trajet introuvable.']);
            return;
        }

        $this->jsonResponse(200, ['success' => true, 'data' => $trip]);
    }

    public function getSeatMap(int $id): void
    {
        $seats = $this->tripModel->getSeatMap($id);

        if ($seats === null) {
            $this->jsonResponse(404, ['success' => false, 'message' => 'Trajet introuvable.']);
            return;
        }
        if ($seats === []) {
            $this->jsonResponse(422, ['success' => false, 'message' => 'Aucun siège n’est configuré pour le car de ce trajet.']);
            return;
        }

        $this->jsonResponse(200, ['success' => true, 'data' => $seats]);
    }

    private function jsonResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}