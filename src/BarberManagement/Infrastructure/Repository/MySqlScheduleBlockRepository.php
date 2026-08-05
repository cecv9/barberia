<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Infrastructure\Repository;

use Barberia\BarberManagement\Domain\Repository\ScheduleBlockRepositoryInterface;
use Barberia\BarberManagement\Domain\ScheduleBlock;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de ScheduleBlock (tabla schedule_blocks).
 *
 * overlapsConfirmedAppointments cruza el contexto Scheduling/Booking
 * (tabla appointments) — consulta síncrona permitida (doc §6.3).
 */
final class MySqlScheduleBlockRepository implements ScheduleBlockRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    /**
     * Lista bloqueos del barbero: futuros (end >= hoy) y, si no hay,
     * todos los recientes. Ordenados por inicio.
     */
    public function findByBarber(int $barberId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, start_datetime, end_datetime, reason, created_at
             FROM schedule_blocks WHERE barber_id = ?
             ORDER BY start_datetime DESC LIMIT 100'
        );
        $stmt->execute([$barberId]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?ScheduleBlock
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, start_datetime, end_datetime, reason, created_at
             FROM schedule_blocks WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function save(ScheduleBlock $block): ScheduleBlock
    {
        $stmt = $this->db->prepare(
            'INSERT INTO schedule_blocks (barber_id, start_datetime, end_datetime, reason, created_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $block->barberId(),
            $block->startDateTime(),
            $block->endDateTime(),
            $block->reason(),
            $block->createdAt(),
        ]);

        return $this->findById((int) $this->db->lastInsertId()) ?? $block;
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM schedule_blocks WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function overlapsConfirmedAppointments(
        int $barberId,
        string $startDateTime,
        string $endDateTime
    ): bool {
        $stmt = $this->db->prepare(
            "SELECT EXISTS(
                SELECT 1 FROM appointments
                WHERE barber_id = ?
                  AND status IN ('pending', 'completed')
                  AND start_datetime < ? AND end_datetime > ?
             )"
        );
        $stmt->execute([$barberId, $endDateTime, $startDateTime]);

        return (bool) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): ScheduleBlock
    {
        return ScheduleBlock::create(
            (int) $row['id'],
            (int) $row['barber_id'],
            (string) $row['start_datetime'],
            (string) $row['end_datetime'],
            $row['reason'] !== null ? (string) $row['reason'] : null,
            (string) $row['created_at']
        );
    }
}
