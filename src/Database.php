<?php
declare(strict_types=1);

/**
 * Reusable PDO wrapper for System 1 (inventory_db ONLY).
 * This class must never be pointed at category_service_db - category data
 * is fetched exclusively through System 2's HTTP API (see ApiClient.php).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function conn(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = getenv('DB_HOST') ?: 'mysql';   // service name, never localhost
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'inventory_db';
        $user = getenv('DB_USER') ?: 'it302user';
        $pass = getenv('DB_PASS') ?: '';

        try {
            self::$pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed.');
        }

        return self::$pdo;
    }
}
