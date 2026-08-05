<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Query;

/**
 * Read model (proyección) de citas para las vistas.
 *
 * Devuelve filas ENRIQUECIDAS (con nombre/teléfono del cliente y del barbero)
 * mediante JOINs — el agregado Appointment no conoce estos datos de presentación.
 *
 * @return array<int, array{
 *   id: int, booking_code: string, status: string,
 *   barber_id: int, barber_name: string,
 *   customer_name: string, customer_phone: string,
 *   service_name: string, service_duration: int, service_price: string,
 *   start_datetime: string, end_datetime: string,
 *   created_by: string, created_at: string
 * }>
 */
interface AppointmentReadModelInterface
{
    /** Detalle de una cita por bookingCode (para confirmación/gestión del cliente). */
    public function getByBookingCode(string $bookingCode): ?array;

    /** Detalle de una cita por id (panel admin — reasignación). */
    public function getById(int $id): ?array;

    /**
     * Lista de citas para el panel admin (filtros opcionales).
     * @param string|null $status pending|completed|cancelled|no_show
     * @param string|null $date   YYYY-MM-DD (solo ese día)
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $status = null, ?string $date = null): array;

    /** Agenda de un barbero para una fecha (día completo, ordenada por hora). */
    public function getDayAgenda(int $barberId, string $date): array;

    /**
     * Citas de un cliente registrado (mi-cuenta — historia cliente #10).
     * @return array<int, array<string, mixed>>
     */
    public function getByCustomer(int $customerId): array;

    /** Historial de cambios de una cita (read model para el detalle). */
    public function getHistory(int $appointmentId): array;
}
