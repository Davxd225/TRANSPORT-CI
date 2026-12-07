<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Ville.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';
require_once __DIR__ . '/../services/EmailService.php';

class AdminVilleController
{
    private User $userModel;
    private Ville $villeModel;
    private EmailService $emailService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->villeModel = new Ville();
        $this->emailService = new EmailService();
    }

    /**
     * Liste toutes les villes (accessible uniquement à l'Assistant)
     */
    public function listVilles(array $user): void
    {
        if ($user['role'] !== 'assistant') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        try {
            $companyId = $this->userModel->getOwnedCompanyIdForUser((int) $user['id']);
            if ($companyId === null) {
                $this->jsonResponse(403, ['message' => 'Seul le propriétaire de la compagnie peut gérer ses villes.']);
                return;
            }

            $villes = $this->villeModel->getAll($companyId);
            $this->jsonResponse(200, [
                'success' => true,
                'data' => $villes,
                'company_name' => $this->userModel->getCompanyNameForUser((int) $user['id']),
            ]);
        } catch (Exception $e) {
            error_log('Error loading villes: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors du chargement des villes.']);
        }
    }

    public function createVille(array $user): void
    {
        if ($user['role'] !== 'assistant') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        $nom = trim((string) ($input['nom'] ?? ''));
        $region = trim((string) ($input['region'] ?? ''));

        if ($nom === '') {
            $this->jsonResponse(422, ['message' => 'Le nom de la ville est obligatoire.']);
            return;
        }

        try {
            $companyId = $this->userModel->getOwnedCompanyIdForUser((int) $user['id']);
            if ($companyId === null) {
                $this->jsonResponse(403, ['message' => 'Seul le propriétaire de la compagnie peut gérer ses villes.']);
                return;
            }

            $villeId = $this->villeModel->create($nom, $region !== '' ? $region : null, $companyId);
            $this->recordActivity($companyId, $user, 'city.created', "Ville {$nom} ajoutée au réseau.", 'city', (string) $villeId);
            $this->jsonResponse(201, [
                'success' => true,
                'message' => 'Ville ajoutée avec succès.',
                'data' => ['id' => $villeId, 'nom' => $nom, 'region' => $region],
            ]);
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $this->jsonResponse(422, ['message' => 'Cette ville existe déjà.']);
                return;
            }

            error_log('Error creating ville: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la création de la ville.']);
        }
    }

    public function updateVille(array $user, int $villeId): void
    {
        if ($user['role'] !== 'assistant') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        $nom = trim((string) ($input['nom'] ?? ''));
        $region = trim((string) ($input['region'] ?? ''));

        if ($nom === '') {
            $this->jsonResponse(422, ['message' => 'Le nom de la ville est obligatoire.']);
            return;
        }

        try {
            $companyId = $this->userModel->getOwnedCompanyIdForUser((int) $user['id']);
            $currentVille = $companyId === null ? null : $this->villeModel->getById($villeId, $companyId);
            if (!$currentVille) {
                $this->jsonResponse(404, ['message' => 'Ville non trouvée dans votre compagnie.']);
                return;
            }

            $this->villeModel->update($villeId, [
                'nom' => $nom,
                'region' => $region !== '' ? $region : null,
            ], $companyId);
            $this->recordActivity($companyId, $user, 'city.updated', "Ville {$currentVille['nom']} modifiée en {$nom}.", 'city', (string) $villeId, [
                'previous_name' => $currentVille['nom'],
                'name' => $nom,
            ]);
            $this->jsonResponse(200, ['success' => true, 'message' => 'Ville modifiée avec succès.']);
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $this->jsonResponse(422, ['message' => 'Cette ville existe déjà dans votre compagnie.']);
                return;
            }
            error_log('Error updating ville: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la modification de la ville.']);
        }
    }

    /**
     * Crée un nouvel Administrateur de Ville
     * Accessible uniquement à l'Assistant
     */
    public function createAdminVille(array $user): void
    {
        if ($user['role'] !== 'assistant') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        $input = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($input)) {
            $this->jsonResponse(400, ['message' => 'Corps JSON invalide.']);
            return;
        }

        $required = ['first_name', 'last_name', 'email', 'id_ville'];
        foreach ($required as $field) {
            if (!isset($input[$field]) || trim((string) $input[$field]) === '') {
                $this->jsonResponse(422, ['message' => "Le champ '$field' est obligatoire."]);
                return;
            }
        }

        $firstName = trim((string) $input['first_name']);
        $lastName = trim((string) $input['last_name']);
        $email = strtolower(trim((string) $input['email']));
        $idVille = (int) $input['id_ville'];
        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(422, ['message' => 'Renseignez un prénom, un nom et une adresse e-mail valides.']);
            return;
        }

        try {
            $companyId = $this->userModel->getOwnedCompanyIdForUser((int) $user['id']);
            if ($companyId === null) {
                $this->jsonResponse(403, ['message' => 'Seul le propriétaire de la compagnie peut inviter un administrateur de ville.']);
                return;
            }

            $ville = $this->villeModel->getById($idVille, $companyId);
            if (!$ville) {
                $this->jsonResponse(404, ['message' => 'Ville non trouvée dans votre compagnie.']);
                return;
            }

            $existingAdmin = $this->userModel->getAdminVilleByCity((int) $idVille, (int) $companyId);
            if ($existingAdmin) {
                $this->jsonResponse(422, [
                    'message' => 'Une personne est déjà administrateur de cette ville. Supprimez d’abord l’administrateur actuel pour en créer un nouveau.',
                    'existing_admin_id' => (int) $existingAdmin['id'],
                    'existing_admin_name' => trim($existingAdmin['first_name'] . ' ' . $existingAdmin['last_name']),
                ]);
                return;
            }

            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $passwordHash = '';

            $adminVilleId = $this->userModel->createAdminVille(
                $firstName,
                $lastName,
                $email,
                $passwordHash,
                $idVille,
                $resetToken,
                $resetTokenExpiry,
                (int) $user['id']
            );

            $this->userModel->addCompanyMembership($companyId, $adminVilleId);

            $emailSent = $this->emailService->sendPasswordResetEmail(
                $email,
                "$firstName $lastName",
                $resetToken
            );

            $this->recordActivity($companyId, $user, 'admin.invited', "{$firstName} {$lastName} invité(e) comme administrateur de {$ville['nom']}.", 'user', (string) $adminVilleId, [
                'role' => 'admin_ville',
                'city_id' => $idVille,
            ]);

            $responseData = [
                'id' => $adminVilleId,
                'email' => $email,
                'ville' => $ville['nom'],
                'role' => 'admin_ville',
                'company_id' => $companyId,
                'email_sent' => $emailSent,
                'preview_available' => $this->canExposeTestActivationUrls(),
            ];
            if ($this->canExposeTestActivationUrls()) {
                $responseData['activation_url'] = $this->emailService->buildPasswordResetUrl($resetToken);
            }

            $this->jsonResponse(201, [
                'success' => true,
                'message' => 'Administrateur de ville créé avec succès.',
                'data' => $responseData,
            ]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->jsonResponse(409, ['message' => 'Cette adresse e-mail est déjà utilisée. Saisissez une autre adresse.']);
                return;
            }

            error_log('Error creating admin_ville: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la création.']);
        } catch (Exception $e) {
            error_log('Error creating admin_ville: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la création.']);
        }
    }

    /**
     * Récupère les administrateurs de ville
     */
    public function getAdminsVilles(array $user): void
    {
        if ($user['role'] !== 'assistant') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        try {
            $companyId = $this->userModel->getOwnedCompanyIdForUser((int) $user['id']);
            if ($companyId === null) {
                $this->jsonResponse(403, ['message' => 'Seul le propriétaire de la compagnie peut gérer ses administrateurs de ville.']);
                return;
            }

            $admins = $this->userModel->getAdminsVillesByCompany($companyId);
            $emailService = new EmailService();
            $canOpenActivationUrls = $this->canExposeTestActivationUrls();
            foreach ($admins as &$admin) {
                $resetToken = (string) ($admin['reset_token'] ?? '');
                $expiresAt = (string) ($admin['reset_token_expires_at'] ?? '');
                $passwordUnset = trim((string) ($admin['password_hash'] ?? '')) === '';
                $invitationValid = $passwordUnset && $resetToken !== ''
                    && $expiresAt !== '' && strtotime($expiresAt) > time();
                $admin['invitation_status'] = $passwordUnset
                    ? ($invitationValid ? 'pending' : 'expired')
                    : ((int) $admin['is_active'] === 1 ? 'active' : 'disabled');
                $admin['preview_available'] = $canOpenActivationUrls;
                unset($admin['reset_token'], $admin['reset_token_expires_at'], $admin['password_hash']);

                if ($canOpenActivationUrls && $invitationValid) {
                    $admin['activation_url'] = $emailService->buildPasswordResetUrl($resetToken);
                }
            }
            unset($admin);
            $this->jsonResponse(200, ['success' => true, 'data' => $admins]);
        } catch (Exception $e) {
            $this->jsonResponse(500, ['message' => 'Erreur lors de la récupération.']);
        }
    }

    /**
     * Désactive un administrateur de ville
     */
    public function disableAdminVille(array $user, int $adminId): void
    {
        if ($user['role'] !== 'assistant') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        try {
            $companyId = $this->userModel->getOwnedCompanyIdForUser((int) $user['id']);
            $admin = $this->userModel->getById($adminId);
            if ($companyId === null || !$admin || $admin['role'] !== 'admin_ville' || !$this->userModel->belongsToCompany($adminId, $companyId)) {
                $this->jsonResponse(404, ['message' => 'Administrateur non trouvé.']);
                return;
            }

            $this->userModel->updateUser($adminId, [
                'is_active' => false,
                'reset_token' => null,
                'reset_token_expires_at' => null,
            ]);
            $this->recordActivity($companyId, $user, 'admin.deactivated', "Accès administrateur désactivé pour {$admin['first_name']} {$admin['last_name']}.", 'user', (string) $adminId, ['role' => 'admin_ville']);
            $this->jsonResponse(200, ['success' => true, 'message' => 'Administrateur désactivé.']);
        } catch (Exception $e) {
            $this->jsonResponse(500, ['message' => 'Erreur lors de la mise à jour.']);
        }
    }

    private function jsonResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function recordActivity(int $companyId, array $user, string $action, string $summary, string $entityType, string $entityId, array $details = []): void
    {
        try {
            (new CompanyActivityLog())->record($companyId, $user, $action, $summary, $entityType, $entityId, $details);
        } catch (Throwable $exception) {
            error_log('Company activity log failed: ' . $exception->getMessage());
        }
    }

    private function canExposeTestActivationUrls(): bool
    {
        $environment = strtolower(trim((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development')));
        return in_array($environment, ['development', 'dev', 'test', 'testing', 'local'], true);
    }
}
