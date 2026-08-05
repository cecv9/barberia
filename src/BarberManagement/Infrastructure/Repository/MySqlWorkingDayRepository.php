<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Infrastructure\Repository;

use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use Barberia\BarberManagement\Domain\WorkingDay;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de WorkingDay (tabla working_days).
 */
final class MySqlWorkingDayRepository implements WorkingDayRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findByBarber(int $barberId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, day_of_week, start_time, end_time, active
             FROM working_days WHERE barber_id = ?
             ORDER BY day_of_week, start_time'
        );
        $stmt->execute([$barberId]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?WorkingDay
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, day_of_week, start_time, end_time, active
             FROM working_days WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function save(WorkingDay $day): WorkingDay
    {
        if ($day->id() === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO working_days (barber_id, day_of_week, start_time, end_time, active)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $day->barberId(),
                $day->dayOfWeek()->value(),
                $day->startTime()->value(),
                $day->endTime()->value(),
                $day->isActive() ? 1 : 0,
            ]);

            return $this->findById((int) $this->db->lastInsertId()) ?? $day;
        }

        $stmt = $this->db->prepare(
            'UPDATE working_days SET start_time = ?, end_time = ?, active = ? WHERE id = ?'
        );
        $stmt->execute([
            $day->startTime()->value(),
            $day->endTime()->value(),
            $day->isActive() ? 1 : 0,
            $day->id(),
        ]);

        return $this->findById($day->id()) ?? $day;
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM working_days WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function overlaps(
        int $barberId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $excludeId = null
    ): bool {
        // La exclusión de la propia fila debe ir DENTRO del EXISTS; fuera
        // produciría SQL inválido (SELECT EXISTS(...) AND id != ?).
        $exclude = $excludeId !== null ? ' AND id != ?' : '';

        $sql = 'SELECT EXISTS(
                    SELECT 1 FROM working_days
                    WHERE barber_id = ? AND day_of_week = ? AND active = 1
                      AND start_time < ? AND end_time > ?' . $exclude . '
                )';
        $params = [$barberId, $dayOfWeek, $endTime, $startTime];

        if ($excludeId !== null) {
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): WorkingDay
    {
        return WorkingDay::create(
            (int) $row['id'],
            (int) $row['barber_id'],
            (int) $row['day_of_week'],
            (string) $row['start_time'],
            (string) $row['end_time'],
            (bool) $row['active']
        );
    }
}
