<?php

declare(strict_types=1);

namespace Barberia\Notification\Application\Service;

use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\Notification\Domain\Channel\NotificationChannelInterface;
use Barberia\Notification\Domain\Channel\Recipient;
use Throwable;

/**
 * Servicio de aplicación: entrega una notificación a un barbero por los
 * canales EXTERNOS configurados (email, WhatsApp).
 *
 * Principio de diseño: los canales externos son "best effort" — la
 * notificación dentro del sistema (tabla notifications) es la fuente de
 * verdad y SIEMPRE se guarda primero (listeners On*). Si un canal externo
 * falla, se registra en error_log y la operación del cliente no se ve
 * afectada.
 */
final class ExternalNotifier
{
    /**
     * @param array<int, NotificationChannelInterface> $channels canales habilitados (puede ser vacío)
     */
    public function __construct(
        private readonly BarberRepositoryInterface $barbers,
        private readonly array $channels
    ) {
    }

    public function hasChannels(): bool
    {
        return count($this->channels) > 0;
    }

    public function notifyBarber(int $barberId, string $subject, string $body): void
    {
        if ($this->channels === []) {
            return;
        }

        $barber = $this->barbers->findById($barberId);

        if ($barber === null) {
            return;
        }

        $recipient = new Recipient($barber->name(), $barber->email(), $barber->phone());

        foreach ($this->channels as $channel) {
            try {
                $channel->send($recipient, $subject, $body);
            } catch (Throwable $e) {
                // Un canal caído no debe impedir los demás ni afectar la
                // petición del cliente.
                error_log("ExternalNotifier: canal '{$channel->name()}' falló: " . $e->getMessage());
            }
        }
    }
}
