<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Command;

use Barberia\SchedulingBooking\Application\Service\AppointmentContextService;
use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentHistory;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentHistoryRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\SchedulingBooking\Domain\ValueObject\BookingCode;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Application\TransactionRunnerInterface;
use Barberia\Shared\Domain\EventBusInterface;
use DomainException;

/**
 * Caso de uso: reagendar una cita (regla #7 — lo realiza el propio cliente).
 *
 * Valida de nuevo TODAS las invariantes (anticipación 1h, horario laboral,
 * bloqueos, solapes — excluyendo la propia cita). Publica
 * AppointmentRescheduled (→ Notification) y registra el historial (#19).
 */
final class RescheduleAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentHistoryRepositoryInterface $history,
        private readonly AppointmentContextService $context,
        private readonly EventBusInterface $eventBus,
        private readonly TransactionRunnerInterface $transaction
    ) {
    }

    /**
     * @param string      $performedByType 'client' | 'admin'
     * @param int         $performedById   id del actor
     * @param string|null $guestPhone      requerido si el booker es invitado y actor es 'client'
     * @param int|null    $customerId      id del cliente registrado (si aplica)
     */
    public function __invoke(
        string $bookingCode,
        TimeSlot $newSlot,
        string $performedByType,
        int $performedById,
        ?string $guestPhone = null,
        ?int $customerId = null
    ): Appointment {
        $saved = $this->transaction->run(function () use (
            $bookingCode,
            $newSlot,
            $performedByType,
            $performedById,
            $guestPhone,
            $customerId
        ): Appointment {
            $appointment = $this->appointments->findByBookingCode($bookingCode);

            if ($appointment === null) {
                throw new DomainException('No se encontró ninguna cita con ese código de reserva.');
            }

            if ($performedByType === 'client'
                && !$appointment->canBeManagedBy(new BookingCode($bookingCode), $guestPhone, $customerId)) {
                throw new DomainException('No autorizado: este código no corresponde a tu cita, o el teléfono no coincide.');
            }

            // Mutex por barbero (misma serialización que al crear).
            $this->appointments->lockBarberAgenda($appointment->barberId());

            $date = $newSlot->start()->format('Y-m-d');

            $before = $appointment->toArray();
            $appointment->reschedule(
                $newSlot,
                $this->context->workingRangesFor($appointment->barberId(), $date),
                $this->context->blocksFor($appointment->barberId(), $date),
                $this->context->conflictsFor($appointment->barberId(), $newSlot, $appointment->id()),
                $performedByType,
                $performedById
            );
            $after = $appointment->toArray();

            $saved = $this->appointments->save($appointment);

            $this->history->append(new AppointmentHistory(
                (int) $saved->id(),
                AppointmentHistory::ACTION_RESCHEDULED,
                $before,
                $after,
                $performedByType,
                $performedById,
                date('Y-m-d H:i:s')
            ));

            return $saved;
        });

        foreach ($saved->pullEvents() as $event) {
            $this->eventBus->publish($event);
        }

        return $saved;
    }
}
