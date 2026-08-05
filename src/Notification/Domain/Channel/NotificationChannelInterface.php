<?php

declare(strict_types=1);

namespace Barberia\Notification\Domain\Channel;

/**
 * Puerto: canal externo de notificación (email, WhatsApp, ...).
 *
 * Las implementaciones viven en Infrastructure/Channel. Un canal que no
 * puede entregar (destinatario sin email, canal deshabilitado) devuelve
 * false SIN lanzar: la notificación dentro del sistema (BD) es la fuente
 * de verdad y nunca depende de estos canales.
 */
interface NotificationChannelInterface
{
    /** Nombre corto para logs ('email', 'whatsapp'). */
    public function name(): string;

    /**
     * Intenta entregar el mensaje. Devuelve true si el canal lo aceptó.
     * NO debe lanzar excepciones por fallos de entrega — registrar y
     * devolver false.
     */
    public function send(Recipient $recipient, string $subject, string $body): bool;
}
