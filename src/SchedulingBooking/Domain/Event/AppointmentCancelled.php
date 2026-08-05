<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Event;

use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Domain\DomainEvent;

/**
 * Evento: AppointmentCancelled.
 * Se dispara cuando el cliente (o admin) cancela su cita.
 * Consumidor: Notification → "Cita cancelada".
 */
final class AppointmentCancelled implements DomainEvent
{
    public function __construct(
        private readonly int $appointmentId,
        private readonly int $barberId,
        private readonly TimeSlot $freedSlot,
        private readonly string $occurredAt,
        private readonly string $bookingCode = ''
    ) {
    }

    /** Código de reserva: permite al barbero identificar QUÉ cita se canceló. */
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
        return 'appointment.cancelled';
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function freedSlot(): TimeSlot
    {
        return $this->freedSlot;
    }
}
