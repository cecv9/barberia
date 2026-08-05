<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Http\Controller;

use Barberia\BarberManagement\Application\Query\ListBarbersHandler;
use Barberia\BarberManagement\Application\Query\ListServicesHandler;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlBarberRepository;
use Barberia\Identity\Application\Command\FindOrCreateGuestHandler;
use Barberia\SchedulingBooking\Application\Command\CancelAppointmentHandler;
use Barberia\SchedulingBooking\Application\Command\CreateAppointmentHandler;
use Barberia\SchedulingBooking\Application\Command\RescheduleAppointmentHandler;
use Barberia\SchedulingBooking\Application\Query\FindAppointmentByBookingCodeHandler;
use Barberia\SchedulingBooking\Domain\ValueObject\Booker;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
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
 * Controlador público de citas (flujo del cliente).
 *
 * Rutas:
 *  GET  /agendar                     → formulario (barbero → fecha → grilla → datos)
 *  POST /citas                       → crear cita (invitado)
 *  GET  /citas/{bookingCode}         → confirmación + gestión (cancelar/reagendar)
 *  POST /citas/{bookingCode}/cancelar  → cancelar (dueño: código + teléfono)
 *  GET  /citas/{bookingCode}/reagendar → formulario de nuevo horario
 *  POST /citas/{bookingCode}/reagendar → reagendar (dueño)
 *
 * Invariante #4 (solo el dueño gestiona): para invitados se exige el
 * bookingCode (en la URL) + el teléfono con el que se agendó.
 */
final class AppointmentController
{
    /** Intentos fallidos de consulta de bookingCode permitidos por sesión. */
    private const LOOKUP_MAX_FAILURES = 20;

    /**
     * Normaliza un teléfono para comparación (misma regla que el VO
     * PhoneNumber de Identity: sin espacios, guiones ni paréntesis).
     * Evita rechazar al dueño legítimo por diferencias de formato.
     */
    private static function normalizePhone(string $phone): string
    {
        return preg_replace('/[\s\-()]+/', '', trim($phone)) ?? '';
    }

    private static function phoneMatches(string $input, string $stored): bool
    {
        return $input !== ''
            && hash_equals(self::normalizePhone($stored), self::normalizePhone($input));
    }

    /**
     * Throttle por sesión contra enumeración de bookingCodes: tras demasiados
     * códigos inexistentes se corta con 429.
     */
    private static function registerLookup(bool $found): bool
    {
        CustomerSession::start();

        if ($found) {
            unset($_SESSION['booking_lookup_failures']);

            return true;
        }

        $_SESSION['booking_lookup_failures'] = ($_SESSION['booking_lookup_failures'] ?? 0) + 1;

        return $_SESSION['booking_lookup_failures'] <= self::LOOKUP_MAX_FAILURES;
    }

    public function bookingForm(Request $request): Response
    {
        $barbers = (new ListBarbersHandler(new MySqlBarberRepository()))(activeOnly: true);

        $selectedBarber = (int) $request->query('barbero', 0);
        $selectedDate   = (string) $request->query('fecha', date('Y-m-d'));

        // Si no hay barbero seleccionado, preseleccionar el primero.
        if ($selectedBarber === 0 && count($barbers) > 0) {
            $selectedBarber = (int) $barbers[0]->id();
        }

        $services = $selectedBarber > 0
            ? (new ListServicesHandler(new \Barberia\BarberManagement\Infrastructure\Repository\MySqlServiceRepository()))(
                $selectedBarber,
                activeOnly: true
            )
            : [];

        return ViewRenderer::render('client/booking', [
            'barbers'        => $barbers,
            'services'       => $services,
            'selectedBarber' => $selectedBarber,
            'selectedDate'   => $selectedDate,
        ]);
    }

    public function create(Request $request): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido. Intenta de nuevo.');
            return Response::redirect('/agendar');
        }

        try {
            $barberId = (int) $request->input('barber_id', 0);
            $serviceId = (int) $request->input('service_id', 0);
            $fecha  = trim((string) $request->input('fecha', ''));
            $hora   = trim((string) $request->input('hora_inicio', ''));
            $nombre = trim((string) $request->input('nombre', ''));
            $phone  = trim((string) $request->input('telefono', ''));

            if ($barberId <= 0 || $serviceId <= 0) {
                throw new InvalidArgumentException('Debes elegir barbero y servicio.');
            }
            if ($fecha === '' || $hora === '') {
                throw new InvalidArgumentException('Debes elegir fecha y horario.');
            }

            // Duración real del servicio → el fin del TimeSlot (snapshot).
            $service = Container::get('barbermanagement.services')->findById($serviceId);
            if ($service === null || !$service->isActive()) {
                throw new InvalidArgumentException('El servicio no está disponible.');
            }

            $start = new \DateTimeImmutable($fecha . ' ' . $hora . ':00');
            $end   = $start->modify('+' . $service->durationMinutes() . ' minutes');
            $slot  = new TimeSlot($start, $end);

            // Booker: cliente REGISTRADO si hay sesión; si no, invitado
            // (findOrCreate por teléfono — Identity, regla #9).
            $customer = CustomerSession::user();

            if ($customer !== null) {
                $booker = Booker::customer((int) $customer['id']);
            } else {
                if ($nombre === '' || $phone === '') {
                    throw new InvalidArgumentException('Para agendar como invitado necesitas nombre y teléfono.');
                }

                $guest = (new FindOrCreateGuestHandler(Container::get('identity.guests')))($nombre, $phone);
                $booker = Booker::guest($guest['id']);
            }

            $appointment = (new CreateAppointmentHandler(
                Container::get('appointments.repository'),
                Container::get('appointments.history'),
                Container::get('scheduling.context'),
                Container::get('barbermanagement.services'),
                Container::get('eventBus'),
                Container::get('db.transaction')
            ))(
                $barberId,
                $booker,
                $serviceId,
                $slot,
                'client'
            );

            Flash::set('success', '¡Cita agendada! Guarda tu código de reserva.');

            return Response::redirect('/citas/' . $appointment->bookingCode());
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        } catch (Throwable $e) {
            Flash::set('error', 'Error al agendar: ' . $e->getMessage());
        }

        return Response::redirect('/agendar');
    }

    public function confirmation(Request $request, string $bookingCode): Response
    {
        try {
            $row = (new FindAppointmentByBookingCodeHandler(Container::get('appointments.readModel')))($bookingCode);
        } catch (DomainException $e) {
            if (!self::registerLookup(found: false)) {
                return Response::error('Demasiados intentos. Espera un momento.', 429);
            }

            Flash::set('error', $e->getMessage());

            return Response::redirect('/agendar');
        }

        self::registerLookup(found: true);

        return ViewRenderer::render('client/confirmation', ['row' => $row]);
    }

    public function cancel(Request $request, string $bookingCode): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/citas/' . $bookingCode);
        }

        try {
            $row = (new FindAppointmentByBookingCodeHandler(Container::get('appointments.readModel')))($bookingCode);

            // ¿El cliente logueado es el dueño de la cita? (sin pedir teléfono)
            $customer = CustomerSession::user();
            $isOwner  = $customer !== null
                && (int) $row['customer_id'] === (int) $customer['id'];

            // Invitado (no logueado): el teléfono debe coincidir con el de la cita.
            $phone = trim((string) $request->input('telefono', ''));
            if ($row['guest_customer_id'] !== null && !$isOwner && $phone === '') {
                throw new InvalidArgumentException('Para cancelar como invitado ingresa el teléfono de la reserva.');
            }
            if ($row['guest_customer_id'] !== null && !$isOwner
                && !self::phoneMatches($phone, (string) $row['customer_phone'])) {
                throw new DomainException('El teléfono no coincide con el de la reserva.');
            }

            $performedById = $isOwner
                ? (int) $customer['id']
                : (int) ($row['guest_customer_id'] ?? $row['customer_id'] ?? 0);

            (new CancelAppointmentHandler(
                Container::get('appointments.repository'),
                Container::get('appointments.history'),
                Container::get('eventBus'),
                Container::get('db.transaction')
            ))(
                $bookingCode,
                'client',
                $performedById,
                $isOwner ? null : $phone,
                $isOwner ? (int) $customer['id'] : ($row['customer_id'] !== null ? (int) $row['customer_id'] : null)
            );

            Flash::set('success', 'Cita cancelada correctamente.');
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/citas/' . $bookingCode);
    }

    public function rescheduleForm(Request $request, string $bookingCode): Response
    {
        try {
            $row = (new FindAppointmentByBookingCodeHandler(Container::get('appointments.readModel')))($bookingCode);
        } catch (DomainException $e) {
            if (!self::registerLookup(found: false)) {
                return Response::error('Demasiados intentos. Espera un momento.', 429);
            }

            Flash::set('error', $e->getMessage());

            return Response::redirect('/agendar');
        }

        if ($row['status'] !== 'pending') {
            Flash::set('error', 'Solo las citas pendientes pueden reagendarse.');
            return Response::redirect('/citas/' . $bookingCode);
        }

        return ViewRenderer::render('client/reschedule', ['row' => $row]);
    }

    public function reschedule(Request $request, string $bookingCode): Response
    {
        if (!Csrf::verify($request->input('_token'))) {
            Flash::set('error', 'Token de seguridad inválido.');
            return Response::redirect('/citas/' . $bookingCode);
        }

        try {
            $row = (new FindAppointmentByBookingCodeHandler(Container::get('appointments.readModel')))($bookingCode);

            $fecha = trim((string) $request->input('fecha', ''));
            $hora  = trim((string) $request->input('hora_inicio', ''));
            $phone = trim((string) $request->input('telefono', ''));

            if ($fecha === '' || $hora === '') {
                throw new InvalidArgumentException('Debes elegir fecha y horario.');
            }

            // ¿El cliente logueado es el dueño? (sin pedir teléfono)
            $customer = CustomerSession::user();
            $isOwner  = $customer !== null
                && (int) $row['customer_id'] === (int) $customer['id'];

            // Invitado (no logueado): validar teléfono (dueño — invariante #4).
            if ($row['guest_customer_id'] !== null && !$isOwner) {
                if ($phone === '') {
                    throw new InvalidArgumentException('Para reagendar como invitado ingresa el teléfono de la reserva.');
                }
                if (!self::phoneMatches($phone, (string) $row['customer_phone'])) {
                    throw new DomainException('El teléfono no coincide con el de la reserva.');
                }
            }

            // Nuevo slot con la duración congelada del snapshot (regla #10).
            $start = new \DateTimeImmutable($fecha . ' ' . $hora . ':00');
            $end   = $start->modify('+' . (int) $row['service_duration'] . ' minutes');

            $performedById = $isOwner
                ? (int) $customer['id']
                : (int) ($row['guest_customer_id'] ?? $row['customer_id'] ?? 0);

            (new RescheduleAppointmentHandler(
                Container::get('appointments.repository'),
                Container::get('appointments.history'),
                Container::get('scheduling.context'),
                Container::get('eventBus'),
                Container::get('db.transaction')
            ))(
                $bookingCode,
                new TimeSlot($start, $end),
                'client',
                $performedById,
                $isOwner ? null : $phone,
                $isOwner ? (int) $customer['id'] : ($row['customer_id'] !== null ? (int) $row['customer_id'] : null)
            );

            Flash::set('success', 'Cita reagendada correctamente.');
        } catch (DomainException|InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/citas/' . $bookingCode);
    }
}
