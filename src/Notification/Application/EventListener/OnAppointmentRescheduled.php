<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\EventListener;

use Barberia\Notification\Domain\Notification;
use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Event\AppointmentRescheduled;

/**
 * Listener: reacciona a AppointmentRescheduled → notificación
 * "Cita reagendada" (doc §6.2).
 */
final class OnAppointmentRescheduled
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(AppointmentRescheduled $event): void
    {
        $this->notifications->save(Notification::create(
            $event->barberId(),
            $event->appointmentId(),
            Notification::TYPE_RESCHEDULED,
            sprintf(
                'Cita reagendada: %s a las %s → %s a las %s (código %s)',
                $event->previousSlot()->start()->format('d/m'),
                $event->previousSlot()->start()->format('H:i'),
                $event->newSlot()->start()->format('d/m'),
                $event->newSlot()->start()->format('H:i'),
                $event->bookingCode()
            )
        ));
    }
}
