<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Query;

use DateTimeImmutable;

/**
 * Consulta: agenda del día de un barbero (panel del barbero).
 *
 * @return array<int, array<string, mixed>> filas enriquecidas del read model
 */
final class GetBarberDayAgendaHandler
{
    public function __construct(private readonly AppointmentReadModelInterface $readModel)
    {
    }

    public function __invoke(int $barberId, ?string $date = null): array
    {
        $date = $date ?? (new DateTimeImmutable('now'))->format('Y-m-d');

        return $this->readModel->getDayAgenda($barberId, $date);
    }
}
