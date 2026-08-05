<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\ScheduleBlockRepositoryInterface;
use DomainException;

/**
 * Caso de uso: eliminar un bloqueo de horario (admin).
 */
final class DeleteScheduleBlockHandler
{
    public function __construct(private readonly ScheduleBlockRepositoryInterface $blocks)
    {
    }

    public function __invoke(int $id): void
    {
        if ($this->blocks->findById($id) === null) {
            throw new DomainException("Bloqueo {$id} no encontrado");
        }

        $this->blocks->delete($id);
    }
}
