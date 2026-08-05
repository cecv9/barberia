<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Http;

use Barberia\Shared\Infrastructure\Auth\Session;

/**
 * Mensajes flash de una sola petición (éxito/error) para la UI.
 *
 * El controlador guarda con Flash::set('success'|'error', 'mensaje') antes de
 * redirigir; la vista lee y borra con Flash::pull().
 */
final class Flash
{
    private function __construct()
    {
    }

    public static function set(string $type, string $message): void
    {
        Session::start();
        $_SESSION['flash'][$type] = $message;
    }

    /** Devuelve los mensajes pendientes y los borra. @return array<string, string> */
    public static function pull(): array
    {
        Session::start();

        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $messages;
    }
}
