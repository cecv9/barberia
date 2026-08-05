<?php

declare(strict_types=1);

use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\Router;

/**
 * Registro de rutas de la aplicación.
 *
 * Cada bounded context registra aquí sus rutas a medida que se implementa.
 * Patrones de handler:
 *   - callable: function (Request $req): Response
 *   - "Contexto\\...\\Controller@metodo"  (resuelto por PSR-4)
 *
 * Rutas pendientes (módulos futuros):
 *   /citas                         POST  Crear cita (Scheduling/Booking)
 *   /citas/{bookingCode}           GET   Detalle / gestión invitado
 *   /citas/{id}/cancelar           POST  Cancelar (cliente)
 *   /citas/{id}/reagendar          POST  Reagendar (cliente)
 *   /panel/barbero/agenda          GET   Agenda del barbero
 *   /panel/barbero/notificaciones  GET   Notificaciones
 *   /panel/admin/citas             GET   Todas las citas
 */
return static function (Router $router): void {
    // ── Público (cliente) ──────────────────────────────────────────────
    $router->get('/', static function (Request $request): Response {
        ob_start();
        include dirname(__DIR__) . '/templates/client/home.php';
        $content = (string) ob_get_clean();

        return Response::html($content);
    });

    $router->get('/barberos', 'BarberManagement\\Infrastructure\\Http\\Controller\\PublicBarberController@index');

    // ── Agendamiento (Scheduling/Booking — core domain) ─────────────────
    $router->get('/agendar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AppointmentController@bookingForm');
    $router->post('/citas', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AppointmentController@create');
    $router->get('/citas/{bookingCode}', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AppointmentController@confirmation');
    $router->post('/citas/{bookingCode}/cancelar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AppointmentController@cancel');
    $router->get('/citas/{bookingCode}/reagendar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AppointmentController@rescheduleForm');
    $router->post('/citas/{bookingCode}/reagendar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AppointmentController@reschedule');

    // ── API JSON de disponibilidad (grilla de 30 min — doc §9) ──────────
    $router->get('/api/barberos/{id}/disponibilidad', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AvailabilityController@availability');

    // ── Panel del barbero (agenda + completar/no-show) ──────────────────
    $router->get('/panel/barbero/agenda', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\BarberAgendaController@agenda');
    $router->post('/panel/barbero/citas/{id}/completar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\BarberAgendaController@complete');
    $router->post('/panel/barbero/citas/{id}/no-show', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\BarberAgendaController@noShow');

    // ── Notificaciones del barbero (módulo Notification) ─────────────────
    $router->get('/panel/barbero/notificaciones', 'Notification\\Infrastructure\\Http\\Controller\\NotificationController@index');
    $router->get('/panel/barbero/notificaciones/contador', 'Notification\\Infrastructure\\Http\\Controller\\NotificationController@unreadCount');
    $router->get('/panel/barbero/notificaciones/stream', 'Notification\\Infrastructure\\Http\\Controller\\NotificationController@stream');
    $router->post('/panel/barbero/notificaciones/{id}/leida', 'Notification\\Infrastructure\\Http\\Controller\\NotificationController@markRead');
    $router->post('/panel/barbero/notificaciones/leidas-todas', 'Notification\\Infrastructure\\Http\\Controller\\NotificationController@markAllRead');

    // ── Panel admin — citas (todas) + reasignación (reglas #15/#16) ─────
    $router->get('/panel/admin/citas', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AdminAppointmentsController@index');
    $router->get('/panel/admin/citas/{id}/reasignar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AdminAppointmentsController@reassignForm');
    $router->post('/panel/admin/citas/{id}/reasignar', 'SchedulingBooking\\Infrastructure\\Http\\Controller\\AdminAppointmentsController@reassign');

    // ── Health check (verifica autoload + config + conexión PDO) ────────
    $router->get('/health', static function (Request $request): Response {
        try {
            $pdo = \Barberia\Shared\Infrastructure\Database\Connection::get();
            $pdo->query('SELECT 1');
            $db = 'ok';
        } catch (\Throwable $e) {
            $db = 'error: ' . $e->getMessage();
        }

        return Response::json([
            'app'    => 'Sistema Barbería',
            'status' => 'ok',
            'db'     => $db,
            'php'    => PHP_VERSION,
        ]);
    });

    // ── Autenticación de clientes (Identity) ────────────────────────────
    $router->get('/registro', 'Identity\\Infrastructure\\Http\\Controller\\CustomerAuthController@showRegister');
    $router->post('/registro', 'Identity\\Infrastructure\\Http\\Controller\\CustomerAuthController@register');
    $router->get('/login', 'Identity\\Infrastructure\\Http\\Controller\\CustomerAuthController@showLogin');
    $router->post('/login', 'Identity\\Infrastructure\\Http\\Controller\\CustomerAuthController@login');
    $router->post('/logout', 'Identity\\Infrastructure\\Http\\Controller\\CustomerAuthController@logout');
    $router->get('/mi-cuenta', 'Identity\\Infrastructure\\Http\\Controller\\CustomerAuthController@account');

    // ── Autenticación de staff (admin/barbero — Identity) ────────────────
    $router->get('/panel/login', 'Identity\\Infrastructure\\Http\\Controller\\StaffAuthController@showLogin');
    $router->post('/panel/login', 'Identity\\Infrastructure\\Http\\Controller\\StaffAuthController@login');
    $router->post('/panel/logout', 'Identity\\Infrastructure\\Http\\Controller\\StaffAuthController@logout');

    // ── Panel admin — Barber Management ─────────────────────────────────
    $router->get('/panel', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@dashboard');

    // Barberos
    $router->get('/panel/barberos', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@index');
    $router->post('/panel/barberos', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@store');
    $router->get('/panel/barberos/{id}/editar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@edit');
    $router->post('/panel/barberos/{id}/editar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@update');
    $router->post('/panel/barberos/{id}/desactivar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@deactivate');
    $router->post('/panel/barberos/{id}/activar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@reactivate');

    // Servicios (por barbero)
    $router->post('/panel/barberos/{id}/servicios', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@storeService');
    $router->post('/panel/barberos/{id}/servicios/{serviceId}/actualizar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@updateService');
    $router->post('/panel/barberos/{id}/servicios/{serviceId}/toggle', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@toggleService');

    // Horarios (días laborales)
    $router->post('/panel/barberos/{id}/horarios', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@storeWorkingDay');
    $router->post('/panel/barberos/{id}/horarios/{dayId}/actualizar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@updateWorkingDay');
    $router->post('/panel/barberos/{id}/horarios/{dayId}/eliminar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@deleteWorkingDay');

    // Bloqueos de horario
    $router->post('/panel/barberos/{id}/bloqueos', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@storeBlock');
    $router->post('/panel/barberos/{id}/bloqueos/{blockId}/eliminar', 'BarberManagement\\Infrastructure\\Http\\Controller\\AdminBarberController@deleteBlock');
};
