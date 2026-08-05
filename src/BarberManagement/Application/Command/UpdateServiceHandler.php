<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\BarberManagement\Domain\Service;
use DomainException;

/**
 * Caso de uso: actualizar un servicio del catálogo (admin).
 */
final class UpdateServiceHandler
{
    public function __construct(private readonly ServiceRepositoryInterface $services)
    {
    }

    public function __invoke(int $id, string $name, int $durationMinutes, string|float|int $price): Service
    {
        $service = $this->services->findById($id);

        if ($service === null) {
            throw new DomainException("Servicio {$id} no encontrado");
        }

        $service->rename($name);
        $service->changeDetails($durationMinutes, $price);

        return $this->services->save($service);
    }
}
