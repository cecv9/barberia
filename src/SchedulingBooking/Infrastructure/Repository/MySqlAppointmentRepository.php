<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Repository;

use Barberia\SchedulingBooking\Domain\Appointment;
use Barberia\SchedulingBooking\Domain\AppointmentStatus;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentRepositoryInterface;
use Barberia\SchedulingBooking\Domain\ValueObject\Booker;
use Barberia\SchedulingBooking\Domain\ValueObject\ServiceSnapshot;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de Appointment (tabla appointments).
 *
 * Mapea el agregado a la tabla central:
 *  - Booker → customer_id / guest_customer_id (una sola con valor — XOR)
 *  - ServiceSnapshot → service_name / service_duration / service_price (regla #10)
 *  - TimeSlot → start_datetime / end_datetime
 */
final class MySqlAppointmentRepository implements AppointmentRepositoryInterface
{
    private PDO $db;

    private const COLUMNS = 'id, barber_id, customer_id, guest_customer_id, service_id,
        service_name, service_duration, service_price,
        start_datetime, end_datetime, status, booking_code, created_by, created_at,
        cancelled_at, completed_at, no_show_at';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findById(int $id): ?Appointment
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM appointments WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByBookingCode(string $bookingCode): ?Appointment
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM appointments WHERE booking_code = ?');
        $stmt->execute([$bookingCode]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByBarberBetween(int $barberId, TimeSlot $range): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM appointments
             WHERE barber_id = ? AND start_datetime < ? AND end_datetime > ?
             ORDER BY start_datetime'
        );
        $stmt->execute([$barberId, $range->endString(), $range->startString()]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findByBarberAndDate(int $barberId, string $date): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM appointments
             WHERE barber_id = ? AND start_datetime >= ? AND start_datetime < ?
             ORDER BY start_datetime'
        );
        $stmt->execute([$barberId, $date . ' 00:00:00', date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00']);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findConflicting(int $barberId, TimeSlot $slot, ?int $excludeId = null): array
    {
        $sql = 'SELECT ' . self::COLUMNS . '
                FROM appointments
                WHERE barber_id = ? AND status IN (\'pending\', \'completed\')
                  AND start_datetime < ? AND end_datetime > ?';

        $params = [$barberId, $slot->endString(), $slot->startString()];

        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function save(Appointment $appointment): Appointment
    {
        $data = $appointment->toArray();

        if ($data['id'] === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO appointments
                    (barber_id, customer_id, guest_customer_id, service_id,
                     service_name, service_duration, service_price,
                     start_datetime, end_datetime, status, booking_code, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['barber_id'],
                $data['booker_type'] === 'customer' ? $data['booker_id'] : null,
                $data['booker_type'] === 'guest' ? $data['booker_id'] : null,
                $data['service_id'],
                $data['service_name'],
                $data['service_duration'],
                $data['service_price'],
                $data['start_datetime'],
                $data['end_datetime'],
                $data['status'],
                $data['booking_code'],
                $data['created_by'],
                $data['created_at'],
            ]);

            // Asignar el id a la MISMA instancia para no perder sus eventos
            // de dominio pendientes (pullEvents).
            $appointment->assignId((int) $this->db->lastInsertId());

            return $appointment;
        }

        $stmt = $this->db->prepare(
            'UPDATE appointments SET
                barber_id = ?, customer_id = ?, guest_customer_id = ?,
                service_id = ?, service_name = ?, service_duration = ?, service_price = ?,
                start_datetime = ?, end_datetime = ?, status = ?,
                cancelled_at = ?, completed_at = ?, no_show_at = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['barber_id'],
            $data['booker_type'] === 'customer' ? $data['booker_id'] : null,
            $data['booker_type'] === 'guest' ? $data['booker_id'] : null,
            $data['service_id'],
            $data['service_name'],
            $data['service_duration'],
            $data['service_price'],
            $data['start_datetime'],
            $data['end_datetime'],
            $data['status'],
            $data['cancelled_at'],
            $data['completed_at'],
            $data['no_show_at'],
            $data['id'],
        ]);

        // Devolver la MISMA instancia (ya mutada por la transición) para no
        // perder sus eventos de dominio pendientes (pullEvents).
        return $appointment;
    }

    public function lockBarberAgenda(int $barberId): ?bool
    {
        // SELECT ... FOR UPDATE sobre la fila del barbero: dos transacciones
        // que intenten reservar al mismo barbero se serializan aquí, y la
        // segunda ve la cita insertada por la primera al validar solapes.
        // Fuera de una transacción no bloquea, pero sigue verificando existencia.
        $stmt = $this->db->prepare('SELECT active FROM barbers WHERE id = ? FOR UPDATE');
        $stmt->execute([$barberId]);
        $active = $stmt->fetchColumn();

        return $active === false ? null : (bool) $active;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Appointment
    {
        // Reconstruir el agregado SIN validar invariantes de nuevo (ya pasó):
        // se usa Appointment::fromState vía reflexión de create? No — el agregado
        // expone create() con validaciones; para hidratar usamos un constructor
        // estático sin validaciones vía una fábrica interna.
        return Appointment::fromState(
            (int) $row['id'],
            (int) $row['barber_id'],
            $row['customer_id'] !== null
                ? Booker::customer((int) $row['customer_id'])
                : Booker::guest((int) $row['guest_customer_id']),
            new ServiceSnapshot(
                (int) $row['service_id'],
                (string) $row['service_name'],
                (int) $row['service_duration'],
                (string) $row['service_price']
            ),
            TimeSlot::fromStrings((string) $row['start_datetime'], (string) $row['end_datetime']),
            AppointmentStatus::from((string) $row['status']),
            (string) $row['booking_code'],
            (string) $row['created_by'],
            (string) $row['created_at'],
            $row['cancelled_at'] !== null ? (string) $row['cancelled_at'] : null,
            $row['completed_at'] !== null ? (string) $row['completed_at'] : null,
            $row['no_show_at'] !== null ? (string) $row['no_show_at'] : null
        );
    }
}
