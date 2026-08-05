<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use DomainException;

/**
 * Caso de uso: eliminar un día laboral (admin).
 * Eliminar una fila de horario no afecta citas ya agendadas en otros días;
 * las citas existentes validan su propio rango al crearse.
 */
final class DeleteWorkingDayHandler
{
    public function __construct(private readonly WorkingDayRepositoryInterface $workingDays)
    {
    }

    public function __invoke(int $id): void
    {
        if ($this->workingDays->findById($id) === null) {
            throw new DomainException("Horario {$id} no encontrado");
        }

        $this->workingDays->delete($id);
    }
}
