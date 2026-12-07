<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';

class BookingController
{
    private Booking $bookingModel;

    public function __construct()
    {
        $this->bookingModel = new Booking();
    }

    public function createBooking(array $user): void
    {
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input) || ($input['payment_method'] ?? null) !== 'cash') {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'Seul le paiement en espèces au guichet est disponible.',
            ]);
        }

        $tripId = filter_var($input['trip_id'] ?? null, FILTER_VALIDATE_INT);
        $seatNumber = trim((string) ($input['seat_number'] ?? ''));
        $passengerName = trim((string) ($input['passenger_name'] ?? ''));
        $passengerPhone = trim((string) ($input['passenger_phone'] ?? ''));
        if (
            $tripId === false || $tripId <= 0
            || $seatNumber === ''
            || $passengerName === ''
            || $passengerPhone === ''
        ) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'Le trajet, le siège, le nom et le téléphone du passager sont obligatoires.',
            ]);
        }

        $integerFields = [
            'departure_station_id',
            'arrival_station_id',
            'return_trip_id',
            'return_departure_station_id',
            'return_arrival_station_id',
        ];
        foreach ($integerFields as $field) {
            if (!isset($input[$field]) || $input[$field] === '') {
                continue;
            }
            $value = filter_var($input[$field], FILTER_VALIDATE_INT);
            if ($value === false || $value <= 0) {
                $this->jsonResponse(422, [
                    'success' => false,
                    'message' => 'Les identifiants de trajet ou de gare sont invalides.',
                ]);
            }
        }
        $optionalInteger = static function (array $source, string $key): ?int {
            if (!isset($source[$key]) || $source[$key] === '') {
                return null;
            }
            return (int) $source[$key];
        };
        $returnTripId = $optionalInteger($input, 'return_trip_id');
        $extraLuggage = filter_var($input['extra_luggage'] ?? 0, FILTER_VALIDATE_INT);
        if ($extraLuggage === false || $extraLuggage < 0 || $extraLuggage > 5) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'Le nombre de bagages supplémentaires est invalide.',
            ]);
        }

        $result = $this->bookingModel->createBooking(
            $tripId,
            $seatNumber,
            $passengerName,
            $passengerPhone,
            (int) $user['id'],
            $optionalInteger($input, 'departure_station_id'),
            $optionalInteger($input, 'arrival_station_id'),
            $returnTripId,
            isset($input['return_seat_number']) ? trim((string) $input['return_seat_number']) : null,
            $optionalInteger($input, 'return_departure_station_id'),
            $optionalInteger($input, 'return_arrival_station_id'),
            $extraLuggage
        );

        if (isset($result['error'])) {
            $this->jsonResponse(422, ['success' => false, 'message' => $result['error']]);
        }

        $this->jsonResponse(201, ['success' => true, 'data' => $result]);
    }

    public function getMyBookings(array $user): void
    {
        $data = $this->bookingModel->getByClient((int) $user['id']);
        $this->jsonResponse(200, ['success' => true, 'data' => $data]);
    }

    public function cancelBooking(array $user, int $bookingId): void
    {
        $result = $this->bookingModel->cancelBooking($bookingId, (int) $user['id']);

        if (!$result['success']) {
            $this->jsonResponse(400, ['success' => false, 'message' => $result['message']]);
            return;
        }

        $activity = $result['activity'] ?? null;
        unset($result['activity']);
        if ($activity) {
            try {
                (new CompanyActivityLog())->record(
                    (int) $activity['company_id'],
                    $user,
                    'booking.cancelled',
                    "Réservation #{$bookingId} annulée pour {$activity['departure_city']} → {$activity['arrival_city']}.",
                    'booking',
                    (string) $bookingId,
                    ['trip_id' => (int) $activity['trip_id']]
                );
            } catch (Throwable $exception) {
                error_log('Company activity log failed: ' . $exception->getMessage());
            }
        }

        $this->jsonResponse(200, ['success' => true, 'message' => $result['message']]);
    }

    private function jsonResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
