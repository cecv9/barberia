<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Auth;

/**
 * Arranque centralizado de la sesión PHP con cookies endurecidas.
 *
 * TODAS las clases que necesiten $_SESSION (Csrf, Flash, StaffSession,
 * CustomerSession) deben pasar por Session::start() — nunca llamar a
 * session_start() directamente. Así las garantías de seguridad de la cookie
 * (httponly, samesite, secure, strict mode) se aplican en un único lugar.
 */
final class Session
{
    private function __construct()
    {
    }

    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        // Rechazar ids de sesión no generados por el servidor (fijación de sesión).
        ini_set('session.use_strict_mode', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            // 'secure' solo si la petición llegó por HTTPS; en local (http) la
            // cookie seguiría funcionando. En producción SIEMPRE debe haber TLS.
            'secure'   => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}
