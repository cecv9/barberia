<?php

declare(strict_types=1);

namespace Barberia\Notification\Domain\Channel;

/**
 * DTO: destinatario de una notificación externa (email/WhatsApp).
 *
 * Copia plana de los datos de contacto del barbero — evita que el módulo
 * Notification dependa de la entidad Barber de BarberManagement.
 */
final class Recipient
{
    public function __construct(
        private readonly string $name,
        private readonly ?string $email,
        private readonly ?string $phone
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function phone(): ?string
    {
        return $this->phone;
    }
}
