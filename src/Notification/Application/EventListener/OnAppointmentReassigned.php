<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\EventListener;

use Barberia\Notification\Domain\Notification;
use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Event\AppointmentReassigned;

/**
 * Listener: reacciona a AppointmentReassigned → notificación
 * "Cita asignada" AL NUEVO barbero y "Cita removida" al ANTERIOR (doc §6.2).
 */
final class OnAppointmentReassigned
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(AppointmentReassigned $event): void
    {
        $this->notifications->save(Notification::create(
            $event->newBarberId(),
            $event->appointmentId(),
            Notification::TYPE_REASSIGNED,
            sprintf(
                'Cita asignada a tu agenda: %s %s (código %s)',
                $event->newSlot()?->start()->format('d/m') ?? 'misma fecha',
                $event->newSlot()?->start()->format('H:i') ?? 'mismo horario',
                $event->bookingCode()
            )
        ));

        // El barbero anterior también debe enterarse de que la cita salió
        // de su agenda (antes solo se notificaba al nuevo).
        $this->notifications->save(Notification::create(
            $event->previousBarberId(),
            $event->appointmentId(),
            Notification::TYPE_REASSIGNED,
            sprintf(
                'La cita con código %s fue removida de tu agenda (reasignada a otro barbero por el administrador).',
                $event->bookingCode()
            )
        ));
    }
}
