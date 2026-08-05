<?php

declare(strict_types=1);

/**
 * Front controller (bootstrap + router).
 *
 * Punto de entrada único de la aplicación. Document root del servidor
 * apunta a public/ (vhost barberia.local).
 *
 * Flujo:
 *   1. Carga el autoloader PSR-4 manual (src/autoload.php).
 *   2. Configura reporte de errores según APP_DEBUG (.env).
 *   3. Crea el SimpleEventBus y suscribe los listeners de Notification
 *      (se activan cuando exista el módulo Notification).
 *   4. Registra las rutas (config/routes.php).
 *   5. Captura la petición, la despacha y envía la respuesta.
 */

require dirname(__DIR__) . '/src/autoload.php';

use Barberia\Shared\Infrastructure\EventBus\SimpleEventBus;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Router;

// ── Entorno ──────────────────────────────────────────────────────────────
$envFile = dirname(__DIR__) . '/.env';
$env = is_file($envFile) ? (parse_ini_file($envFile, false, INI_SCANNER_RAW) ?: []) : [];

$debug = filter_var($env['APP_DEBUG'] ?? 'true', FILTER_VALIDATE_BOOL);

// Zona horaria: PHP debe coincidir con la del servidor MySQL. Sin esto PHP
// usa UTC y las fechas generadas con date() quedan 6h adelantadas respecto
// a NOW() de MySQL (se veían notificaciones "creadas" después de "leídas").
date_default_timezone_set((string) ($env['APP_TIMEZONE'] ?? 'America/El_Salvador'));

if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// ── Event bus (comunicación entre bounded contexts) ────────────────────
$eventBus = new SimpleEventBus();

// Suscripción de listeners de Notification (doc §6.2):
// AppointmentCreated/Cancelled/Rescheduled/Reassigned → notificaciones al barbero.
$notificationRepo = new \Barberia\Notification\Infrastructure\Repository\MySqlNotificationRepository();
$eventBus->subscribe(
    \Barberia\SchedulingBooking\Domain\Event\AppointmentCreated::class,
    new \Barberia\Notification\Application\EventListener\OnAppointmentCreated($notificationRepo)
);
$eventBus->subscribe(
    \Barberia\SchedulingBooking\Domain\Event\AppointmentCancelled::class,
    new \Barberia\Notification\Application\EventListener\OnAppointmentCancelled($notificationRepo)
);
$eventBus->subscribe(
    \Barberia\SchedulingBooking\Domain\Event\AppointmentRescheduled::class,
    new \Barberia\Notification\Application\EventListener\OnAppointmentRescheduled($notificationRepo)
);
$eventBus->subscribe(
    \Barberia\SchedulingBooking\Domain\Event\AppointmentReassigned::class,
    new \Barberia\Notification\Application\EventListener\OnAppointmentReassigned($notificationRepo)
);

// ── Canales EXTERNOS de notificación (email / WhatsApp) — opt-in por .env ──
// La notificación en BD (arriba) es la fuente de verdad; estos canales son
// "best effort". Ver Sistema_documentacion/modulos/03-notification.md.
$externalChannels = [];

if (filter_var($env['NOTIFY_EMAIL_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOL)) {
    $externalChannels[] = new \Barberia\Notification\Infrastructure\Channel\EmailChannel(
        (string) ($env['NOTIFY_EMAIL_FROM'] ?? 'Sistema Barberia <no-reply@barberia.local>')
    );
}

if (filter_var($env['NOTIFY_WHATSAPP_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOL)
    && ($env['WHATSAPP_TOKEN'] ?? '') !== ''
    && ($env['WHATSAPP_PHONE_ID'] ?? '') !== ''
) {
    $externalChannels[] = new \Barberia\Notification\Infrastructure\Channel\WhatsAppChannel(
        (string) $env['WHATSAPP_TOKEN'],
        (string) $env['WHATSAPP_PHONE_ID']
    );
}

if ($externalChannels !== []) {
    $externalListener = new \Barberia\Notification\Application\EventListener\NotifyBarberExternally(
        new \Barberia\Notification\Application\Service\ExternalNotifier(
            new \Barberia\BarberManagement\Infrastructure\Repository\MySqlBarberRepository(),
            $externalChannels
        )
    );

    foreach ([
        \Barberia\SchedulingBooking\Domain\Event\AppointmentCreated::class,
        \Barberia\SchedulingBooking\Domain\Event\AppointmentCancelled::class,
        \Barberia\SchedulingBooking\Domain\Event\AppointmentRescheduled::class,
        \Barberia\SchedulingBooking\Domain\Event\AppointmentReassigned::class,
    ] as $eventClass) {
        $eventBus->subscribe($eventClass, $externalListener);
    }
}

// ── Contenedor de servicios (compartidos entre bootstrap y controladores) ──
use Barberia\BarberManagement\Infrastructure\Repository\MySqlScheduleBlockRepository;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlServiceRepository;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlWorkingDayRepository;
use Barberia\Identity\Infrastructure\Repository\MySqlCustomerRepository;
use Barberia\Identity\Infrastructure\Repository\MySqlGuestCustomerRepository;
use Barberia\Identity\Infrastructure\Repository\MySqlUserRepository;
use Barberia\SchedulingBooking\Application\Service\AppointmentContextService;
use Barberia\SchedulingBooking\Infrastructure\Repository\MySqlAppointmentHistoryRepository;
use Barberia\SchedulingBooking\Infrastructure\Repository\MySqlAppointmentReadModel;
use Barberia\SchedulingBooking\Infrastructure\Repository\MySqlAppointmentRepository;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;

$appointmentRepo      = new MySqlAppointmentRepository();
$workingDaysRepo      = new MySqlWorkingDayRepository();
$blocksRepo           = new MySqlScheduleBlockRepository();
$servicesRepo         = new MySqlServiceRepository();

Container::set('eventBus', $eventBus);
Container::set('db.transaction', new \Barberia\Shared\Infrastructure\Database\PdoTransactionRunner());
Container::set('appointments.repository', $appointmentRepo);
Container::set('appointments.history', new MySqlAppointmentHistoryRepository());
Container::set('appointments.readModel', new MySqlAppointmentReadModel());
Container::set('barbermanagement.workingDays', $workingDaysRepo);
Container::set('barbermanagement.blocks', $blocksRepo);
Container::set('barbermanagement.services', $servicesRepo);
Container::set('notifications.repository', $notificationRepo);
Container::set('scheduling.context', new AppointmentContextService($workingDaysRepo, $blocksRepo, $appointmentRepo));

// ── Identity (módulo 04) ──────────────────────────────────────────────────
Container::set('identity.customers', new MySqlCustomerRepository());
Container::set('identity.guests', new MySqlGuestCustomerRepository());
Container::set('identity.users', new MySqlUserRepository());

// ── Sesión y protección del panel ───────────────────────────────────────
\Barberia\Shared\Infrastructure\Auth\StaffSession::start();

$request = Request::capture();

// Middleware: todo /panel/* exige sesión de staff (excepto el login).
$path = $request->path();
if (str_starts_with($path, '/panel') && $path !== '/panel/login') {
    $authRedirect = \Barberia\Shared\Infrastructure\Auth\StaffSession::requireAuth();
    if ($authRedirect !== null) {
        $authRedirect->send();
        exit;
    }
}

// ── Router ──────────────────────────────────────────────────────────────
$router = new Router();
$routes = require dirname(__DIR__) . '/config/routes.php';
$routes($router);

// ── Despacho ────────────────────────────────────────────────────────────
try {
    $response = $router->dispatch($request);
} catch (\Throwable $e) {
    $response = $debug
        ? \Barberia\Shared\Infrastructure\Http\Response::json([
            'error'   => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
            'trace'   => $e->getTraceAsString(),
        ], 500)
        : \Barberia\Shared\Infrastructure\Http\Response::error('Error interno del servidor', 500);
}

$response->send();
