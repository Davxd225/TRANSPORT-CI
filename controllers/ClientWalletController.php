<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/ClientWallet.php';

class ClientWalletController
{
    private ClientWallet $walletModel;

    public function __construct()
    {
        $this->walletModel = new ClientWallet();
    }

    public function get(array $user): void
    {
        try {
            $wallet = $this->walletModel->getForClient((int) $user['id']);
            $this->respond(200, ['success' => true, 'data' => $wallet]);
        } catch (Throwable $exception) {
            error_log('Client wallet lookup failed: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'Impossible de charger le portefeuille. Vérifiez que la migration du portefeuille est appliquée.',
            ]);
        }
    }

    public function rechargeUnavailable(): void
    {
        $this->respond(503, [
            'success' => false,
            'message' => 'La recharge est indisponible tant qu’une passerelle de paiement n’est pas configurée.',
        ]);
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
