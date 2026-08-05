<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Auth;

use Barberia\Shared\Infrastructure\Http\Response;

/**
 * Sesión del CLIENTE registrado (basada en $_SESSION).
 *
 * Complementa a StaffSession (staff/admin-barbero). El cliente logueado
 * agenda con su cuenta (booker_type=customer) y gestiona sus citas sin
 * reintroducir el teléfono.
 */
final class CustomerSession
{
    private function __construct()
    {
    }

    public static function start(): void
    {
        Session::start();
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['customer']['id']);
    }

    /** @param array{id: int, name: string, phone: string, email: string} $customer */
    public static function login(array $customer): void
    {
        $_SESSION['customer'] = $customer;
        session_regenerate_id(true);
    }

    /** @return array{id: int, name: string, phone: string, email: string}|null */
    public static function user(): ?array
    {
        return $_SESSION['customer'] ?? null;
    }

    public static function logout(): void
    {
        unset($_SESSION['customer']);
        session_regenerate_id(true);
    }

    /** Middleware: devuelve Response de redirección si no hay sesión de cliente. */
    public static function requireAuth(?string $redirectTo = '/login'): ?Response
    {
        if (!self::isLoggedIn()) {
            return Response::redirect($redirectTo);
        }

        return null;
    }
}
