<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/auth.php';

// Déterminer la route
if (isset($_GET['url'])) {
    $route = rtrim($_GET['url'], '/');
} else {
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $route = str_replace($scriptName, '', $requestUri);
    $route = trim($route, '/');
}

if ($route === '') {
    $route = '/';
}

$segments = explode('/', $route);

// Router vers le bon contrôleur selon la route et la méthode HTTP
$method = $_SERVER['REQUEST_METHOD'];

switch (true) {
    case ($segments[0] === 'api' && isset($segments[1]) && $segments[1] === 'trips'):
        require_once __DIR__ . '/../controllers/TripController.php';
        $controller = new TripController();

        if ($method === 'GET' && count($segments) === 2) {
            // GET /api/trips?from=...&to=...
            $controller->getTrips();
        } elseif ($method === 'GET' && count($segments) === 3 && is_numeric($segments[2])) {
            // GET /api/trips/{id}
            $controller->getTrip((int)$segments[2]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Route non trouvée']);
        }
        break;

    case ($segments[0] === 'api' && isset($segments[1]) && $segments[1] === 'bookings'):
        require_once __DIR__ . '/../controllers/BookingController.php';
        $controller = new BookingController();

        if ($method === 'POST' && count($segments) === 2) {
            // POST /api/bookings
            $user = requireAuth(['client']);
            $controller->createBooking($user);
        } elseif ($method === 'GET' && count($segments) === 3 && $segments[2] === 'me') {
            $user = requireAuth(['client']);
            $controller->getMyBookings($user);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Route non trouvée']);
        }
        break;

    case ($segments[0] === 'api' && isset($segments[1]) && $segments[1] === 'tickets'):
        require_once __DIR__ . '/../controllers/TicketController.php';
        $controller = new TicketController(Database::getInstance()->getConnection());

        if ($method === 'POST' && count($segments) === 3 && $segments[2] === 'validate') {
            $user = requireAuth(['agent']);
            $input = json_decode(file_get_contents('php://input'), true);
            $identifier = trim((string) ($input['qr_payload'] ?? $input['reservation_code'] ?? ''));
            $result = $controller->validateTicket($identifier, $user);
            http_response_code($result['success'] ? 200 : 422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } elseif ($method === 'GET' && count($segments) === 3 && is_numeric($segments[2])) {
            $user = requireAuth(['client']);
            $controller->getTicket((int) $segments[2], $user);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Route non trouvée']);
        }
        break;

    case ($segments[0] === 'api' && isset($segments[1]) && $segments[1] === 'profile'):
        require_once __DIR__ . '/../controllers/ProfileController.php';
        $controller = new ProfileController();
        $user = requireAuth();

        if ($method === 'GET' && count($segments) === 2) {
            $controller->get($user);
        } elseif ($method === 'PUT' && count($segments) === 2) {
            $controller->update($user);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Route non trouvée']);
        }
        break;

    case ($segments[0] === 'api' && isset($segments[1]) && $segments[1] === 'company'):
        require_once __DIR__ . '/../controllers/CompanyController.php';
        $controller = new CompanyController();
        $user = requireAuth(['agent', 'admin']);

        if ($method === 'GET' && count($segments) === 3 && $segments[2] === 'me') {
            $controller->getMe($user);
        } elseif ($method === 'GET' && count($segments) === 3 && $segments[2] === 'agents') {
            $controller->getAgents($user);
        } elseif ($method === 'GET' && count($segments) === 3 && $segments[2] === 'stations') {
            $controller->getStations($user);
        } elseif ($method === 'POST' && count($segments) === 3 && $segments[2] === 'stations') {
            $controller->createStation($user);
        } elseif ($method === 'GET' && count($segments) === 3 && $segments[2] === 'buses') {
            $controller->getBuses($user);
        } elseif ($method === 'POST' && count($segments) === 3 && $segments[2] === 'buses') {
            $controller->createBus($user);
        } elseif ($method === 'PUT' && count($segments) === 4 && $segments[2] === 'buses' && is_numeric($segments[3])) {
            $controller->updateBus($user, (int) $segments[3]);
        } elseif ($method === 'DELETE' && count($segments) === 4 && $segments[2] === 'buses' && is_numeric($segments[3])) {
            $controller->deactivateBus($user, (int) $segments[3]);
        } elseif ($method === 'GET' && count($segments) === 3 && $segments[2] === 'trips') {
            $controller->getTrips($user);
        } elseif ($method === 'POST' && count($segments) === 3 && $segments[2] === 'trips') {
            $controller->createTrip($user);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Route non trouvée']);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'Route non trouvée']);
        break;
}