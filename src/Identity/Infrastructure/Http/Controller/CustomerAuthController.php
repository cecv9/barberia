<?php

declare(strict_types=1);

namespace Barberia\Identity\Infrastructure\Http\Controller;

use Barberia\Identity\Application\Command\LoginCustomerHandler;
use Barberia\Identity\Application\Command\RegisterCustomerHandler;
use Barberia\Shared\Infrastructure\Auth\Csrf;
use Barberia\Shared\Infrastructure\Auth\CustomerSession;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Flash;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Autenticación del CLIENTE registrado (módulo Identity).
 *
 * Rutas:
 *  GET  /registro   → formulario de registro
 *  POST /registro   → crear cuenta (phone/email únicos, contraseña hasheada)
 *  GET  /login      → formulario de login (teléfono o email + contraseña — #17)
 *  POST /login      → validar e iniciar sesión
 *  POST /logout     → cerrar sesión de cliente
 *  GET  /mi-cuenta  → perfil + historial de citas (historia cliente #10)
 */
final class CustomerAuthController
{
    public function showRegister(Request $request): Response
    {
        if (CustomerSession::isLoggedIn()) {
            return Response::redirect('/mi-cuenta');
        }

        return ViewRenderer::render('client/register');
    }

    public function register(Request $request): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/registro');
        }

        try {
            $name     = trim((string) $request->input('nombre', ''));
            $phone    = trim((string) $request->input('telefono', ''));
            $email    = trim((string) $request->input('email', ''));
            $password = (string) $request->input('password', '');

            if ($name === '' || $phone === '' || $email === '' || $password === '') {
                throw new InvalidArgumentException('Completa todos los campos.');
            }

            $customer = (new RegisterCustomerHandler(Container::get('identity.customers')))(
                $name,
                $phone,
                $email,
                $password
            );

            CustomerSession::login([
                'id'    => (int) $customer->id(),
                'name'  => $customer->name(),
                'phone' => $customer->phone(),
                'email' => $customer->email(),
            ]);

            Flash::set('success', 'Cuenta creada. ¡Bienvenido, ' . $customer->name() . '!');

            return Response::redirect('/mi-cuenta');
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/registro');
    }

    public function showLogin(Request $request): Response
    {
        if (CustomerSession::isLoggedIn()) {
            return Response::redirect('/mi-cuenta');
        }

        // Solo login de cliente: el acceso del personal NO se enlaza aquí
        // (ver templates/admin/login.php y /panel/login).
        return ViewRenderer::render('client/login', [
            'next' => (string) $request->query('next', '/mi-cuenta'),
        ]);
    }

    public function login(Request $request): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/login');
        }

        try {
            $identifier = trim((string) $request->input('identificador', ''));
            $password   = (string) $request->input('password', '');

            if ($identifier === '' || $password === '') {
                throw new InvalidArgumentException('Ingresa tu teléfono o email y tu contraseña.');
            }

            $customer = (new LoginCustomerHandler(Container::get('identity.customers')))($identifier, $password);

            CustomerSession::login([
                'id'    => (int) $customer->id(),
                'name'  => $customer->name(),
                'phone' => $customer->phone(),
                'email' => $customer->email(),
            ]);

            Flash::set('success', '¡Hola de nuevo, ' . $customer->name() . '!');

            // Volver a la página desde la que se pidió login, si existe.
            // Solo rutas internas: '/x...' pero NUNCA '//host' ni '/\host'
            // (open redirect por URL protocolo-relativa).
            $next = trim((string) $request->input('next', ''));
            $dest = preg_match('#^/(?![/\\\\])#', $next) === 1 ? $next : '/mi-cuenta';

            return Response::redirect($dest);
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/login');
    }

    public function logout(Request $request): Response
    {
        if (Csrf::verify($request->input('_token'))) {
            CustomerSession::logout();
        }

        return Response::redirect('/');
    }

    public function account(Request $request): Response
    {
        $auth = CustomerSession::requireAuth();
        if ($auth !== null) {
            return $auth;
        }

        $customer = CustomerSession::user();
        $appointments = Container::get('appointments.readModel')->getByCustomer((int) $customer['id']);

        return ViewRenderer::render('client/account', [
            'customer'     => $customer,
            'appointments' => $appointments,
        ]);
    }
}
