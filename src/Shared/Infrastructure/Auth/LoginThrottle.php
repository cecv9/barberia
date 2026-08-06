<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Auth;

/**
 * Límite de intentos de login fallidos (fuerza bruta).
 *
 * Almacena contadores en archivos bajo sys_get_temp_dir() (no en la sesión
 * del atacante, que podría limpiar la cookie y reiniciar el contador).
 *
 * Uso típico (staff):
 *   $key = LoginThrottle::key($ip, $email);
 *   if (LoginThrottle::isBlocked($key)) { ... }
 *   // fallo → LoginThrottle::hit($key);
 *   // éxito → LoginThrottle::clear($key);
 */
final class LoginThrottle
{
    /** Intentos fallidos permitidos dentro de la ventana. */
    public const MAX_ATTEMPTS = 5;

    /** Ventana / bloqueo en segundos (15 minutos). */
    public const WINDOW_SECONDS = 900;

    private function __construct()
    {
    }

    public static function key(string $ip, string $identifier): string
    {
        $id = mb_strtolower(trim($identifier));

        return hash('sha256', $ip . '|' . $id);
    }

    public static function isBlocked(string $key): bool
    {
        $state = self::read($key);
        if ($state === null) {
            return false;
        }

        if ($state['count'] < self::MAX_ATTEMPTS) {
            return false;
        }

        // Sigue bloqueado si el último fallo está dentro de la ventana.
        return (time() - $state['first']) < self::WINDOW_SECONDS;
    }

    /** Segundos restantes de bloqueo (0 si no está bloqueado). */
    public static function retryAfterSeconds(string $key): int
    {
        $state = self::read($key);
        if ($state === null || $state['count'] < self::MAX_ATTEMPTS) {
            return 0;
        }

        $remaining = self::WINDOW_SECONDS - (time() - $state['first']);

        return max(0, $remaining);
    }

    public static function hit(string $key): void
    {
        $now   = time();
        $state = self::read($key);

        if ($state === null || ($now - $state['first']) >= self::WINDOW_SECONDS) {
            $state = ['count' => 1, 'first' => $now];
        } else {
            $state['count']++;
        }

        self::write($key, $state);
    }

    public static function clear(string $key): void
    {
        $path = self::path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** @return array{count:int, first:int}|null */
    private static function read(string $key): ?array
    {
        $path = self::path($key);
        if (!is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['count'], $data['first'])) {
            return null;
        }

        $count = (int) $data['count'];
        $first = (int) $data['first'];

        // Ventana expirada → tratar como limpio.
        if ((time() - $first) >= self::WINDOW_SECONDS) {
            @unlink($path);

            return null;
        }

        return ['count' => $count, 'first' => $first];
    }

    /** @param array{count:int, first:int} $state */
    private static function write(string $key, array $state): void
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }

        $path = self::path($key);
        $json = json_encode($state, JSON_THROW_ON_ERROR);
        @file_put_contents($path, $json, LOCK_EX);
        @chmod($path, 0600);
    }

    private static function dir(): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'barberia-login-throttle';
    }

    private static function path(string $key): string
    {
        // Solo hex del sha256 → path seguro.
        $safe = preg_replace('/[^a-f0-9]/', '', $key) ?? '';

        return self::dir() . DIRECTORY_SEPARATOR . $safe . '.json';
    }
}
