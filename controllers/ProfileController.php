<?php

require_once __DIR__ . '/../models/User.php';

class ProfileController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function get(array $user): void
    {
        $this->respond(200, $this->userModel->getProfile((int) $user['id']));
    }

    public function update(array $user): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));

        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->respond(422, ['message' => 'Prénom, nom et email valides sont obligatoires.']);
        }

        try {
            $profile = $this->userModel->updateProfile((int) $user['id'], $firstName, $lastName, $email);
            $this->respond(200, $profile);
        } catch (PDOException $exception) {
            if ((int) $exception->errorInfo[1] === 1062) {
                $this->respond(409, ['message' => 'Cette adresse email est déjà utilisée.']);
            }
            $this->respond(500, ['message' => 'Impossible de mettre à jour le profil.']);
        }
    }

    private function respond(int $status, ?array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}