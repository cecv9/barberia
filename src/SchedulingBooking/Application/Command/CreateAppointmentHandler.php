<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Command;

use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\SchedulingBooking\Application\Service\AppointmentContextService;
use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentHistory;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentHistoryRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\SchedulingBooking\Domain\ValueObject\BookingCode;
use Barberia\SchedulingBooking\Domain\ValueObject\Booker;
use Barberia\SchedulingBooking\Domain\ValueObject\ServiceSnapshot;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Application\TransactionRunnerInterface;
use Barberia\Shared\Domain\EventBusInterface;
use DomainException;

/**
 * Caso de uso: crear una cita (core domain).
 *
 * Reglas aplicadas (todas validadas por el agregado):
 *  #1  anticipación mínima 1h · #2 sin solapes · #3 dentro de horario y sin bloqueos
 *  #8  el servicio debe pertenecer al barbero (catálogo individual)
 *  #10 snapshot del servicio congelado
 *  #12 el admin puede crear citas manualmente (createdBy='admin')
 *  #18 bookingCode para TODAS las citas (único)
 *
 * Al persistir: publica AppointmentCreated (→ Notification) y registra el
 * historial de auditoría (regla #19).
 */
final class CreateAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentHistoryRepositoryInterface $history,
        private readonly AppointmentContextService $context,
        private readonly ServiceRepositoryInterface $services,
        private readonly EventBusInterface $eventBus,
        private readonly TransactionRunnerInterface $transaction
    ) {
    }

    /**
     * @param string $createdBy 'client' | 'admin'
     */
    public function __invoke(
        int $barberId,
        Booker $booker,
        int $serviceId,
        TimeSlot $slot,
        string $createdBy = 'client'
    ): Appointment {
        // ── Snapshot del servicio (regla #8/#10): debe existir y ser activo ──
        $service = $this->services->findById($serviceId);

        if ($service === null || !$service->isActive()) {
            throw new DomainException('El servicio seleccionado no existe o está inactivo.');
        }
        if ($service->barberId() !== $barberId) {
            throw new DomainException('El servicio no pertenece al catálogo de este barbero (regla #8).');
        }

        $snapshot = new ServiceSnapshot(
            $service->id(),
            $service->name(),
            $service->durationMinutes(),
            $service->price()
        );

        // ── Contexto de disponibilidad del barbero para la fecha ──
        $date = $slot->start()->format('Y-m-d');

        // Transacción con bloqueo por barbero: dos reservas concurrentes del
        // mismo slot se serializan en lockBarberAgenda(); la segunda ve la
        // cita de la primera al consultar conflictos y falla por solape.
        $saved = $this->transaction->run(function () use ($barberId, $booker, $snapshot, $slot, $createdBy, $date): Appointment {
            $barberActive = $this->appointments->lockBarberAgenda($barberId);

            if ($barberActive === null) {
                throw new DomainException('El barbero seleccionado no existe.');
            }
            if ($barberActive === false) {
                throw new DomainException('El barbero seleccionado no está disponible.');
            }

            $appointment = Appointment::create(
                null,
                $barberId,
                $booker,
                $snapshot,
                $slot,
                $createdBy,
                $this->context->workingRangesFor($barberId, $date),
                $this->context->blocksFor($barberId, $date),
                $this->context->conflictsFor($barberId, $slot),
                $this->uniqueBookingCode(),
                date('Y-m-d H:i:s')
            );

            $saved = $this->appointments->save($appointment);

            // ── Historial de auditoría (regla #19) — misma transacción ──
            $this->history->append(new AppointmentHistory(
                (int) $saved->id(),
                AppointmentHistory::ACTION_CREATED,
                null,
                $saved->toArray(),
                $createdBy === 'admin' ? 'admin' : 'client',
                $createdBy === 'admin' ? 0 : $booker->id(),
                $saved->createdAt()
            ));

            return $saved;
        });

        // ── Publicar eventos SOLO tras el commit (Notification escucha) ──
        foreach ($saved->pullEvents() as $event) {
            // El evento de creación se registró con appointmentId 0 (el id se
            // asigna en el INSERT); se reconstruye con el id real para que los
            // listeners puedan enlazar la notificación (FK appointments.id).
            if ($event instanceof \Barberia\SchedulingBooking\Domain\Event\AppointmentCreated
                && $saved->id() !== null
            ) {
                $event = new \Barberia\SchedulingBooking\Domain\Event\AppointmentCreated(
                    $saved->id(),
                    $event->barberId(),
                    $event->booker(),
                    $event->serviceSnapshot(),
                    $event->timeSlot(),
                    $event->bookingCode(),
                    $event->createdBy(),
                    $event->occurredAt()
                );
            }

            $this->eventBus->publish($event);
        }

        return $saved;
    }

    /** Genera un bookingCode único (regla #18): reintenta hasta 5 veces. */
    private function uniqueBookingCode(): BookingCode
    {
        for ($i = 0; $i < 5; $i++) {
            $code = BookingCode::generate();

            if ($this->appointments->findByBookingCode($code->value()) === null) {
                return $code;
            }
        }

        throw new DomainException('No se pudo generar un código de reserva único. Intenta de nuevo.');
    }
}
