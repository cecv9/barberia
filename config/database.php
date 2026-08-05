<?php

declare(strict_types=1);

/**
 * Configuración de base de datos.
 *
 * Lee las variables del archivo .env (raíz del proyecto) y devuelve un array
 * consumido por Barberia\Shared\Infrastructure\Database\Connection.
 *
 * @return array{host: string, port: string, name: string, user: string, pass: string, charset: string}
 */
$envFile = dirname(__DIR__) . '/.env';
$env = [];

if (is_file($envFile)) {
    $parsed = parse_ini_file($envFile, false, INI_SCANNER_RAW);
    $env = is_array($parsed) ? $parsed : [];
}

return [
    'host'    => $env['DB_HOST'] ?? 'localhost',
    'port'    => $env['DB_PORT'] ?? '3306',
    'name'    => $env['DB_NAME'] ?? 'barberia',
    'user'    => $env['DB_USER'] ?? 'root',
    'pass'    => $env['DB_PASS'] ?? '',
    'charset' => $env['DB_CHARSET'] ?? 'utf8mb4',
];
