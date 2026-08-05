<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Query;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use DomainException;

/**
 * Consulta: obtener un barbero por id.
 */
final class GetBarberByIdHandler
{
    public function __construct(private readonly BarberRepositoryInterface $barbers)
    {
    }

    public function __invoke(int $id): Barber
    {
        $barber = $this->barbers->findById($id);

        if ($barber === null) {
            throw new DomainException("Barbero {$id} no encontrado");
        }

        return $barber;
    }
}
