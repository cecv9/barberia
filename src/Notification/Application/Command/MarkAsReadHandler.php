<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\Command;

use Barberia\Notification\Domain\Repository\NotificationRepositoryInterface;
use DomainException;

/**
 * Caso de uso: marcar una notificación como leída (panel del barbero).
 * El barbero solo puede marcar SUS propias notificaciones.
 */
final class MarkAsReadHandler
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function __invoke(int $notificationId, int $staffBarberId): void
    {
        $notification = $this->notifications->findById($notificationId);

        if ($notification === null) {
            throw new DomainException("Notificación {$notificationId} no encontrada.");
        }

        if ($notification->barberId() !== $staffBarberId) {
            throw new DomainException('Solo puedes gestionar tus propias notificaciones.');
        }

        $this->notifications->markAsRead($notificationId);
    }
}
