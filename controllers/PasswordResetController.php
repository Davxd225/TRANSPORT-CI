<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Company.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';
require_once __DIR__ . '/../services/EmailService.php';

class PasswordResetController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Valide un token de réinitialisation de mot de passe
     * GET /api/auth/verify-reset-token?token=TOKEN
     */
    public function verifyResetToken(): void
    {
        $token = $_GET['token'] ?? null;

        if (!$token) {
            $this->jsonResponse(400, ['message' => 'Token manquant.']);
            return;
        }

        try {
            $user = $this->userModel->getUserByResetToken($token);

            if (!$user) {
                $this->jsonResponse(404, ['message' => 'Token invalide ou expiré.']);
                return;
            }
            if ($user['role'] === 'client') {
                $this->jsonResponse(403, ['message' => 'La réinitialisation par e-mail n’est pas disponible pour les comptes passagers.']);
                return;
            }

            // Vérifier que le token n'a pas expiré
            $expiryTime = strtotime($user['reset_token_expires_at']);
            if ($expiryTime === false || $expiryTime < time()) {
                $this->jsonResponse(401, ['message' => 'Token expiré.']);
                return;
            }

            // Ne pas retourner le token lui-même, uniquement les informations utilisateur
            $this->jsonResponse(200, [
                'success' => true,
                'data' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'role' => $user['role'],
                    'message' => 'Token valide. Vous pouvez maintenant définir votre mot de passe.'
                ]
            ]);
        } catch (Exception $e) {
            error_log('Error verifying reset token: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la vérification du token.']);
        }
    }

    /**
     * Définit un nouveau mot de passe avec le token de réinitialisation
     * POST /api/auth/set-password
     * Body: { "token": "TOKEN", "password": "NEW_PASSWORD", "password_confirm": "NEW_PASSWORD" }
     */
    public function setPassword(): void
    {
        $input = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($input)) {
            $this->jsonResponse(400, ['message' => 'Corps JSON invalide.']);
            return;
        }

        $token = $input['token'] ?? null;
        $password = $input['password'] ?? null;
        $passwordConfirm = $input['password_confirm'] ?? null;

        if (!$token) {
            $this->jsonResponse(400, ['message' => 'Token manquant.']);
            return;
        }

        if (!$password || !$passwordConfirm) {
            $this->jsonResponse(422, ['message' => 'Le mot de passe est obligatoire.']);
            return;
        }

        if ($password !== $passwordConfirm) {
            $this->jsonResponse(422, ['message' => 'Les mots de passe ne correspondent pas.']);
            return;
        }

        if (strlen($password) < 8) {
            $this->jsonResponse(422, ['message' => 'Le mot de passe doit contenir au moins 8 caractères.']);
            return;
        }

        try {
            $user = $this->userModel->getUserByResetToken($token);

            if (!$user) {
                $this->jsonResponse(404, ['message' => 'Token invalide.']);
                return;
            }
            if ($user['role'] === 'client') {
                $this->jsonResponse(403, ['message' => 'La réinitialisation par e-mail n’est pas disponible pour les comptes passagers.']);
                return;
            }

            // Vérifier l'expiration du token
            $expiryTime = strtotime($user['reset_token_expires_at']);
            if ($expiryTime === false || $expiryTime < time()) {
                $this->jsonResponse(401, ['message' => 'Token expiré.']);
                return;
            }

            // Hasher et mettre à jour le mot de passe, supprimer le token
            $passwordHash = password_hash($password, PASSWORD_ARGON2ID);

            if (!$this->userModel->setPasswordWithResetToken((int) $user['id'], (string) $token, $passwordHash)) {
                $this->jsonResponse(401, ['message' => 'Ce lien a expiré ou a déjà été utilisé. Demandez une nouvelle invitation.']);
                return;
            }

            try {
                $companyModel = new Company();
                $company = $companyModel->getForUser((int) $user['id']);
                if (!$company && !empty($user['id_gare'])) {
                    $company = $companyModel->getForStationManager((int) $user['id_gare']);
                }
                if ($company) {
                    (new CompanyActivityLog())->record(
                        (int) $company['id'],
                        $user,
                        (int) $user['is_active'] === 0 ? 'account.activated' : 'account.password.changed',
                        (int) $user['is_active'] === 0
                            ? "Compte activé pour {$user['first_name']} {$user['last_name']}."
                            : "Mot de passe modifié pour {$user['first_name']} {$user['last_name']}.",
                        'user',
                        (string) $user['id'],
                        ['role' => $user['role']]
                    );
                }
            } catch (Throwable $exception) {
                error_log('Company activity log failed: ' . $exception->getMessage());
            }

            $this->jsonResponse(200, [
                'success' => true,
                'message' => 'Mot de passe défini avec succès. Vous pouvez maintenant vous connecter.',
                'data' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ]);
        } catch (Exception $e) {
            error_log('Error setting password: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la mise à jour du mot de passe.']);
        }
    }

    /**
     * Demande une réinitialisation de mot de passe (pour les utilisateurs existants)
     * POST /api/auth/request-password-reset
     * Body: { "email": "user@example.com" }
     */
    public function requestPasswordReset(): void
    {
        $input = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($input)) {
            $this->jsonResponse(400, ['message' => 'Corps JSON invalide.']);
            return;
        }

        $email = $input['email'] ?? null;

        if (!$email) {
            $this->jsonResponse(422, ['message' => 'L\'adresse email est obligatoire.']);
            return;
        }

        try {
            $user = $this->userModel->getByEmail($email);

            if (!$user || $user['role'] === 'client') {
                // Ne pas révéler si l'email existe (sécurité)
                $this->jsonResponse(200, [
                    'success' => true,
                    'message' => 'Si cette adresse email existe, un lien de réinitialisation a été envoyé.'
                ]);
                return;
            }

            // Générer un nouveau token
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $this->userModel->updateUser((int) $user['id'], [
                'reset_token' => $resetToken,
                'reset_token_expires_at' => $resetTokenExpiry
            ]);

            // Envoyer l'email
            $emailService = new EmailService();
            $emailService->sendPasswordResetEmail(
                $email,
                $user['first_name'] . ' ' . $user['last_name'],
                $resetToken
            );

            $this->jsonResponse(200, [
                'success' => true,
                'message' => 'Un lien de réinitialisation a été envoyé à votre adresse email.'
            ]);
        } catch (Exception $e) {
            error_log('Error requesting password reset: ' . $e->getMessage());
            $this->jsonResponse(500, ['message' => 'Erreur lors de la demande.']);
        }
    }

    private function jsonResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
