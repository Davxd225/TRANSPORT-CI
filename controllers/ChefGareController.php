<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Ville.php';
require_once __DIR__ . '/../models/Station.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';
require_once __DIR__ . '/../services/EmailService.php';

class ChefGareController
{
    private User $userModel;
    private Ville $villeModel;
    private Station $stationModel;
    private EmailService $emailService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->villeModel = new Ville();
        $this->stationModel = new Station();
        $this->emailService = new EmailService();
    }

    /**
     * Crée un nouveau Chef de Gare avec token de réinitialisation de mot de passe
     * Accessible à l'Administrateur de Ville
     */
    public function createChefGare(array $user): void
    {
        // Vérifier que l'utilisateur est admin_ville
        if ($user['role'] !== 'admin_ville') {
            $this->jsonResponse(403, ['message' => 'Accès refusé. Seuls les administrateurs de ville peuvent créer des chefs de gare.']);
            return;
        }

        $input = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($input)) {
            $this->jsonResponse(400, ['message' => 'Corps JSON invalide.']);
            return;
        }

        $required = ['first_name', 'last_name', 'email', 'id_gare'];
        foreach ($required as $field) {
            if (!isset($input[$field]) || trim((string) $input[$field]) === '') {
                $this->jsonResponse(422, ['message' => "Le champ '$field' est obligatoire."]);
                return;
            }
        }

        $firstName = trim((string) $input['first_name']);
        $lastName = trim((string) $input['last_name']);
        $email = strtolower(trim((string) $input['email']));
        $idGare = (int) $input['id_gare'];
        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(422, ['message' => 'Renseignez un prénom, un nom et une adresse e-mail valides.']);
            return;
        }

        try {
            $companyId = $this->userModel->getCompanyIdForUser((int) $user['id']);
            $city = $companyId === null
                ? null
                : $this->villeModel->getById((int) $user['id_ville'], $companyId);
            if (!$city) {
                $this->jsonResponse(422, ['message' => 'Votre ville n’est pas rattachée à votre compagnie.']);
                return;
            }

            $gare = $this->stationModel->getById($idGare);
            if (!$gare) {
                $this->jsonResponse(404, ['message' => 'Gare non trouvée.']);
                return;
            }

            $sameCity = (int) ($gare['id_ville'] ?? 0) === (int) $user['id_ville']
                || mb_strtolower(trim((string) $gare['city'])) === mb_strtolower(trim((string) $city['nom']));
            if ((int) $gare['company_id'] !== $companyId || (int) $gare['is_active'] !== 1 || !$sameCity) {
                $this->jsonResponse(403, ['message' => 'Vous ne pouvez créer un chef de gare que pour les gares de votre ville.']);
                return;
            }

            // Générer un token unique et sécurisé
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

            // Créer le chef de gare avec un mot de passe vide et le token
            $chefGareId = $this->userModel->createChefGare(
                $firstName,
                $lastName,
                $email,
                $idGare,
                $resetToken,
                $resetTokenExpiry,
                (int) $user['id']
            );

            // Envoyer l'email de réinitialisation de mot de passe
            $emailSent = $this->emailService->sendPasswordResetEmail(
                $email,
                "$firstName $lastName",
                $resetToken
            );

            if (!$emailSent) {
                // Même si l'email n'est pas envoyé, le compte est créé
                // mais on l'indique dans la réponse
                error_log("Failed to send password reset email to $email for chef_gare $chefGareId");
            }

            $this->recordActivity((int) $gare['company_id'], $user, 'staff.invited', "{$firstName} {$lastName} invité(e) comme chef de gare à {$gare['name']}.", 'user', (string) $chefGareId, [
                'role' => 'chef_gare',
                'station_id' => $idGare,
            ]);

            $this->jsonResponse(201, [
                'success' => true,
                'message' => 'Chef de gare créé avec succès. Un email de définition de mot de passe a été envoyé.',
                'data' => [
                    'id' => $chefGareId,
                    'email' => $email,
                    'gare' => $gare['name'],
                    'role' => 'chef_gare',
                    'email_sent' => $emailSent,
                    ...($this->canExposeTestActivationUrls()
                        ? ['activation_url' => $this->emailService->buildPasswordResetUrl($resetToken)]
                        : []),
                ]
            ]);
        } catch (Exception $e) {
            if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->jsonResponse(422, ['message' => 'Cette adresse e-mail est déjà associée à un compte TransportCI. Utilisez une autre adresse pour ce chef de gare.']);
            } else {
                error_log('Error creating chef_gare: ' . $e->getMessage());
                $this->jsonResponse(500, ['message' => 'Erreur lors de la création: ' . $e->getMessage()]);
            }
        }
    }

    /**
     * Récupère les chefs de gare de la ville de l'administrateur
     */
    public function getChefGaresByVille(array $user): void
    {
        if (!in_array($user['role'], ['admin_ville', 'assistant'], true)) {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        try {
            if ($user['role'] === 'admin_ville') {
                $cityId = (int) ($user['id_ville'] ?? 0);
                if ($cityId <= 0) {
                    $this->jsonResponse(422, ['message' => 'Votre compte n’est rattaché à aucune ville.']);
                    return;
                }
                $companyId = $this->userModel->getCompanyIdForUser((int) $user['id']);
                if ($companyId === null) {
                    $this->jsonResponse(422, ['message' => 'Votre compte n’est rattaché à aucune compagnie.']);
                    return;
                }
                $chefsGare = $this->userModel->getChefGaresByVille($cityId, $companyId);
            } else {
                $companyId = $this->userModel->getCompanyIdForUser((int) $user['id']);
                if ($companyId === null) {
                    $this->jsonResponse(422, ['message' => 'Votre compte n’est rattaché à aucune compagnie.']);
                    return;
                }
                $chefsGare = $this->userModel->getChefGaresByCompany($companyId, true);
            }
            $this->jsonResponse(200, ['success' => true, 'data' => $this->addInvitationMetadata($chefsGare)]);
        } catch (Exception $e) {
            $this->jsonResponse(500, ['message' => 'Erreur lors de la récupération.']);
        }
    }

    /**
     * Crée un Guichetier (accessible à un Chef de Gare)
     */
    public function createGuichetier(array $user): void
    {
        if ($user['role'] !== 'chef_gare') {
            $this->jsonResponse(403, ['message' => 'Accès refusé. Seuls les chefs de gare peuvent créer des guichetiers.']);
            return;
        }

        $input = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($input)) {
            $this->jsonResponse(400, ['message' => 'Corps JSON invalide.']);
            return;
        }

        $required = ['first_name', 'last_name', 'email'];
        foreach ($required as $field) {
            if (!isset($input[$field]) || trim((string) $input[$field]) === '') {
                $this->jsonResponse(422, ['message' => "Le champ '$field' est obligatoire."]);
                return;
            }
        }

        $firstName = trim((string) $input['first_name']);
        $lastName = trim((string) $input['last_name']);
        $email = strtolower(trim((string) $input['email']));
        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(422, ['message' => 'Renseignez un prénom, un nom et une adresse e-mail valides.']);
            return;
        }

        try {
            // Générer un token unique
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

            // Créer le guichetier avec le token
            $guichetierId = $this->userModel->createGuichetier(
                $firstName,
                $lastName,
                $email,
                (int) $user['id_gare'],
                $resetToken,
                $resetTokenExpiry,
                (int) $user['id']
            );

            $station = $this->stationModel->getById((int) $user['id_gare']);

            // Envoyer l'email de réinitialisation
            $emailSent = $this->emailService->sendPasswordResetEmail(
                $email,
                "$firstName $lastName",
                $resetToken
            );

            if ($station) {
                $this->recordActivity((int) $station['company_id'], $user, 'staff.invited', "{$firstName} {$lastName} invité(e) comme guichetier à {$station['name']}.", 'user', (string) $guichetierId, [
                    'role' => 'guichetier',
                    'station_id' => (int) $station['id'],
                ]);
            }

            $this->jsonResponse(201, [
                'success' => true,
                'message' => 'Guichetier créé avec succès.',
                'data' => [
                    'id' => $guichetierId,
                    'email' => $email,
                    'role' => 'guichetier',
                    'email_sent' => $emailSent,
                    ...($this->canExposeTestActivationUrls()
                        ? ['activation_url' => $this->emailService->buildPasswordResetUrl($resetToken)]
                        : []),
                ]
            ]);
        } catch (Exception $e) {
            if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->jsonResponse(422, ['message' => 'Cette adresse e-mail est déjà associée à un compte TransportCI. Utilisez une autre adresse pour ce guichetier.']);
            } else {
                error_log('Error creating guichetier: ' . $e->getMessage());
                $this->jsonResponse(500, ['message' => 'Erreur lors de la création.']);
            }
        }
    }

    /**
     * Récupère les guichetiers d'une gare (accessible au chef de gare)
     */
    public function getGuichetiersByGare(array $user): void
    {
        if ($user['role'] !== 'chef_gare') {
            $this->jsonResponse(403, ['message' => 'Accès refusé.']);
            return;
        }

        try {
            $guichetiers = $this->addInvitationMetadata(
                $this->userModel->getGuichetiersByGare((int) $user['id_gare'])
            );
            $this->jsonResponse(200, ['success' => true, 'data' => $guichetiers]);
        } catch (Exception $e) {
            $this->jsonResponse(500, ['message' => 'Erreur lors de la récupération.']);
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

    private function addInvitationMetadata(array $users): array
    {
        $canExposeActivationUrls = $this->canExposeTestActivationUrls();
        foreach ($users as &$invitee) {
            $passwordUnset = trim((string) ($invitee['password_hash'] ?? '')) === '';
            $resetToken = (string) ($invitee['reset_token'] ?? '');
            $expiresAt = (string) ($invitee['reset_token_expires_at'] ?? '');
            $invitationValid = $passwordUnset && $resetToken !== ''
                && $expiresAt !== '' && strtotime($expiresAt) > time();

            $invitee['invitation_status'] = $passwordUnset
                ? ($invitationValid ? 'pending' : 'expired')
                : ((int) ($invitee['is_active'] ?? 0) === 1 ? 'active' : 'disabled');
            unset($invitee['password_hash'], $invitee['reset_token'], $invitee['reset_token_expires_at']);

            if ($canExposeActivationUrls && $invitationValid) {
                $invitee['activation_url'] = $this->emailService->buildPasswordResetUrl($resetToken);
            }
        }
        unset($invitee);

        return $users;
    }

    private function canExposeTestActivationUrls(): bool
    {
        $environment = strtolower(trim((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development')));
        return in_array($environment, ['development', 'dev', 'test', 'testing', 'local'], true);
    }
}
