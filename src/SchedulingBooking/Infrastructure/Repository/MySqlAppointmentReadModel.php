<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Repository;

use Barberia\SchedulingBooking\Application\Query\AppointmentReadModelInterface;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Read model MySQL: proyecciones enriquecidas de citas para las vistas.
 *
 * Hace JOINs con barbers/customers/guest_customers/services para presentar
 * nombres legibles. Es SOLO lectura (CQRS-lite): no muta el agregado.
 */
final class MySqlAppointmentReadModel implements AppointmentReadModelInterface
{
    private PDO $db;

    private const BASE_SELECT = '
        SELECT a.id, a.booking_code, a.status,
               a.barber_id, b.name AS barber_name,
               a.customer_id, a.guest_customer_id,
               COALESCE(c.name, g.name) AS customer_name,
               COALESCE(c.phone, g.phone) AS customer_phone,
               a.service_name, a.service_duration, a.service_price,
               a.start_datetime, a.end_datetime, a.created_by, a.created_at
        FROM appointments a
        JOIN barbers b ON b.id = a.barber_id
        LEFT JOIN customers c ON c.id = a.customer_id
        LEFT JOIN guest_customers g ON g.id = a.guest_customer_id';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function getByBookingCode(string $bookingCode): ?array
    {
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE a.booking_code = ?');
        $stmt->execute([$bookingCode]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $row['history'] = $this->getHistory((int) $row['id']);

        return $row;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE a.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $row['history'] = $this->getHistory((int) $row['id']);

        return $row;
    }

    public function getAll(?string $status = null, ?string $date = null): array
    {
        $sql    = self::BASE_SELECT . ' WHERE 1=1';
        $params = [];

        if ($status !== null && in_array($status, ['pending', 'completed', 'cancelled', 'no_show'], true)) {
            $sql .= ' AND a.status = ?';
            $params[] = $status;
        }

        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $sql .= ' AND a.start_datetime >= ? AND a.start_datetime < ?';
            $params[] = $date . ' 00:00:00';
            $params[] = date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00';
        }

        $sql .= ' ORDER BY a.start_datetime DESC LIMIT 200';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getDayAgenda(int $barberId, string $date): array
    {
        $stmt = $this->db->prepare(
            self::BASE_SELECT . '
            WHERE a.barber_id = ?
              AND a.start_datetime >= ? AND a.start_datetime < ?
            ORDER BY a.start_datetime'
        );
        $stmt->execute([
            $barberId,
            $date . ' 00:00:00',
            date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00',
        ]);

        return $stmt->fetchAll();
    }

    public function getByCustomer(int $customerId): array
    {
        $stmt = $this->db->prepare(
            self::BASE_SELECT . '
            WHERE a.customer_id = ?
            ORDER BY a.start_datetime DESC LIMIT 100'
        );
        $stmt->execute([$customerId]);

        return $stmt->fetchAll();
    }

    public function getHistory(int $appointmentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT action, previous_data, new_data, performed_by_type, performed_by_id, performed_at
             FROM appointment_history WHERE appointment_id = ? ORDER BY performed_at DESC'
        );
        $stmt->execute([$appointmentId]);

        return array_map(static function (array $h): array {
            $h['previous_data'] = $h['previous_data'] !== null ? json_decode($h['previous_data'], true) : null;
            $h['new_data']      = $h['new_data'] !== null ? json_decode($h['new_data'], true) : null;
            return $h;
        }, $stmt->fetchAll());
    }
}
