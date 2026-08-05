<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Query;

use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\BarberManagement\Domain\Service;

/**
 * Consulta: listar servicios de un barbero.
 * @return array<int, Service>
 */
final class ListServicesHandler
{
    public function __construct(private readonly ServiceRepositoryInterface $services)
    {
    }

    public function __invoke(int $barberId, bool $activeOnly = false): array
    {
        return $this->services->findByBarber($barberId, $activeOnly);
    }
}
