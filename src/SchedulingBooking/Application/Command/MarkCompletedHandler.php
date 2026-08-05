<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Command;

use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentHistory;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentHistoryRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\Shared\Application\TransactionRunnerInterface;
use Barberia\Shared\Domain\EventBusInterface;
use DomainException;

/**
 * Caso de uso: marcar una cita como completada (SOLO el barbero — regla #14).
 * Consumidor del evento: solo historial (sin notificación).
 */
final class MarkCompletedHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentHistoryRepositoryInterface $history,
        private readonly EventBusInterface $eventBus,
        private readonly TransactionRunnerInterface $transaction
    ) {
    }

    public function __invoke(int $appointmentId, int $staffBarberId): Appointment
    {
        $saved = $this->transaction->run(function () use ($appointmentId, $staffBarberId): Appointment {
            $appointment = $this->appointments->findById($appointmentId);

            if ($appointment === null) {
                throw new DomainException("Cita {$appointmentId} no encontrada.");
            }

            // El barbero solo puede operar sobre sus propias citas.
            if ($appointment->barberId() !== $staffBarberId) {
                throw new DomainException('Solo puedes marcar citas de tu propia agenda.');
            }

            $before = $appointment->toArray();
            $appointment->markCompleted('barber', $staffBarberId);
            $after = $appointment->toArray();

            $saved = $this->appointments->save($appointment);

            $this->history->append(new AppointmentHistory(
                (int) $saved->id(),
                AppointmentHistory::ACTION_COMPLETED,
                $before,
                $after,
                'barber',
                $staffBarberId,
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
