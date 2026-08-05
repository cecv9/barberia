<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Command;

use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\SchedulingBooking\Application\Service\AppointmentContextService;
use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentHistory;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentHistoryRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Application\TransactionRunnerInterface;
use Barberia\Shared\Domain\EventBusInterface;
use DomainException;

/**
 * Caso de uso: reasignar una cita a otro barbero (SOLO admin).
 *
 * Se usa para resolver conflictos: antes de crear un bloqueo (regla #15) o
 * de desactivar un barbero (regla #16). Opcionalmente cambia el horario.
 * Publica AppointmentReassigned (→ Notification al nuevo barbero) y registra
 * el historial (#19).
 */
final class ReassignAppointmentHandler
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

    public function __invoke(
        int $appointmentId,
        int $newBarberId,
        ?TimeSlot $newSlot,
        int $performedById
    ): Appointment {
        $saved = $this->transaction->run(function () use ($appointmentId, $newBarberId, $newSlot, $performedById): Appointment {
            $appointment = $this->appointments->findById($appointmentId);

            if ($appointment === null) {
                throw new DomainException("Cita {$appointmentId} no encontrada.");
            }

            // Mutex + existencia/estado del barbero DESTINO.
            $barberActive = $this->appointments->lockBarberAgenda($newBarberId);

            if ($barberActive === null) {
                throw new DomainException('El barbero de destino no existe.');
            }
            if ($barberActive === false) {
                throw new DomainException('El barbero de destino está inactivo.');
            }

            // Regla #8: el barbero destino debe ofrecer el servicio de la cita
            // (mismo nombre en su catálogo activo — los servicios son por barbero).
            $serviceName = $appointment->serviceSnapshot()->name();
            $offersService = false;

            foreach ($this->services->findByBarber($newBarberId, activeOnly: true) as $service) {
                if (mb_strtolower(trim($service->name())) === mb_strtolower(trim($serviceName))) {
                    $offersService = true;
                    break;
                }
            }

            if (!$offersService) {
                throw new DomainException(
                    "El barbero de destino no ofrece el servicio \"{$serviceName}\" (regla #8)."
                );
            }

            $date = ($newSlot ?? $appointment->timeSlot())->start()->format('Y-m-d');

            $before = $appointment->toArray();
            $appointment->reassign(
                $newBarberId,
                $newSlot,
                $this->context->workingRangesFor($newBarberId, $date),
                $this->context->blocksFor($newBarberId, $date),
                $this->context->conflictsFor($newBarberId, $newSlot ?? $appointment->timeSlot(), $appointment->id()),
                'admin',
                $performedById
            );
            $after = $appointment->toArray();

            $saved = $this->appointments->save($appointment);

            $this->history->append(new AppointmentHistory(
                (int) $saved->id(),
                AppointmentHistory::ACTION_REASSIGNED,
                $before,
                $after,
                'admin',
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
