<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\Query;

use Barberia\Notification\Domain\Notification;
use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;

/**
 * Consulta: notificaciones del barbero para el panel.
 *
 * @return array{
 *   unread: array<int, Notification>,
 *   recent: array<int, Notification>,
 *   unreadCount: int
 * }
 */
final class ListNotificationsHandler
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(int $barberId): array
    {
        $unread = $this->notifications->findUnreadByBarber($barberId);
        $recent = $this->notifications->findRecentByBarber($barberId);

        return [
            'unread'      => $unread,
            'recent'      => $recent,
            'unreadCount' => count($unread),
        ];
    }
}
