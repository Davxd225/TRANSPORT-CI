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

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/AdminVilleController.php';
require_once __DIR__ . '/../controllers/ChefGareController.php';

$user = requireAuth(['assistant', 'admin_ville', 'chef_gare']);

switch ($user['role']) {
    case 'assistant':
        (new AdminVilleController())->createAdminVille($user);
        break;
    case 'admin_ville':
        (new ChefGareController())->createChefGare($user);
        break;
    case 'chef_gare':
        (new ChefGareController())->createGuichetier($user);
        break;
    default:
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Ce rôle ne peut pas inviter de collaborateurs.']);
}
