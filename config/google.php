<?php

declare(strict_types=1);

function googleClientId(): string
{
    $clientId = getenv('GOOGLE_CLIENT_ID') ?: ($_SERVER['GOOGLE_CLIENT_ID'] ?? '');

    if ($clientId === '' && is_file(__DIR__ . '/google.local.php')) {
        $localConfig = require __DIR__ . '/google.local.php';
        $clientId = is_array($localConfig) ? (string) ($localConfig['client_id'] ?? '') : '';
    }

    if (!is_string($clientId) || $clientId === '') {
        throw new RuntimeException('GOOGLE_CLIENT_ID n’est pas configuré.');
    }

    return $clientId;
}