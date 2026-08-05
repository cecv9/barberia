<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Query;

use Barberia\SchedulingBooking\Application\Service\AppointmentContextService;
use Barberia\SchedulingBooking\Domain\Service\AvailabilityCalculator;

/**
 * Consulta: disponibilidad de un barbero para una fecha.
 *
 * Devuelve la grilla de slots de 30 min con estado
 * (disponible | ocupado | bloqueado) — contrato de la vista (doc §9.4).
 *
 * @return array<int, array{inicio: string, fin: string, estado: string, appointmentId: ?int, motivo: ?string}>
 */
final class GetAvailabilityHandler
{
    public function __construct(
        private readonly AppointmentContextService $context,
        private readonly AvailabilityCalculator $calculator
    ) {
    }

    public function __invoke(int $barberId, string $date): array
    {
        return $this->calculator->calculate(
            $this->context->workingRangesFor($barberId, $date),
            $this->context->blocksFor($barberId, $date),
            $this->context->appointmentsFor($barberId, $date)
        );
    }
}
