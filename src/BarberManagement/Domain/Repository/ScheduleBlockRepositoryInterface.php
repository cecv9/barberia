<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain\Repository;

use Barberia\BarberManagement\Domain\ScheduleBlock;

/**
 * Repositorio de ScheduleBlock (bloqueos de horario).
 */
interface ScheduleBlockRepositoryInterface
{
    /** @return array<int, ScheduleBlock> */
    public function findByBarber(int $barberId): array;

    public function findById(int $id): ?ScheduleBlock;

    public function save(ScheduleBlock $block): ScheduleBlock;

    public function delete(int $id): void;

    /**
     * Regla #15: ¿el rango cruza citas confirmadas (pending/completed)?
     * Consulta síncrona al contexto Scheduling/Booking (appointments).
     */
    public function overlapsConfirmedAppointments(
        int $barberId,
        string $startDateTime,
        string $endDateTime
    ): bool;
}
