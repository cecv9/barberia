<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Database;

use PDO;

/**
 * Conexión PDO única (singleton) para toda la aplicación.
 *
 * La configuración se lee desde config/database.php (que a su vez lee .env).
 * Todas las capas de Infrastructure que necesiten base de datos pasan por
 * Connection::get() — nunca se crean conexiones sueltas en los controladores.
 */
final class Connection
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $config = require dirname(__DIR__, 4) . '/config/database.php';

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['name'],
                $config['charset']
            );

            self::$pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }
}
