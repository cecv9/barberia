<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Query;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;

/**
 * Consulta: listar barberos.
 * @param bool $activeOnly true → solo activos (vista pública del cliente).
 * @return array<int, Barber>
 */
final class ListBarbersHandler
{
    public function __construct(private readonly BarberRepositoryInterface $barbers)
    {
    }

    public function __invoke(bool $activeOnly = false): array
    {
        return $this->barbers->findAll($activeOnly);
    }
}
