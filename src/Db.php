<?php

namespace App;

use PDO;
use PDOException;

/**
 * Db: creates and returns a PDO connection to MySQL.
 */
class Db
{
    /**
     * Create a PDO connection using config/db.php settings.
     */
    public static function getConnection(): PDO
    {
        $configPath = dirname(__DIR__) . '/config/db.php';
        $dbConfig = require $configPath;

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $dbConfig['host'],
            $dbConfig['port'],
            $dbConfig['database'],
            $dbConfig['charset']
        );

        try {
            return new PDO(
                $dsn,
                $dbConfig['username'],
                $dbConfig['password'],
                $dbConfig['options'] ?? []
            );
        } catch (PDOException $e) {
            throw new PDOException('Failed to connect to MySQL: ' . $e->getMessage(), (int)$e->getCode());
        }
    }
}
?>

