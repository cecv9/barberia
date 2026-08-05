<?php

declare(strict_types=1);

namespace Barberia\Notification\Domain\Repository;

use Barberia\Notification\Domain\Notification;

/**
 * Repositorio de Notification.
 */
interface NotificationRepositoryInterface
{
    public function save(Notification $notification): Notification;

    public function findById(int $id): ?Notification;

    /** Marca una notificación como leída. */
    public function markAsRead(int $id): void;

    /** Marca TODAS las no leídas de un barbero como leídas. */
    public function markAllAsRead(int $barberId): int;

    /** @return array<int, Notification> No leídas del barbero (más recientes primero). */
    public function findUnreadByBarber(int $barberId): array;

    /** @return array<int, Notification> Últimas notificaciones del barbero. */
    public function findRecentByBarber(int $barberId, int $limit = 20): array;
}
