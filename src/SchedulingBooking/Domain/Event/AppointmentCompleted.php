<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Event;

use Barberia\Shared\Domain\DomainEvent;

/**
 * Evento: AppointmentCompleted.
 * Se dispara cuando el barbero marca la cita como atendida.
 * Consumidor: solo historial (sin notificación).
 */
final class AppointmentCompleted implements DomainEvent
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
        return 'appointment.completed';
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
