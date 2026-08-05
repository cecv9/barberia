<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\Command;

use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;

/**
 * Caso de uso: marcar TODAS las notificaciones del barbero como leídas.
 * Devuelve cuántas se marcaron.
 */
final class MarkAllAsReadHandler
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(int $staffBarberId): int
    {
        return $this->notifications->markAllAsRead($staffBarberId);
    }
}
