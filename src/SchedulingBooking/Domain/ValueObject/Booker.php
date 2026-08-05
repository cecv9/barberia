<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value object: Booker — quién reserva la cita.
 *
 * MySQL no soporta FK polimórfica, por eso en la BD hay dos columnas
 * (customer_id / guest_customer_id). Este VO garantiza en dominio que
 * SOLO UNO de los dos tipos tiene valor (XOR).
 */
final class Booker
{
    public const TYPE_CUSTOMER = 'customer';
    public const TYPE_GUEST    = 'guest';

    private function __construct(
        private readonly string $type,
        private readonly int $id
    ) {
    }

    public static function customer(int $customerId): self
    {
        return new self(self::TYPE_CUSTOMER, $customerId);
    }

    public static function guest(int $guestCustomerId): self
    {
        return new self(self::TYPE_GUEST, $guestCustomerId);
    }

    public function type(): string
    {
        return $this->type;
    }

    public function id(): int
    {
        return $this->id;
    }

    public function isCustomer(): bool
    {
        return $this->type === self::TYPE_CUSTOMER;
    }

    public function isGuest(): bool
    {
        return $this->type === self::TYPE_GUEST;
    }

    /** @return array{booker_type: string, booker_id: int} Para persistencia e historial. */
    public function toArray(): array
    {
        return ['booker_type' => $this->type, 'booker_id' => $this->id];
    }
}
