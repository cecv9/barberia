<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Repository;

use Barberia\SchedulingBooking\Domain\AppointmentHistory;

/**
 * Repositorio de AppointmentHistory (auditoría — regla #19).
 */
interface AppointmentHistoryRepositoryInterface
{
    public function append(AppointmentHistory $history): void;

    /** @return array<int, AppointmentHistory> Historial de una cita (más reciente primero). */
    public function findByAppointment(int $appointmentId): array;
}
