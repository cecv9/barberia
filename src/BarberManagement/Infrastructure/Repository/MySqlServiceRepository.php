<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Infrastructure\Repository;

use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\BarberManagement\Domain\Service;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de Service (tabla services).
 */
final class MySqlServiceRepository implements ServiceRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findByBarber(int $barberId, bool $activeOnly = false): array
    {
        $sql = 'SELECT id, barber_id, name, duration_minutes, price, active
                FROM services WHERE barber_id = ?';
        if ($activeOnly) {
            $sql .= ' AND active = 1';
        }
        $sql .= ' ORDER BY name';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$barberId]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?Service
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, name, duration_minutes, price, active FROM services WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function save(Service $service): Service
    {
        if ($service->id() === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO services (barber_id, name, duration_minutes, price, active)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $service->barberId(),
                $service->name(),
                $service->durationMinutes(),
                $service->price(),
                $service->isActive() ? 1 : 0,
            ]);

            return $this->findById((int) $this->db->lastInsertId()) ?? $service;
        }

        $stmt = $this->db->prepare(
            'UPDATE services SET name = ?, duration_minutes = ?, price = ?, active = ? WHERE id = ?'
        );
        $stmt->execute([
            $service->name(),
            $service->durationMinutes(),
            $service->price(),
            $service->isActive() ? 1 : 0,
            $service->id(),
        ]);

        return $this->findById($service->id()) ?? $service;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Service
    {
        return Service::create(
            (int) $row['id'],
            (int) $row['barber_id'],
            (string) $row['name'],
            (int) $row['duration_minutes'],
            (string) $row['price'],
            (bool) $row['active']
        );
    }
}
