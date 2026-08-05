<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use Barberia\BarberManagement\Domain\WorkingDay;
use DomainException;

/**
 * Caso de uso: crear un día laboral (admin).
 *
 * Regla #20: horario partido permitido (varias filas por día), pero las filas
 * del mismo día NO pueden solaparse entre sí.
 */
final class CreateWorkingDayHandler
{
    public function __construct(
        private readonly WorkingDayRepositoryInterface $workingDays,
        private readonly BarberRepositoryInterface $barbers
    ) {
    }

    public function __invoke(int $barberId, int $dayOfWeek, string $startTime, string $endTime): WorkingDay
    {
        if ($this->barbers->findById($barberId) === null) {
            throw new DomainException("Barbero {$barberId} no encontrado");
        }

        if ($this->workingDays->overlaps($barberId, $dayOfWeek, $startTime, $endTime)) {
            throw new DomainException(
                'El horario se solapa con otro ya registrado para el mismo día. ' .
                'Usa horario partido solo con bloques que no se crucen (regla #20).'
            );
        }

        $day = WorkingDay::create(null, $barberId, $dayOfWeek, $startTime, $endTime);

        return $this->workingDays->save($day);
    }
}
