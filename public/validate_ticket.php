<?php
// Les autorisations pour que l'app mobile puisse parler à l'API
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// On importe la base de données et notre nouveau Contrôleur
require_once '../config/db_connect.php'; // Remplace par le bon chemin si besoin
require_once '../controllers/TicketController.php';

// On récupère ce que le téléphone a envoyé
$data = json_decode(file_get_contents("php://input"));
$ticket_id = isset($data->ticket_id) ? $data->ticket_id : null;

// On demande au contrôleur de faire son travail (ton $pdo vient de db_connect.php)
$controller = new TicketController($pdo);
$result = $controller->validateTicket($ticket_id);

// On renvoie la réponse au téléphone (au format JSON)
echo json_encode($result);
?> ,