<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Auth;

/**
 * Tokens CSRF para formularios POST.
 *
 * Uso en vistas: <?= Csrf::field() ?> dentro del <form>.
 * Uso en controladores: Csrf::verify($request->input('_token')).
 */
final class Csrf
{
    private function __construct()
    {
    }

    public static function token(): string
    {
        Session::start();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /** Devuelve el input hidden listo para insertar en un form. */
    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES) . '">';
    }

    public static function verify(?string $token): bool
    {
        Session::start();

        $valid = is_string($token)
            && $token !== ''
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);

        // Rotación: un token usado deja de ser válido; el siguiente formulario
        // renderizado obtiene uno nuevo (limita la ventana de un token filtrado).
        if ($valid) {
            unset($_SESSION['csrf_token']);
        }

        return $valid;
    }
}
