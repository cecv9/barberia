<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\EventListener;

use Barberia\Notification\Application\Service\ExternalNotifier;
use Barberia\SchedulingBooking\Domain\Event\AppointmentCancelled;
use Barberia\SchedulingBooking\Domain\Event\AppointmentCreated;
use Barberia\SchedulingBooking\Domain\Event\AppointmentReassigned;
use Barberia\SchedulingBooking\Domain\Event\AppointmentRescheduled;
use Barberia\Shared\Domain\DomainEvent;

/**
 * Listener: replica los avisos de la agenda por canales EXTERNOS
 * (email / WhatsApp) cuando están habilitados en .env.
 *
 * Se suscribe a los mismos 4 eventos que los listeners On* (que guardan la
 * notificación en BD). Este listener NO toca la BD: solo entrega por fuera.
 * En el bootstrap SOLO se suscribe si hay al menos un canal habilitado.
 */
final class NotifyBarberExternally
{
    public function __construct(private readonly ExternalNotifier $notifier)
    {
    }

    public function __invoke(DomainEvent $event): void
    {
        if ($event instanceof AppointmentCreated) {
            $slot = $event->timeSlot();
            $this->notifier->notifyBarber(
                $event->barberId(),
                'Nueva cita en tu agenda',
                sprintf(
                    "Tienes una nueva cita:\n\nServicio: %s\nFecha: %s\nHora: %s\nCódigo: %s\n\nRevisa tu agenda en el panel.",
                    $event->serviceSnapshot()->name(),
                    $slot->start()->format('d/m/Y'),
                    $slot->start()->format('H:i'),
                    $event->bookingCode()
                )
            );

            return;
        }

        if ($event instanceof AppointmentCancelled) {
            $slot = $event->freedSlot();
            $this->notifier->notifyBarber(
                $event->barberId(),
                'Cita cancelada',
                sprintf(
                    "Se canceló la cita del %s a las %s (código %s). Ese horario quedó libre.",
                    $slot->start()->format('d/m/Y'),
                    $slot->start()->format('H:i'),
                    $event->bookingCode()
                )
            );

            return;
        }

        if ($event instanceof AppointmentRescheduled) {
            $this->notifier->notifyBarber(
                $event->barberId(),
                'Cita reagendada',
                sprintf(
                    "Una cita cambió de horario:\n\nCódigo: %s\nAntes: %s %s\nAhora: %s %s",
                    $event->bookingCode(),
                    $event->previousSlot()->start()->format('d/m/Y'),
                    $event->previousSlot()->start()->format('H:i'),
                    $event->newSlot()->start()->format('d/m/Y'),
                    $event->newSlot()->start()->format('H:i')
                )
            );

            return;
        }

        if ($event instanceof AppointmentReassigned) {
            $cuando = $event->newSlot() !== null
                ? $event->newSlot()->start()->format('d/m/Y H:i')
                : 'mismo horario';
            $codigo = $event->bookingCode();

            $this->notifier->notifyBarber(
                $event->newBarberId(),
                'Cita asignada a tu agenda',
                "El administrador te asignó una cita ({$cuando}, código {$codigo}). Revisa tu agenda en el panel."
            );
            $this->notifier->notifyBarber(
                $event->previousBarberId(),
                'Cita removida de tu agenda',
                "El administrador reasignó la cita con código {$codigo} a otro barbero."
            );
        }
    }
}
