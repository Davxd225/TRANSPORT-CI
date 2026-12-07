<?php
declare(strict_types=1);

if (class_exists('Database', false)) {
    return;
}

function loadEnvironment(): void
{
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        if (preg_match('/^\s*[#;]/', $line)) {
            continue;
        }

        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '=') === false) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $trimmed, 2));
        $key = strtoupper($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");

        if ($value === '') {
            continue;
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

loadEnvironment();

class Database
{
    private static ?self $instance = null;
    private ?PDO $connection = null;

    private function __construct()
    {
        $host = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? '3306';
        $dbname = $_ENV['DB_NAME'] ?? $_SERVER['DB_NAME'] ?? 'transport-ci';
        $username = $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? $_SERVER['DB_PASSWORD'] ?? '';

        try {
            $this->connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $exception) {
            error_log('Database connection error: ' . $exception->getMessage());
            throw new RuntimeException('Erreur de connexion à la base de données.');
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}