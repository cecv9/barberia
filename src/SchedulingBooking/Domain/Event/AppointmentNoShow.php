<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Event;

use Barberia\Shared\Domain\DomainEvent;

/**
 * Evento: AppointmentNoShow.
 * Se dispara cuando el barbero marca que el cliente no llegó (regla #13).
 * Consumidor: solo historial (sin notificación).
 */
final class AppointmentNoShow implements DomainEvent
{
    public function __construct(
        private readonly int $appointmentId,
        private readonly int $barberId,
        private readonly string $occurredAt
    ) {
    }

    public function aggregateId(): string|int
    {
        return $this->appointmentId;
    }

    public function occurredAt(): string
    {
        return $this->occurredAt;
    }

    public function eventName(): string
    {
        return 'appointment.no_show';
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }
}
