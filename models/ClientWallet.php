<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class ClientWallet
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getForClient(int $clientId): array
    {
        $createWallet = $this->pdo->prepare(
            'INSERT INTO client_wallet (client_id, balance)
             VALUES (:client_id, 0)
             ON DUPLICATE KEY UPDATE client_id = VALUES(client_id)'
        );
        $createWallet->execute([':client_id' => $clientId]);

        $walletQuery = $this->pdo->prepare(
            'SELECT id, balance, updated_at
             FROM client_wallet
             WHERE client_id = :client_id
             LIMIT 1'
        );
        $walletQuery->execute([':client_id' => $clientId]);
        $wallet = $walletQuery->fetch(PDO::FETCH_ASSOC);
        if (!$wallet) {
            throw new RuntimeException('Le portefeuille du client est introuvable.');
        }

        $historyQuery = $this->pdo->prepare(
            'SELECT id, transaction_type, amount, status, description, created_at, completed_at
             FROM client_wallet_transactions
             WHERE wallet_id = :wallet_id
             ORDER BY created_at DESC, id DESC
             LIMIT 50'
        );
        $historyQuery->execute([':wallet_id' => (int) $wallet['id']]);

        return [
            'balance' => (string) $wallet['balance'],
            'updated_at' => $wallet['updated_at'],
            'transactions' => $historyQuery->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
}
