<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\EventListener;

use Barberia\Notification\Domain\Notification;
use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Event\AppointmentCreated;

/**
 * Listener: reacciona a AppointmentCreated → crea notificación
 * "Nueva cita" para el barbero (doc §6.2).
 */
final class OnAppointmentCreated
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(AppointmentCreated $event): void
    {
        $snapshot = $event->serviceSnapshot();

        $this->notifications->save(Notification::create(
            $event->barberId(),
            $event->appointmentId(),
            Notification::TYPE_NEW_APPOINTMENT,
            sprintf(
                'Nueva cita: %s el %s a las %s (código %s)',
                $snapshot->name(),
                $event->timeSlot()->start()->format('d/m/Y'),
                $event->timeSlot()->start()->format('H:i'),
                $event->bookingCode()
            )
        ));
    }
}
