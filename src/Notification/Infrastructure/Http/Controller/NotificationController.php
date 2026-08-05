<?php

declare(strict_types=1);

namespace Barberia\Notification\Infrastructure\Http\Controller;

use Barberia\Notification\Application\Command\MarkAllAsReadHandler;
use Barberia\Notification\Application\Command\MarkAsReadHandler;
use Barberia\Notification\Application\Query\ListNotificationsHandler;
use Barberia\Shared\Infrastructure\Auth\Csrf;
use Barberia\Shared\Infrastructure\Auth\StaffSession;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Flash;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;
use DomainException;

/**
 * Panel de notificaciones del barbero (módulo Notification).
 *
 * Rutas:
 *  GET  /panel/barbero/notificaciones            (rol: barbero)
 *  GET  /panel/barbero/notificaciones/contador   (rol: barbero — JSON, polling)
 *  POST /panel/barbero/notificaciones/{id}/leida (rol: barbero)
 *  POST /panel/barbero/notificaciones/leidas-todas (rol: barbero)
 */
final class NotificationController
{
    /**
     * Stream SSE (Server-Sent Events) del contador de no leídas — TIEMPO REAL.
     *
     * El navegador abre GET /panel/barbero/notificaciones/stream con
     * EventSource; esta conexión queda abierta ~25s y emite `data: {"count":N}`
     * cada vez que el contador cambia (se revisa cada 2s). Al cerrarse, el
     * EventSource del navegador reconecta solo (cabecera `retry`).
     *
     * Detalles importantes de implementación:
     *  - session_write_close() ANTES del bucle: PHP bloquea el archivo de
     *    sesión por petición; sin esto, la conexión abierta CONGELARÍA toda
     *    la navegación del panel en la misma sesión.
     *  - No usa ViewHelpers::unreadNotificationsCount() porque esa función
     *    cachea por petición y aquí necesitamos re-consultar en cada ciclo.
     *  - La ventana de 25s evita chocar con max_execution_time (30s).
     */
    public function stream(Request $request): Response
    {
        $user = StaffSession::user();

        if (($user['role'] ?? '') !== 'barbero' || empty($user['barber_id'])) {
            return Response::json(['error' => 'Solo disponible para el barbero'], 403);
        }

        $barberId = (int) $user['barber_id'];

        // Liberar el lock de sesión: imprescindible para no bloquear el panel.
        session_write_close();

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no'); // nginx: no bufferizar

        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1'); // mod_deflate rompería el streaming
        }
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }

        echo "retry: 3000\n\n"; // si se corta, el navegador reintenta a los 3s
        flush();

        $stmt = \Barberia\Shared\Infrastructure\Database\Connection::get()->prepare(
            "SELECT COUNT(*) FROM notifications WHERE barber_id = ? AND status = 'unread'"
        );

        $lastCount = null;
        $deadline  = time() + 25;

        while (time() < $deadline) {
            $stmt->execute([$barberId]);
            $count = (int) $stmt->fetchColumn();

            if ($count !== $lastCount) {
                echo 'data: {"count":' . $count . "}\n\n";
                $lastCount = $count;
            } else {
                echo ": ping\n\n"; // comentario SSE: mantiene viva la conexión
            }
            flush();

            if (connection_aborted()) {
                break;
            }

            sleep(2);
        }

        // La respuesta ya se emitió en streaming; no hay Response que devolver.
        exit;
    }

    /**
     * Contador de no leídas en JSON — fallback de polling para navegadores
     * sin EventSource (assets/js/panel-notifications.js).
     */
    public function unreadCount(Request $request): Response
    {
        $user = StaffSession::user();

        if (($user['role'] ?? '') !== 'barbero' || empty($user['barber_id'])) {
            return Response::json(['error' => 'Solo disponible para el barbero'], 403);
        }

        return Response::json([
            'count' => \Barberia\Shared\Infrastructure\Http\ViewHelpers::unreadNotificationsCount(
                (int) $user['barber_id']
            ),
        ]);
    }

    public function index(Request $request): Response
    {
        $user = StaffSession::user();

        if (($user['role'] ?? '') !== 'barbero' || empty($user['barber_id'])) {
            Flash::set('error', 'Las notificaciones son solo para el panel del barbero.');
            return Response::redirect('/panel');
        }

        $notifications = (new ListNotificationsHandler(
            Container::get('notifications.repository')
        ))((int) $user['barber_id']);

        return ViewRenderer::render('barber/notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, int $id): Response
    {
        $user = StaffSession::user();

        if (($user['role'] ?? '') !== 'barbero' || empty($user['barber_id'])) {
            Flash::set('error', 'Operación solo para el barbero.');
            return Response::redirect('/panel');
        }

        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/panel/barbero/notificaciones');
        }

        try {
            (new MarkAsReadHandler(Container::get('notifications.repository')))($id, (int) $user['barber_id']);
            Flash::set('success', 'Notificación marcada como leída.');
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barbero/notificaciones');
    }

    public function markAllRead(Request $request): Response
    {
        $user = StaffSession::user();

        if (($user['role'] ?? '') !== 'barbero' || empty($user['barber_id'])) {
            Flash::set('error', 'Operación solo para el barbero.');
            return Response::redirect('/panel');
        }

        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/panel/barbero/notificaciones');
        }

        $count = (new MarkAllAsReadHandler(Container::get('notifications.repository')))(
            (int) $user['barber_id']
        );

        Flash::set('success', $count > 0
            ? "{$count} notificaciones marcadas como leídas."
            : 'No había notificaciones sin leer.'
        );

        return Response::redirect('/panel/barbero/notificaciones');
    }
}
