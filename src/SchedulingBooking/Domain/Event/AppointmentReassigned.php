<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Event;

use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Domain\DomainEvent;

/**
 * Evento: AppointmentReassigned.
 * Se dispara cuando el admin reasigna la cita a otro barbero
 * (ej. para resolver conflictos antes de desactivar a un barbero — regla #16).
 * Consumidor: Notification → "Cita asignada" (al nuevo barbero).
 */
final class AppointmentReassigned implements DomainEvent
{
    public function __construct(
        private readonly int $appointmentId,
        private readonly int $previousBarberId,
        private readonly int $newBarberId,
        private readonly ?TimeSlot $newSlot,
        private readonly string $occurredAt,
        private readonly string $bookingCode = ''
    ) {
    }

    /** Código de reserva: permite a ambos barberos identificar QUÉ cita se movió. */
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
        return 'appointment.reassigned';
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function previousBarberId(): int
    {
        return $this->previousBarberId;
    }

    public function newBarberId(): int
    {
        return $this->newBarberId;
    }

    public function newSlot(): ?TimeSlot
    {
        return $this->newSlot;
    }
}
