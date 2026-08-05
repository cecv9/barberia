<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Event;

use Barberia\SchedulingBooking\Domain\ValueObject\Booker;
use Barberia\SchedulingBooking\Domain\ValueObject\ServiceSnapshot;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Domain\DomainEvent;

/**
 * Evento: AppointmentCreated.
 * Se dispara cuando un cliente (o el admin, en modo manual) agenda una cita.
 * Consumidor: Notification → "Nueva cita".
 */
final class AppointmentCreated implements DomainEvent
{
    public function __construct(
        private readonly int $appointmentId,
        private readonly int $barberId,
        private readonly Booker $booker,
        private readonly ServiceSnapshot $serviceSnapshot,
        private readonly TimeSlot $timeSlot,
        private readonly string $bookingCode,
        private readonly string $createdBy, // 'client' | 'admin'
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
        return 'appointment.created';
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function booker(): Booker
    {
        return $this->booker;
    }

    public function serviceSnapshot(): ServiceSnapshot
    {
        return $this->serviceSnapshot;
    }

    public function timeSlot(): TimeSlot
    {
        return $this->timeSlot;
    }

    public function bookingCode(): string
    {
        return $this->bookingCode;
    }

    public function createdBy(): string
    {
        return $this->createdBy;
    }
}
