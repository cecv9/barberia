<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Query;

use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use Barberia\BarberManagement\Domain\WorkingDay;

/**
 * Consulta: listar días laborales de un barbero (ordenados por día y hora).
 * @return array<int, WorkingDay>
 */
final class ListWorkingDaysHandler
{
    public function __construct(private readonly WorkingDayRepositoryInterface $workingDays)
    {
    }

    public function __invoke(int $barberId): array
    {
        return $this->workingDays->findByBarber($barberId);
    }
}
