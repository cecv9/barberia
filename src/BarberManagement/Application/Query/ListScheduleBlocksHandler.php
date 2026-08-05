<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Query;

use Barberia\BarberManagement\Domain\Repository\ScheduleBlockRepositoryInterface;
use Barberia\BarberManagement\Domain\ScheduleBlock;

/**
 * Consulta: listar bloqueos de horario de un barbero (futuros, ordenados).
 * @return array<int, ScheduleBlock>
 */
final class ListScheduleBlocksHandler
{
    public function __construct(private readonly ScheduleBlockRepositoryInterface $blocks)
    {
    }

    public function __invoke(int $barberId): array
    {
        return $this->blocks->findByBarber($barberId);
    }
}
