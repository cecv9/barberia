<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\EventListener;

use Barberia\Notification\Domain\Notification;
use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Event\AppointmentCancelled;

/**
 * Listener: reacciona a AppointmentCancelled → notificación
 * "Cita cancelada" (doc §6.2).
 */
final class OnAppointmentCancelled
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(AppointmentCancelled $event): void
    {
        $this->notifications->save(Notification::create(
            $event->barberId(),
            $event->appointmentId(),
            Notification::TYPE_CANCELLED,
            sprintf(
                'Cita cancelada: %s a las %s (código %s)',
                $event->freedSlot()->start()->format('d/m/Y'),
                $event->freedSlot()->start()->format('H:i'),
                $event->bookingCode()
            )
        ));
    }
}
