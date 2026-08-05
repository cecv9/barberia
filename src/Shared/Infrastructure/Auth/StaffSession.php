<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Auth;

use Barberia\Shared\Infrastructure\Http\Response;

/**
 * Sesión del staff (admin/barbero) basada en $_SESSION.
 *
 * NOTA DE ARQUITECTURA: la autenticación de staff pertenece al bounded context
 * Identity (módulo 04). Esta clase es el mecanismo de sesión compartido;
 * los controladores de login de BarberManagement la usan hasta que Identity
 * se implemente (ver Sistema_documentacion/modulos/02-barber-management.md).
 */
final class StaffSession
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
        return isset($_SESSION['staff']['id']);
    }

    /** @param array{id: int, name: string, role: string, barber_id: ?int} $user */
    public static function login(array $user): void
    {
        $_SESSION['staff'] = $user;
        session_regenerate_id(true);
    }

    /** @return array{id: int, name: string, role: string, barber_id: ?int}|null */
    public static function user(): ?array
    {
        return $_SESSION['staff'] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION['staff']['role'] ?? null;
    }

    public static function logout(): void
    {
        unset($_SESSION['staff']);
        session_regenerate_id(true);
    }

    /**
     * Middleware mínimo: si no hay sesión devuelve una Response de redirección
     * al login; si hay sesión devuelve null (continuar).
     */
    public static function requireAuth(): ?Response
    {
        if (!self::isLoggedIn()) {
            return Response::redirect('/panel/login');
        }

        return null;
    }

    /**
     * Middleware de rol: devuelve Response 403 si el rol no está permitido.
     * @param string ...$roles roles permitidos (ej. 'admin', 'barbero')
     */
    public static function requireRole(string ...$roles): ?Response
    {
        $role = self::role();

        if ($role === null || !in_array($role, $roles, true)) {
            return Response::error('Acceso denegado: no tienes permiso para esta sección', 403);
        }

        return null;
    }
}
