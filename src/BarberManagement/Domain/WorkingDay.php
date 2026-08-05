<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain;

use Barberia\BarberManagement\Domain\ValueObject\TimeOfDay;
use Barberia\BarberManagement\Domain\ValueObject\WeekDay;
use InvalidArgumentException;

/**
 * Entidad: WorkingDay (día laboral de un barbero).
 *
 * Reglas de negocio aplicadas:
 *  - Regla #20 (horario partido): un barbero puede tener VARIAS filas para el
 *    mismo day_of_week (ej. mañana y tarde). Por eso no hay unicidad por día.
 *  - Invariante propia: start_time < end_time (valida TimeOfDay).
 *  - El solapamiento entre filas del mismo día se valida en el caso de uso
 *    (consulta al repositorio), no aquí.
 */
final class WorkingDay
{
    private function __construct(
        private readonly ?int $id,
        private readonly int $barberId,
        private readonly WeekDay $dayOfWeek,
        private TimeOfDay $startTime,
        private TimeOfDay $endTime,
        private bool $active
    ) {
        if (!$startTime->isBefore($endTime)) {
            throw new InvalidArgumentException(
                "Horario inválido: inicio {$startTime->value()} debe ser anterior a fin {$endTime->value()}"
            );
        }
    }

    public static function create(
        ?int $id,
        int $barberId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        bool $active = true
    ): self {
        return new self(
            $id,
            $barberId,
            new WeekDay($dayOfWeek),
            new TimeOfDay($startTime),
            new TimeOfDay($endTime),
            $active
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function dayOfWeek(): WeekDay
    {
        return $this->dayOfWeek;
    }

    public function startTime(): TimeOfDay
    {
        return $this->startTime;
    }

    public function endTime(): TimeOfDay
    {
        return $this->endTime;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function changeHours(string $startTime, string $endTime): void
    {
        $start = new TimeOfDay($startTime);
        $end   = new TimeOfDay($endTime);

        if (!$start->isBefore($end)) {
            throw new InvalidArgumentException(
                "Horario inválido: inicio {$start->value()} debe ser anterior a fin {$end->value()}"
            );
        }

        $this->startTime = $start;
        $this->endTime   = $end;
    }

    public function deactivate(): void
    {
        $this->active = false;
    }
}
