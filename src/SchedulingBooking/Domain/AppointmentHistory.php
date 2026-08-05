<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain;

/**
 * Entidad: AppointmentHistory (auditoría de una cita).
 *
 * Regla #19: se guarda un historial detallado de CADA cambio de una cita
 * (creación, reagendamiento, reasignación, cancelación, completado, no-show)
 * con snapshots anterior/nuevo en JSON y quién lo ejecutó.
 */
final class AppointmentHistory
{
    public const ACTION_CREATED     = 'created';
    public const ACTION_RESCHEDULED = 'rescheduled';
    public const ACTION_REASSIGNED  = 'reassigned';
    public const ACTION_CANCELLED   = 'cancelled';
    public const ACTION_COMPLETED   = 'completed';
    public const ACTION_NO_SHOW     = 'no_show';

    public function __construct(
        private readonly int $appointmentId,
        private readonly string $action,
        private readonly ?array $previousData,
        private readonly array $newData,
        private readonly string $performedByType, // 'client' | 'admin' | 'barber'
        private readonly int $performedById,
        private readonly string $performedAt
    ) {
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function action(): string
    {
        return $this->action;
    }

    public function previousData(): ?array
    {
        return $this->previousData;
    }

    public function newData(): array
    {
        return $this->newData;
    }

    public function performedByType(): string
    {
        return $this->performedByType;
    }

    public function performedById(): int
    {
        return $this->performedById;
    }

    public function performedAt(): string
    {
        return $this->performedAt;
    }
}
