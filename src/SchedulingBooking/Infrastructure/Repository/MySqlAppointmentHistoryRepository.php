<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Repository;

use Barberia\SchedulingBooking\Domain\AppointmentHistory;
use Barberia\SchedulingBooking\Domain\Repository\AppointmentHistoryRepositoryInterface;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de AppointmentHistory
 * (tabla appointment_history — auditoría, regla #19).
 */
final class MySqlAppointmentHistoryRepository implements AppointmentHistoryRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function append(AppointmentHistory $history): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO appointment_history
                (appointment_id, action, previous_data, new_data, performed_by_type, performed_by_id, performed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $history->appointmentId(),
            $history->action(),
            $history->previousData() !== null ? json_encode($history->previousData(), JSON_UNESCAPED_UNICODE) : null,
            json_encode($history->newData(), JSON_UNESCAPED_UNICODE),
            $history->performedByType(),
            $history->performedById(),
            $history->performedAt(),
        ]);
    }

    public function findByAppointment(int $appointmentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT appointment_id, action, previous_data, new_data, performed_by_type, performed_by_id, performed_at
             FROM appointment_history WHERE appointment_id = ? ORDER BY performed_at DESC'
        );
        $stmt->execute([$appointmentId]);

        return array_map(
            fn (array $row) => new AppointmentHistory(
                (int) $row['appointment_id'],
                (string) $row['action'],
                $row['previous_data'] !== null ? json_decode((string) $row['previous_data'], true) : null,
                json_decode((string) $row['new_data'], true) ?? [],
                (string) $row['performed_by_type'],
                (int) $row['performed_by_id'],
                (string) $row['performed_at']
            ),
            $stmt->fetchAll()
        );
    }
}
