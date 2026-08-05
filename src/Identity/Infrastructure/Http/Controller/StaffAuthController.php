<?php

declare(strict_types=1);

namespace Barberia\Identity\Infrastructure\Http\Controller;

use Barberia\Identity\Application\Command\LoginStaffHandler;
use Barberia\Shared\Infrastructure\Auth\Csrf;
use Barberia\Shared\Infrastructure\Auth\StaffSession;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Flash;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;
use DomainException;
use InvalidArgumentException;

/**
 * Autenticación del STAFF (admin/barbero) — módulo Identity (regla #21).
 *
 * Consolidado aquí desde BarberManagement (donde vivía como AuthController
 * temporal). Usa el repositorio de User (Identity) y StaffSession (Shared).
 *
 * Rutas:
 *  GET  /panel/login  → formulario
 *  POST /panel/login  → validar email + contraseña (users.active=1)
 *  POST /panel/logout → cerrar sesión de staff
 */
final class StaffAuthController
{
    /**
     * Página de inicio según el rol: el dashboard (/panel) es solo de admin;
     * el barbero aterriza en su agenda (antes recibía un 403).
     */
    private static function homeFor(?string $role): string
    {
        return $role === 'barbero' ? '/panel/barbero/agenda' : '/panel';
    }

    public function showLogin(Request $request): Response
    {
        if (StaffSession::isLoggedIn()) {
            return Response::redirect(self::homeFor(StaffSession::role()));
        }

        return ViewRenderer::render('admin/login');
    }

    public function login(Request $request): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido. Intenta de nuevo.');
            return Response::redirect('/panel/login');
        }

        $email    = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            Flash::set('error', 'Ingresa email y contraseña.');
            return Response::redirect('/panel/login');
        }

        try {
            $user = (new LoginStaffHandler(Container::get('identity.users')))($email, $password);
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', 'Credenciales incorrectas.');
            return Response::redirect('/panel/login');
        }

        StaffSession::login($user);

        Flash::set('success', 'Bienvenido, ' . $user['name'] . '.');

        return Response::redirect(self::homeFor($user['role'] ?? null));
    }

    public function logout(Request $request): Response
    {
        if (Csrf::verify($request->input('_token'))) {
            StaffSession::logout();
        }

        return Response::redirect('/panel/login');
    }
}
