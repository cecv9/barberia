<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\Repository;

use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentStatus;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;

/**
 * Repositorio de Appointment (agregado raíz del core domain).
 * La implementación concreta vive en Infrastructure (MySqlAppointmentRepository).
 */
interface AppointmentRepositoryInterface
{
    public function findById(int $id): ?Appointment;

    public function findByBookingCode(string $bookingCode): ?Appointment;

    /**
     * Citas de un barbero dentro de un rango [start, end).
     * Se usa para disponibilidad, agenda del día y detección de solapamientos.
     *
     * @return array<int, Appointment>
     */
    public function findByBarberBetween(int $barberId, TimeSlot $range): array;

    /**
     * Citas de un barbero entre dos fechas (para agenda del barbero).
     * @return array<int, Appointment>
     */
    public function findByBarberAndDate(int $barberId, string $date): array;

    /**
     * Citas que se solapan con el slot dado (pending/completed), excluyendo
     * opcionalmente una cita concreta (para reagendar: la propia cita).
     * @return array<int, Appointment>
     */
    public function findConflicting(int $barberId, TimeSlot $slot, ?int $excludeId = null): array;

    /** Inserta o actualiza según tenga id. Devuelve la cita persistida (con id). */
    public function save(Appointment $appointment): Appointment;

    /**
     * Serializa el acceso a la agenda de un barbero DENTRO de una transacción
     * (mutex por barbero contra reservas concurrentes del mismo slot).
     * Devuelve si el barbero existe y está activo, o null si no existe.
     */
    public function lockBarberAgenda(int $barberId): ?bool;
}
