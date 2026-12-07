<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Service d'Email avec Support Mailtrap et Brevo
 * 
 * Configuration flexible pour:
 * - Développement: Mailtrap (capturer les emails)
 * - Production: Brevo/Gmail (envoyer les vraies emails)
 */
class EmailService
{
    private string $fromEmail;
    private string $fromName;
    private bool $isConfigured;
    private string $environment;
    private ?PHPMailer $mailer = null;

    public function __construct()
    {
        $this->environment = (string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development');
        $this->fromEmail = (string) ($_ENV['MAIL_FROM_EMAIL'] ?? getenv('MAIL_FROM_EMAIL') ?: 'noreply@transportci.local');
        $this->fromName = (string) ($_ENV['MAIL_FROM_NAME'] ?? getenv('MAIL_FROM_NAME') ?: 'TransportCI');
        $this->isConfigured = $this->checkConfiguration();
    }

    private function checkConfiguration(): bool
    {
        $smtpHost = $_ENV['MAIL_HOST'] ?? getenv('MAIL_HOST');
        $mailtrapHost = $_ENV['MAILTRAP_HOST'] ?? getenv('MAILTRAP_HOST');
        $gmailUser = $_ENV['MAIL_USERNAME'] ?? getenv('MAIL_USERNAME');
        return !empty($smtpHost) || !empty($mailtrapHost) || !empty($gmailUser) || ini_get('sendmail_path');
    }

    private function resolveAppUrl(?string $appUrl): string
    {
        $configuredUrl = trim((string) ($appUrl ?? ''));
        if ($configuredUrl === '') {
            $configuredUrl = trim((string) ($_ENV['APP_FRONTEND_URL'] ?? getenv('APP_FRONTEND_URL') ?: ''));
        }
        return rtrim($configuredUrl !== '' ? $configuredUrl : 'http://localhost:3000', '/');
    }

    public function buildPasswordResetUrl(string $resetToken, ?string $appUrl = null): string
    {
        return $this->resolveAppUrl($appUrl) . '/reset-password?token=' . rawurlencode($resetToken);
    }

    /**
     * Envoie un email de définition de mot de passe avec un lien unique
     */
    public function sendPasswordResetEmail(string $toEmail, string $toName, string $resetToken, ?string $appUrl = null): bool
    {
        if (!$this->isConfigured) {
            error_log("Email service not configured. Password reset email not sent to $toEmail.");
            return false;
        }

        $resetLink = $this->buildPasswordResetUrl($resetToken, $appUrl);
        $subject = 'Définissez votre mot de passe TransportCI';
        $body = $this->getPasswordResetEmailBody($toName, $resetLink);

        return $this->sendEmail($toEmail, $toName, $subject, $body);
    }

    /**
     * Envoie un email de notification de création de compte
     */
    public function sendAccountCreatedNotification(string $toEmail, string $toName, string $role, string $createdByName = ''): bool
    {
        $roleLabel = $this->getRoleLabel($role);
        $subject = "Votre compte TransportCI a été créé - Rôle: $roleLabel";
        $body = $this->getAccountCreatedEmailBody($toName, $roleLabel, $createdByName);

        return $this->sendEmail($toEmail, $toName, $subject, $body);
    }

    /**
     * Envoie un email d'invitation avec token
     */
    public function sendInvitationEmail(string $toEmail, string $toName, string $inviteUrl, string $role): bool
    {
        $roleLabel = $this->getRoleLabel($role);
        $subject = "Invitation à rejoindre TransportCI - Rôle: $roleLabel";
        $body = $this->getInvitationEmailBody($toName, $roleLabel, $inviteUrl);

        return $this->sendEmail($toEmail, $toName, $subject, $body);
    }

    private function sendEmail(string $toEmail, string $toName, string $subject, string $body): bool
    {
        try {
            // Utilise PHPMailer si disponible, sinon mail() natif
            if ($this->usePhpMailer()) {
                return $this->sendViaPhpMailer($toEmail, $toName, $subject, $body);
            } else {
                return $this->sendViaNativeMail($toEmail, $toName, $subject, $body);
            }
        } catch (Exception $e) {
            error_log("Email send error: " . $e->getMessage());
            return false;
        }
    }

    private function usePhpMailer(): bool
    {
        return class_exists('PHPMailer\PHPMailer\PHPMailer') && !empty($_ENV['MAIL_HOST'] ?? getenv('MAIL_HOST'));
    }

    private function sendViaPhpMailer(string $toEmail, string $toName, string $subject, string $body): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $_ENV['MAIL_HOST'] ?? getenv('MAIL_HOST');
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['MAIL_USERNAME'] ?? getenv('MAIL_USERNAME');
            $mail->Password = $_ENV['MAIL_PASSWORD'] ?? getenv('MAIL_PASSWORD');

            $smtpEncryption = $_ENV['MAIL_ENCRYPTION'] ?? getenv('MAIL_ENCRYPTION') ?? 'tls';
            if ($smtpEncryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
            $mail->Port = (int)($_ENV['MAIL_PORT'] ?? getenv('MAIL_PORT') ?? 587);

            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log("PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    private function sendViaNativeMail(string $toEmail, string $toName, string $subject, string $body): bool
    {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";
        $headers .= "Reply-To: {$this->fromEmail}\r\n";

        $to = "$toName <$toEmail>";
        return mail($to, $subject, $body, $headers);
    }

    private function getPasswordResetEmailBody(string $name, string $resetLink): string
    {
        return "
        <html>
            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                    <h2 style='color: #0F4C5C;'>Bienvenue sur TransportCI</h2>
                    
                    <p>Bonjour <strong>$name</strong>,</p>
                    
                    <p>Un compte vous a été créé sur <strong>TransportCI</strong>. Pour activer votre compte et définir votre mot de passe, cliquez sur le lien ci-dessous :</p>
                    
                    <p style='margin: 30px 0;'>
                        <a href='$resetLink' style='display: inline-block; padding: 12px 24px; background-color: #0F4C5C; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;'>
                            Définir mon mot de passe
                        </a>
                    </p>
                    
                    <p style='color: #666; font-size: 12px;'>
                        Ce lien expire dans 24 heures. Si vous n'avez pas demandé ce compte, ignorez cet email.
                    </p>
                    
                    <hr style='border: none; border-top: 1px solid #ddd; margin: 30px 0;'>
                    <p style='color: #999; font-size: 12px;'>
                        TransportCI © 2026 - Tous droits réservés
                    </p>
                </div>
            </body>
        </html>
        ";
    }

    private function getAccountCreatedEmailBody(string $name, string $roleLabel, string $createdByName = ''): string
    {
        $createdBy = !empty($createdByName) ? "créé par <strong>$createdByName</strong>" : 'créé';

        return "
        <html>
            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                    <h2 style='color: #0F4C5C;'>Compte créé avec succès</h2>

                    <p>Bonjour <strong>$name</strong>,</p>

                    <p>Votre compte a été $createdBy avec le rôle : <strong style='color: #D76A24;'>$roleLabel</strong></p>

                    <p>Vous recevrez bientôt un email distinct contenant votre lien de définition de mot de passe sécurisé.</p>

                    <hr style='border: none; border-top: 1px solid #ddd; margin: 30px 0;'>
                    <p style='color: #999; font-size: 12px;'>
                        TransportCI © 2026 - Tous droits réservés
                    </p>
                </div>
            </body>
        </html>
        ";
    }

    private function getInvitationEmailBody(string $name, string $roleLabel, string $inviteUrl): string
    {
        return "
        <html>
            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                    <h2 style='color: #0F4C5C;'>Invitation à rejoindre TransportCI</h2>

                    <p>Bonjour <strong>$name</strong>,</p>

                    <p>Vous avez été invité à rejoindre l'équipe <strong>TransportCI</strong> avec le rôle : <strong style='color: #D76A24;'>$roleLabel</strong></p>

                    <p>Pour accepter cette invitation et créer votre compte, cliquez sur le lien ci-dessous :</p>

                    <p style='margin: 30px 0;'>
                        <a href='$inviteUrl' style='display: inline-block; padding: 12px 24px; background-color: #0F4C5C; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;'>
                            Accepter l'invitation
                        </a>
                    </p>

                    <p style='color: #666; font-size: 12px;'>
                        Ce lien expire dans 7 jours. Si vous n'avez pas demandé cette invitation, ignorez cet email.
                    </p>

                    <hr style='border: none; border-top: 1px solid #ddd; margin: 30px 0;'>
                    <p style='color: #999; font-size: 12px;'>
                        TransportCI © 2026 - Tous droits réservés
                    </p>
                </div>
            </body>
        </html>
        ";
    }

    private function getRoleLabel(string $role): string
    {
        $labels = [
            'assistant' => 'Assistant (Super Admin)',
            'admin_ville' => 'Administrateur de Ville',
            'chef_gare' => 'Chef de Gare',
            'guichetier' => 'Agent Guichetier',
            'client' => 'Client',
            'agent' => 'Agent',
            'admin' => 'Administrateur',
        ];

        return $labels[$role] ?? ucfirst($role);
    }
}
