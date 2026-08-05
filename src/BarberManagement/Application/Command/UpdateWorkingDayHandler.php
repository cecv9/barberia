<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use Barberia\BarberManagement\Domain\WorkingDay;
use DomainException;

/**
 * Caso de uso: actualizar un día laboral (admin). Valida solapamiento
 * excluyendo la propia fila (regla #20).
 */
final class UpdateWorkingDayHandler
{
    public function __construct(private readonly WorkingDayRepositoryInterface $workingDays)
    {
    }

    public function __invoke(int $id, string $startTime, string $endTime, bool $active = true): WorkingDay
    {
        $day = $this->workingDays->findById($id);

        if ($day === null) {
            throw new DomainException("Horario {$id} no encontrado");
        }

        if ($this->workingDays->overlaps(
            $day->barberId(),
            $day->dayOfWeek()->value(),
            $startTime,
            $endTime,
            $id
        )) {
            throw new DomainException(
                'El horario se solapa con otro ya registrado para el mismo día (regla #20).'
            );
        }

        $day->changeHours($startTime, $endTime);

        if (!$active) {
            $day->deactivate();
        }

        return $this->workingDays->save($day);
    }
}
