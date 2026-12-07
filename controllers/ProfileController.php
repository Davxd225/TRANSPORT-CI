<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Company.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';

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
            $previousProfile = $this->userModel->getProfile((int) $user['id']);
            $profile = $this->userModel->updateProfile((int) $user['id'], $firstName, $lastName, $email);
            $companyModel = new Company();
            $company = $companyModel->getForUser((int) $user['id']);
            if (!$company && !empty($user['id_gare'])) {
                $company = $companyModel->getForStationManager((int) $user['id_gare']);
            }
            if ($company && $previousProfile && $profile) {
                $changes = [];
                foreach (['first_name', 'last_name', 'email'] as $field) {
                    if ((string) ($previousProfile[$field] ?? '') !== (string) ($profile[$field] ?? '')) {
                        $changes[$field] = [
                            'before' => $previousProfile[$field] ?? '',
                            'after' => $profile[$field] ?? '',
                        ];
                    }
                }
                if ($changes) {
                    try {
                        (new CompanyActivityLog())->record(
                            (int) $company['id'],
                            $user,
                            'staff.profile.updated',
                            'Un membre de la compagnie a modifié son profil.',
                            'user',
                            (string) $user['id'],
                            ['changes' => $changes]
                        );
                    } catch (Throwable $exception) {
                        error_log('Company activity log failed: ' . $exception->getMessage());
                    }
                }
            }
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