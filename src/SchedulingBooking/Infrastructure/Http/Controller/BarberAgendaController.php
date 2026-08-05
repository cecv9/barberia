<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Http\Controller;

use Barberia\SchedulingBooking\Application\Command\MarkCompletedHandler;
use Barberia\SchedulingBooking\Application\Command\MarkNoShowHandler;
use Barberia\SchedulingBooking\Application\Query\GetBarberDayAgendaHandler;
use Barberia\Shared\Infrastructure\Auth\Csrf;
use Barberia\Shared\Infrastructure\Auth\StaffSession;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Flash;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;
use DomainException;
use Throwable;

/**
 * Panel del barbero: agenda del día + marcar completada/no-show.
 *
 * Reglas aplicadas:
 *  #13 no-show lo marca el barbero · #14 completada la marca el barbero
 *  El barbero solo opera sobre SU agenda (barber_id de la cita == su barber_id).
 *
 * Rutas:
 *  GET  /panel/barbero/agenda                (rol: barbero | admin)
 *  POST /panel/barbero/citas/{id}/completar  (rol: barbero)
 *  POST /panel/barbero/citas/{id}/no-show    (rol: barbero)
 */
final class BarberAgendaController
{
    public function agenda(Request $request): Response
    {
        $user = StaffSession::user();

        // El admin puede ver la agenda de cualquier barbero (?barbero=N);
        // el barbero solo la suya.
        if ($user['role'] === 'admin') {
            $barberId = (int) $request->query('barbero', 0);
        } else {
            $barberId = (int) ($user['barber_id'] ?? 0);
        }

        if ($barberId <= 0) {
            Flash::set('error', 'No hay barbero asociado a tu usuario.');
            return Response::redirect('/panel');
        }

        $fecha = (string) $request->query('fecha', date('Y-m-d'));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
            Flash::set('error', 'Fecha inválida.');
            $fecha = date('Y-m-d');
        }

        $agenda = (new GetBarberDayAgendaHandler(Container::get('appointments.readModel')))($barberId, $fecha);

        // El selector de barbero (solo admin) se alimenta desde aquí — la
        // vista no debe consultar repositorios por su cuenta.
        $barbers = $user['role'] === 'admin'
            ? (new \Barberia\BarberManagement\Application\Query\ListBarbersHandler(
                new \Barberia\BarberManagement\Infrastructure\Repository\MySqlBarberRepository()
            ))()
            : [];

        return ViewRenderer::render('barber/agenda', [
            'agenda'  => $agenda,
            'fecha'   => $fecha,
            'barbers' => $barbers,
        ]);
    }

    public function complete(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/panel/barbero/agenda');
        }

        $user = StaffSession::user();

        if ($user['role'] !== 'barbero' || empty($user['barber_id'])) {
            Flash::set('error', 'Solo el barbero puede marcar citas como completadas (regla #14).');
            return Response::redirect('/panel/barbero/agenda');
        }

        try {
            (new MarkCompletedHandler(
                Container::get('appointments.repository'),
                Container::get('appointments.history'),
                Container::get('eventBus'),
                Container::get('db.transaction')
            ))($id, (int) $user['barber_id']);

            Flash::set('success', 'Cita marcada como completada.');
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barbero/agenda');
    }

    public function noShow(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/panel/barbero/agenda');
        }

        $user = StaffSession::user();

        if ($user['role'] !== 'barbero' || empty($user['barber_id'])) {
            Flash::set('error', 'Solo el barbero puede marcar inasistencias (regla #13).');
            return Response::redirect('/panel/barbero/agenda');
        }

        try {
            (new MarkNoShowHandler(
                Container::get('appointments.repository'),
                Container::get('appointments.history'),
                Container::get('eventBus'),
                Container::get('db.transaction')
            ))($id, (int) $user['barber_id']);

            Flash::set('success', 'Cita marcada como no-show.');
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barbero/agenda');
    }
}
