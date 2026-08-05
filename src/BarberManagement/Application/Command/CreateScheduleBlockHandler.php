<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\ScheduleBlockRepositoryInterface;
use Barberia\BarberManagement\Domain\ScheduleBlock;
use DomainException;

/**
 * Caso de uso: crear un bloqueo de horario (admin — regla #11).
 *
 * Regla #15: NO se permite crear un bloqueo que cruce citas confirmadas
 * (pending/completed). El admin debe resolverlas antes (cancelar o reasignar).
 */
final class CreateScheduleBlockHandler
{
    public function __construct(
        private readonly ScheduleBlockRepositoryInterface $blocks,
        private readonly BarberRepositoryInterface $barbers
    ) {
    }

    public function __invoke(
        int $barberId,
        string $startDateTime,
        string $endDateTime,
        ?string $reason = null
    ): ScheduleBlock {
        if ($this->barbers->findById($barberId) === null) {
            throw new DomainException("Barbero {$barberId} no encontrado");
        }

        if ($this->blocks->overlapsConfirmedAppointments($barberId, $startDateTime, $endDateTime)) {
            throw new DomainException(
                'No se puede crear el bloqueo: cruza citas ya confirmadas. ' .
                'Resuélvelas primero (cancelar o reasignar) — regla de negocio #15.'
            );
        }

        $block = ScheduleBlock::create(null, $barberId, $startDateTime, $endDateTime, $reason);

        return $this->blocks->save($block);
    }
}
