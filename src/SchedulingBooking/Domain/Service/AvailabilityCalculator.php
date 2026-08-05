<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Service;

use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use DateTimeImmutable;

/**
 * Servicio de dominio: AvailabilityCalculator (Disponibilidad).
 *
 * La disponibilidad NO se persiste: se calcula al vuelo (doc §4.1).
 * A partir del horario laboral del barbero para una fecha, sus bloqueos y
 * sus citas, genera la grilla de slots de 30 minutos con estado:
 *
 *   { inicio, fin, estado: disponible | ocupado | bloqueado, appointmentId?, motivo? }
 *
 * Fase 1 del flujo (doc §9.3): un slot de 30 min está disponible si no lo
 * cubre ninguna cita (pending/completed) ni un ScheduleBlock.
 * Fase 2 (validar que la duración del servicio quepa) la hace el agregado
 * Appointment al confirmar.
 */
final class AvailabilityCalculator
{
    public const SLOT_MINUTES = 30;

    public const STATE_AVAILABLE = 'disponible';
    public const STATE_OCCUPIED  = 'ocupado';
    public const STATE_BLOCKED   = 'bloqueado';

    /**
     * @param array<int, TimeSlot> $workingRanges rangos laborales del día
     * @param array<int, TimeSlot> $blocks        bloqueos que cruzan el día
     * @param array<int, Appointment> $appointments citas del barbero en el día
     * @return array<int, array{inicio: string, fin: string, estado: string, appointmentId: ?int, motivo: ?string}>
     */
    public function calculate(array $workingRanges, array $blocks, array $appointments): array
    {
        $slots = [];

        foreach ($workingRanges as $range) {
            $slots = array_merge($slots, $this->generateHalfHourSlots($range));
        }

        return array_map(
            fn (array $slot) => $this->classify($slot, $blocks, $appointments),
            $slots
        );
    }

    /** @return array<int, array{inicio: string, fin: string}> */
    private function generateHalfHourSlots(TimeSlot $range): array
    {
        $slots = [];
        $cursor = $range->start();

        while ($cursor->modify('+' . self::SLOT_MINUTES . ' minutes') <= $range->end()) {
            $end = $cursor->modify('+' . self::SLOT_MINUTES . ' minutes');
            $slots[] = [
                'inicio' => $cursor->format('Y-m-d H:i:s'),
                'fin'    => $end->format('Y-m-d H:i:s'),
            ];
            $cursor = $end;
        }

        return $slots;
    }

    /**
     * @param array<int, TimeSlot> $blocks
     * @param array<int, Appointment> $appointments
     * @return array{inicio: string, fin: string, estado: string, appointmentId: ?int, motivo: ?string}
     */
    private function classify(array $slot, array $blocks, array $appointments): array
    {
        $slotRange = TimeSlot::fromStrings($slot['inicio'], $slot['fin']);

        // 1) ¿Bloqueado por ScheduleBlock?
        foreach ($blocks as $block) {
            if ($slotRange->overlaps($block)) {
                return $slot + [
                    'estado'        => self::STATE_BLOCKED,
                    'appointmentId' => null,
                    'motivo'        => 'Bloqueo del barbero',
                ];
            }
        }

        // 2) ¿Ocupado por una cita (pending/completed)?
        foreach ($appointments as $appointment) {
            if (!$appointment->status()->occupiesSlot()) {
                continue;
            }
            if ($slotRange->overlaps($appointment->timeSlot())) {
                return $slot + [
                    'estado'        => self::STATE_OCCUPIED,
                    'appointmentId' => $appointment->id(),
                    'motivo'        => $appointment->serviceSnapshot()->name(),
                ];
            }
        }

        // 3) Disponible
        return $slot + [
            'estado'        => self::STATE_AVAILABLE,
            'appointmentId' => null,
            'motivo'        => null,
        ];
    }
}
