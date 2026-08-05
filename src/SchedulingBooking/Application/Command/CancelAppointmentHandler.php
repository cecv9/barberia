<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Command;

use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentHistory;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentHistoryRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\SchedulingBooking\Domain\ValueObject\BookingCode;
use Barberia\Shared\Application\TransactionRunnerInterface;
use Barberia\Shared\Domain\EventBusInterface;
use DomainException;

/**
 * Caso de uso: cancelar una cita (reglas #7 y #12).
 *
 * - El CLIENTE dueño cancela con su bookingCode (+ teléfono si es invitado).
 * - El ADMIN puede cancelar cualquier cita (ej. para resolver conflictos de
 *   bloqueos — regla #15).
 *
 * Publica AppointmentCancelled (→ Notification) y registra el historial (#19).
 */
final class CancelAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentHistoryRepositoryInterface $history,
        private readonly EventBusInterface $eventBus,
        private readonly TransactionRunnerInterface $transaction
    ) {
    }

    /**
     * @param string      $performedByType 'client' | 'admin'
     * @param int         $performedById   customerId/guestId (client), userId (admin)
     * @param string|null $guestPhone      requerido si el booker es invitado y quien cancela es 'client'
     * @param int|null    $customerId      id del cliente registrado (si aplica)
     */
    public function __invoke(
        string $bookingCode,
        string $performedByType,
        int $performedById,
        ?string $guestPhone = null,
        ?int $customerId = null
    ): Appointment {
        // Invariante #4/#12: SOLO el dueño (client) o el admin cancelan.
        // Un barbero no puede cancelar citas (usa completada/no-show).
        if (!in_array($performedByType, ['client', 'admin'], true)) {
            throw new DomainException('Solo el cliente dueño o el administrador pueden cancelar una cita.');
        }

        $saved = $this->transaction->run(function () use (
            $bookingCode,
            $performedByType,
            $performedById,
            $guestPhone,
            $customerId
        ): Appointment {
            $appointment = $this->appointments->findByBookingCode($bookingCode);

            if ($appointment === null) {
                throw new DomainException('No se encontró ninguna cita con ese código de reserva.');
            }

            // Invariante #4: el cliente debe ser el dueño (código + teléfono/cuenta).
            if ($performedByType === 'client') {
                if (!$appointment->canBeManagedBy(new BookingCode($bookingCode), $guestPhone, $customerId)) {
                    throw new DomainException('No autorizado: este código no corresponde a tu cita, o el teléfono no coincide.');
                }
            }

            $before = $appointment->toArray();
            $appointment->cancel($performedByType, $performedById);
            $after = $appointment->toArray();

            $saved = $this->appointments->save($appointment);

            $this->history->append(new AppointmentHistory(
                (int) $saved->id(),
                AppointmentHistory::ACTION_CANCELLED,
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
