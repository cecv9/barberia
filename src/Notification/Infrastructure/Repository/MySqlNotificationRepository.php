<?php

declare(strict_types=1);

namespace Barberia\Notification\Infrastructure\Repository;

use Barberia\Notification\Domain\Notification;
use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de Notification (tabla notifications).
 */
final class MySqlNotificationRepository implements NotificationRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function save(Notification $notification): Notification
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (barber_id, appointment_id, type, message, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $notification->barberId(),
            $notification->appointmentId(),
            $notification->type(),
            $notification->message(),
            $notification->status(),
            $notification->createdAt(),
        ]);

        return Notification::fromState(
            (int) $this->db->lastInsertId(),
            $notification->barberId(),
            $notification->appointmentId(),
            $notification->type(),
            $notification->message(),
            $notification->status(),
            $notification->createdAt()
        );
    }

    public function findById(int $id): ?Notification
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, appointment_id, type, message, status, created_at, read_at
             FROM notifications WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function markAsRead(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET status = 'read', read_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    public function markAllAsRead(int $barberId): int
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET status = 'read', read_at = NOW()
             WHERE barber_id = ? AND status = 'unread'"
        );
        $stmt->execute([$barberId]);

        return $stmt->rowCount();
    }

    public function findUnreadByBarber(int $barberId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, barber_id, appointment_id, type, message, status, created_at, read_at
             FROM notifications
             WHERE barber_id = ? AND status = 'unread'
             ORDER BY created_at DESC"
        );
        $stmt->execute([$barberId]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findRecentByBarber(int $barberId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, barber_id, appointment_id, type, message, status, created_at, read_at
             FROM notifications
             WHERE barber_id = ?
             ORDER BY created_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$barberId]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Notification
    {
        return Notification::fromState(
            (int) $row['id'],
            (int) $row['barber_id'],
            (int) $row['appointment_id'],
            (string) $row['type'],
            (string) $row['message'],
            (string) $row['status'],
            (string) $row['created_at'],
            $row['read_at'] !== null ? (string) $row['read_at'] : null
        );
    }
}
