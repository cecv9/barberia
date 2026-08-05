<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Infrastructure\Repository;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de Barber (tabla barbers).
 * La consulta hasFuturePendingAppointments cruza el contexto Scheduling/Booking
 * (tabla appointments) — consulta síncrona permitida (doc §6.3).
 */
final class MySqlBarberRepository implements BarberRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findAll(bool $activeOnly = false): array
    {
        $sql = 'SELECT id, name, phone, email, active, created_at FROM barbers';
        if ($activeOnly) {
            $sql .= ' WHERE active = 1';
        }
        $sql .= ' ORDER BY name';

        $rows = $this->db->query($sql)->fetchAll();

        return array_map(fn (array $row) => $this->hydrate($row), $rows);
    }

    public function findById(int $id): ?Barber
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, phone, email, active, created_at FROM barbers WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function save(Barber $barber): Barber
    {
        if ($barber->id() === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO barbers (name, phone, email, active, created_at)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $barber->name(),
                $barber->phone(),
                $barber->email(),
                $barber->isActive() ? 1 : 0,
                $barber->createdAt(),
            ]);

            return $this->findById((int) $this->db->lastInsertId()) ?? $barber;
        }

        $stmt = $this->db->prepare(
            'UPDATE barbers SET name = ?, phone = ?, email = ?, active = ? WHERE id = ?'
        );
        $stmt->execute([
            $barber->name(),
            $barber->phone(),
            $barber->email(),
            $barber->isActive() ? 1 : 0,
            $barber->id(),
        ]);

        return $this->findById($barber->id()) ?? $barber;
    }

    public function hasFuturePendingAppointments(int $barberId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT EXISTS(
                SELECT 1 FROM appointments
                WHERE barber_id = ? AND status = 'pending' AND start_datetime > NOW()
             )"
        );
        $stmt->execute([$barberId]);

        return (bool) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Barber
    {
        return Barber::create(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['phone'],
            $row['email'] !== null ? (string) $row['email'] : null,
            (bool) $row['active'],
            (string) $row['created_at']
        );
    }
}
