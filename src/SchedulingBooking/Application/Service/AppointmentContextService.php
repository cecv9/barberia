<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Service;

use Barberia\BarberManagement\Domain\Repository\ScheduleBlockRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use DateTimeImmutable;

/**
 * Servicio de aplicación: reúne el CONTEXTO de disponibilidad de un barbero
 * para una fecha concreta (consultas síncronas a Barber Management — doc §6.3):
 *
 *  - workingRanges: horario laboral del día (expandido a TimeSlot con fecha)
 *  - blocks:        ScheduleBlocks que cruzan el día
 *  - appointments:  citas del día (para disponibilidad) o conflictos (para validar)
 *
 * El agregado Appointment recibe estos datos y valida sus invariantes sin
 * depender de repositorios.
 */
final class AppointmentContextService
{
    public function __construct(
        private readonly WorkingDayRepositoryInterface $workingDays,
        private readonly ScheduleBlockRepositoryInterface $blocks,
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    /**
     * Rangos laborales del barbero para la fecha (TimeSlot con fecha completa).
     * Respeta horario partido (regla #20): varias filas por día.
     *
     * @return array<int, TimeSlot>
     */
    public function workingRangesFor(int $barberId, string $date): array
    {
        $dayOfWeek = (int) (new DateTimeImmutable($date))->format('w'); // 0=domingo ... 6=sábado (coincide con WeekDay)
        $ranges    = [];

        foreach ($this->workingDays->findByBarber($barberId) as $day) {
            if (!$day->isActive() || $day->dayOfWeek()->value() !== $dayOfWeek) {
                continue;
            }

            $ranges[] = TimeSlot::fromStrings(
                $date . ' ' . $day->startTime()->value() . ':00',
                $date . ' ' . $day->endTime()->value() . ':00'
            );
        }

        return $ranges;
    }

    /**
     * Bloqueos que cruzan el día (en TimeSlot con fecha).
     * @return array<int, TimeSlot>
     */
    public function blocksFor(int $barberId, string $date): array
    {
        $dayStart = new DateTimeImmutable($date . ' 00:00:00');
        $dayEnd   = $dayStart->modify('+1 day');
        $dayRange = new TimeSlot($dayStart, $dayEnd);

        $blocks = [];

        foreach ($this->blocks->findByBarber($barberId) as $block) {
            $slot = TimeSlot::fromStrings($block->startDateTime(), $block->endDateTime());

            if ($slot->overlaps($dayRange)) {
                $blocks[] = $slot;
            }
        }

        return $blocks;
    }

    /**
     * Todas las citas del barbero en el día (para la grilla de disponibilidad).
     * @return array<int, Appointment>
     */
    public function appointmentsFor(int $barberId, string $date): array
    {
        $dayStart = new DateTimeImmutable($date . ' 00:00:00');

        return $this->appointments->findByBarberBetween(
            $barberId,
            new TimeSlot($dayStart, $dayStart->modify('+1 day'))
        );
    }

    /**
     * Citas en conflicto con un slot (pending/completed), excluyendo opcionalmente una.
     * Se devuelven como TimeSlot[] porque el agregado Appointment solo trabaja
     * con slots (no conoce las citas ajenas).
     *
     * @return array<int, TimeSlot>
     */
    public function conflictsFor(int $barberId, TimeSlot $slot, ?int $excludeId = null): array
    {
        return array_map(
            fn (Appointment $appointment) => $appointment->timeSlot(),
            $this->appointments->findConflicting($barberId, $slot, $excludeId)
        );
    }
}
