<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\BarberManagement\Domain\Service;
use DomainException;

/**
 * Caso de uso: activar/desactivar un servicio (admin).
 * Un servicio no se borra: las citas existentes guardan su snapshot (regla #10).
 */
final class ToggleServiceHandler
{
    public function __construct(private readonly ServiceRepositoryInterface $services)
    {
    }

    public function __invoke(int $id): Service
    {
        $service = $this->services->findById($id);

        if ($service === null) {
            throw new DomainException("Servicio {$id} no encontrado");
        }

        $service->isActive() ? $service->deactivate() : $service->activate();

        return $this->services->save($service);
    }
}
