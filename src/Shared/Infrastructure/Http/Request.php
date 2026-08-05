<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Http;

/**
 * Abstracción de la petición HTTP entrante.
 *
 * Envuelve superglobales ($_GET, $_POST, $_SERVER, $_COOKIE) para que los
 * controladores no dependan de ellas directamente (más fácil de testear).
 */
final class Request
{
    /** @var array<string, mixed> */
    private array $query;

    /** @var array<string, mixed> */
    private array $body;

    /** @var array<string, mixed> */
    private array $cookies;

    /** @var array<string, string> */
    private array $server;

    private function __construct(array $query, array $body, array $cookies, array $server)
    {
        $this->query   = $query;
        $this->body    = $body;
        $this->cookies = $cookies;
        $this->server  = $server;
    }

    public static function capture(): self
    {
        return new self($_GET, $_POST, $_COOKIE, $_SERVER);
    }

    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Ruta solicitada, sin query string, con "/" inicial.
     * Ej: "/clientes/barberos", "/panel/login"
     */
    public function path(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';

        // Quitar query string
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // Quitar la base del script (si el proyecto vive bajo /barberia/public).
        // Solo cuando SCRIPT_NAME apunta realmente al front controller: bajo
        // el servidor embebido de PHP (php -S con router script) SCRIPT_NAME
        // es la URL solicitada y recortar su dirname rompería el enrutado.
        $scriptName = str_replace('\\', '/', $this->server['SCRIPT_NAME'] ?? '');

        if (basename($scriptName) === 'index.php') {
            $base = rtrim(dirname($scriptName), '/');

            if ($base !== '' && str_starts_with($path, $base)) {
                $path = substr($path, strlen($base));
            }
        }

        return $path === '' ? '/' : $path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function cookie(string $key, mixed $default = null): mixed
    {
        return $this->cookies[$key] ?? $default;
    }
}
