<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain;

/**
 * Estados de una cita (AppointmentStatus).
 *
 * Transiciones permitidas (reglas de negocio):
 *   pending ──► completed   (solo el barbero)
 *   pending ──► cancelled   (solo el dueño: cuenta o bookingCode+teléfono)
 *   pending ──► no_show     (solo el barbero)
 *
 * Los valores coinciden con el ENUM de la columna appointments.status.
 */
enum AppointmentStatus: string
{
    case Pending   = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow    = 'no_show';

    /** Estados que bloquean un slot (ocupan disponibilidad). */
    public function occupiesSlot(): bool
    {
        return $this === self::Pending || $this === self::Completed;
    }
}
