<?php

namespace ORM;

use PDO;
use PDOException;
use function ORM\Helpers\env;

class Database
{
    private static ?PDO $connection = null;

    /**
     * Establish a database connection
     */
    public static function connect(): void
    {
        if (self::$connection) {
            return;
        }

        $host = env('DB_HOST', '127.0.0.1');
        $db   = env('DB_NAME');
        $user = env('DB_USER');
        $pass = env('DB_PASS');
        $port = env('DB_PORT', '3306');


        if (!$db || !$user) {
            throw new \Exception("Database credentials missing in .env");
        }

        try {
            self::$connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }

    /**
     * Get the PDO database connection  
     * @return PDO
     */
    public static function getConnection(): PDO
    {
        if (!self::$connection) {
            self::connect();
        }

        return self::$connection;
    }
}
