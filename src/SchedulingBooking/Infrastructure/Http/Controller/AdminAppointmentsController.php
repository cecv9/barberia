<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Http\Controller;

use Barberia\BarberManagement\Application\Query\ListBarbersHandler;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlBarberRepository;
use Barberia\SchedulingBooking\Application\Command\ReassignAppointmentHandler;
use Barberia\SchedulingBooking\Application\Query\FindAppointmentByBookingCodeHandler;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Infrastructure\Auth\Csrf;
use Barberia\Shared\Infrastructure\Auth\StaffSession;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Flash;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Panel admin de citas (doc §5, administrador: historias #4 y #6).
 *
 * - Vista de todas las citas (filtros por estado y fecha).
 * - Reasignación de una cita a otro barbero (reglas #15/#16): resuelve
 *   conflictos sin cancelar; opcionalmente cambia el horario.
 *
 * Rutas:
 *  GET  /panel/admin/citas                 (rol: admin)
 *  GET  /panel/admin/citas/{id}/reasignar  (rol: admin)
 *  POST /panel/admin/citas/{id}/reasignar  (rol: admin)
 */
final class AdminAppointmentsController
{
    public function index(Request $request): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        $status = (string) $request->query('estado', '');
        $date   = (string) $request->query('fecha', '');

        $appointments = Container::get('appointments.readModel')->getAll(
            $status !== '' ? $status : null,
            $date !== '' ? $date : null
        );

        $barbers = (new ListBarbersHandler(new MySqlBarberRepository()))();

        return ViewRenderer::render('admin/appointments/index', [
            'appointments' => $appointments,
            'barbers'      => $barbers,
        ]);
    }

    public function reassignForm(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        $row = Container::get('appointments.readModel')->getById($id);

        if ($row === null) {
            Flash::set('error', "Cita {$id} no encontrada.");
            return Response::redirect('/panel/admin/citas');
        }

        if ($row['status'] !== 'pending') {
            Flash::set('error', 'Solo las citas pendientes pueden reasignarse.');
            return Response::redirect('/panel/admin/citas');
        }

        // Barberos candidatos: todos los ACTIVOS excepto el actual.
        $barbers = array_values(array_filter(
            (new ListBarbersHandler(new MySqlBarberRepository()))(activeOnly: true),
            fn ($b) => (int) $b->id() !== (int) $row['barber_id']
        ));

        return ViewRenderer::render('admin/appointments/reassign', [
            'row'    => $row,
            'barbers'=> $barbers,
        ]);
    }

    public function reassign(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/panel/admin/citas/' . $id . '/reasignar');
        }

        try {
            $row = Container::get('appointments.readModel')->getById($id);

            if ($row === null) {
                throw new DomainException("Cita {$id} no encontrada.");
            }

            $newBarberId = (int) $request->input('nuevo_barbero', 0);
            if ($newBarberId <= 0) {
                throw new InvalidArgumentException('Debes elegir el barbero de destino.');
            }
            if ($newBarberId === (int) $row['barber_id']) {
                throw new InvalidArgumentException('La cita ya pertenece a ese barbero.');
            }

            // Opcional: nuevo horario (fecha + hora_inicio) con la duración del snapshot.
            $newSlot = null;
            $fecha = trim((string) $request->input('fecha', ''));
            $hora  = trim((string) $request->input('hora_inicio', ''));

            if ($fecha !== '' && $hora !== '') {
                $start = new \DateTimeImmutable($fecha . ' ' . $hora . ':00');
                $end   = $start->modify('+' . (int) $row['service_duration'] . ' minutes');
                $newSlot = new TimeSlot($start, $end);
            }

            $user = StaffSession::user();

            $appointment = (new ReassignAppointmentHandler(
                Container::get('appointments.repository'),
                Container::get('appointments.history'),
                Container::get('scheduling.context'),
                Container::get('barbermanagement.services'),
                Container::get('eventBus'),
                Container::get('db.transaction')
            ))($id, $newBarberId, $newSlot, (int) $user['id']);

            Flash::set(
                'success',
                'Cita ' . $appointment->bookingCode() . ' reasignada a otro barbero' .
                ($newSlot !== null ? ' y reagendada' : ' (mismo horario)') . '.'
            );

            return Response::redirect('/panel/admin/citas');
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        } catch (Throwable $e) {
            Flash::set('error', 'Error al reasignar: ' . $e->getMessage());
        }

        return Response::redirect('/panel/admin/citas/' . $id . '/reasignar');
    }
}
