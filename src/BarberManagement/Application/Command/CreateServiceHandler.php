<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\BarberManagement\Domain\Service;
use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use DomainException;

/**
 * Caso de uso: crear un servicio del catálogo de un barbero (admin).
 * Regla #8: el catálogo es por barbero.
 */
final class CreateServiceHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $services,
        private readonly BarberRepositoryInterface $barbers
    ) {
    }

    public function __invoke(int $barberId, string $name, int $durationMinutes, string|float|int $price): Service
    {
        if ($this->barbers->findById($barberId) === null) {
            throw new DomainException("Barbero {$barberId} no encontrado");
        }

        $service = Service::create(null, $barberId, $name, $durationMinutes, $price);

        return $this->services->save($service);
    }
}
