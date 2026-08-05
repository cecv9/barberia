<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain\Repository;

use Barberia\BarberManagement\Domain\Service;

/**
 * Repositorio de Service (catálogo por barbero).
 */
interface ServiceRepositoryInterface
{
    /** @return array<int, Service> */
    public function findByBarber(int $barberId, bool $activeOnly = false): array;

    public function findById(int $id): ?Service;

    public function save(Service $service): Service;
}
