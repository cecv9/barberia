<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain\Repository;

use Barberia\BarberManagement\Domain\WorkingDay;

/**
 * Repositorio de WorkingDay (horarios laborales).
 */
interface WorkingDayRepositoryInterface
{
    /** @return array<int, WorkingDay> */
    public function findByBarber(int $barberId): array;

    public function findById(int $id): ?WorkingDay;

    public function save(WorkingDay $day): WorkingDay;

    public function delete(int $id): void;

    /**
     * ¿Solapa con otra fila del MISMO barbero y MISMO día?
     * (Horario partido permitido, pero las filas no pueden solaparse entre sí.)
     *
     * @param int|null $excludeId id de la fila que se está editando (evita auto-conflicto)
     */
    public function overlaps(
        int $barberId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $excludeId = null
    ): bool;
}
