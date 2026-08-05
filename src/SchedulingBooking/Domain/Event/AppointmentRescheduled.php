<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Event;

use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Domain\DomainEvent;

/**
 * Evento: AppointmentRescheduled.
 * Se dispara cuando el cliente cambia el horario de su cita.
 * Consumidor: Notification → "Cita reagendada".
 */
final class AppointmentRescheduled implements DomainEvent
{
    public function __construct(
        private readonly int $appointmentId,
        private readonly int $barberId,
        private readonly TimeSlot $previousSlot,
        private readonly TimeSlot $newSlot,
        private readonly string $occurredAt,
        private readonly string $bookingCode = ''
    ) {
    }

    /** Código de reserva: permite al barbero identificar QUÉ cita cambió. */
    public function bookingCode(): string
    {
        return $this->bookingCode;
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
        return 'appointment.rescheduled';
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function previousSlot(): TimeSlot
    {
        return $this->previousSlot;
    }

    public function newSlot(): TimeSlot
    {
        return $this->newSlot;
    }
}
