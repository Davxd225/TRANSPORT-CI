<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode HTTP non autorisée.']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody, true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Données invalides.']);
        exit;
    }

    // Authentifier l'utilisateur
    $user = requireAuth(['client']);

    $tripId = (int)($data['trip_id'] ?? 0);
    $seatNumber = trim($data['seat_number'] ?? '');
    $passengerName = trim($data['passenger_name'] ?? '');
    $passengerPhone = trim($data['passenger_phone'] ?? '');

    if ($tripId === 0 || $seatNumber === '' || $passengerName === '' || $passengerPhone === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
        exit;
    }

    // Vérifier que le trajet existe et a des places disponibles
    $stmt = $pdo->prepare("
        SELECT t.*, b.company_id
        FROM trips t
        INNER JOIN buses b ON t.bus_id = b.id
        WHERE t.id = ? AND t.status = 'publie' AND t.available_seats > 0
    ");
    $stmt->execute([$tripId]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$trip) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trajet non disponible.']);
        exit;
    }

    // Vérifier que le siège n'est pas déjà réservé
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM bookings
        WHERE trip_id = ? AND seat_number = ? AND status IN ('pending', 'confirmed', 'paid')
    ");
    $stmt->execute([$tripId, $seatNumber]);
    $seatTaken = $stmt->fetch()['count'] > 0;

    if ($seatTaken) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Ce siège est déjà réservé.']);
        exit;
    }

    // Générer un code de réservation unique
    $reservationCode = 'RES-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);

    // Créer la réservation
    $stmt = $pdo->prepare("
        INSERT INTO bookings (
            client_id, trip_id, seat_number, passenger_name, passenger_phone,
            reservation_code, total_price, status, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
    ");
    $stmt->execute([
        $user['id'],
        $tripId,
        $seatNumber,
        $passengerName,
        $passengerPhone,
        $reservationCode,
        $trip['price']
    ]);

    $bookingId = (int)$pdo->lastInsertId();

    // Réduire le nombre de places disponibles
    $stmt = $pdo->prepare("
        UPDATE trips
        SET available_seats = available_seats - 1
        WHERE id = ?
    ");
    $stmt->execute([$tripId]);

    echo json_encode([
        'success' => true,
        'message' => 'Réservation créée avec succès.',
        'booking' => [
            'id' => $bookingId,
            'reservation_code' => $reservationCode,
            'trip_id' => $tripId,
            'seat_number' => $seatNumber,
            'passenger_name' => $passengerName,
            'passenger_phone' => $passengerPhone,
            'total_price' => (float)$trip['price'],
            'status' => 'pending'
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    error_log('Erreur book_trip.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
} catch (Throwable $e) {
    error_log('Erreur inattendue book_trip.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
}
