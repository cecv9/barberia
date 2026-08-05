<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use DomainException;

/**
 * Caso de uso: reactivar un barbero (admin).
 */
final class ReactivateBarberHandler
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

        $barber->activate();

        return $this->barbers->save($barber);
    }
}
