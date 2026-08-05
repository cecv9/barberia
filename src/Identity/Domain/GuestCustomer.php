<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain;

use Barberia\Identity\Domain\ValueObject\PhoneNumber;
use InvalidArgumentException;

/**
 * Agregado: GuestCustomer (cliente invitado).
 *
 * Se identifica por TELÉFONO (único) y se busca/crea al agendar — evita
 * duplicados (doc §4.4). Sin contraseña: gestiona su cita con el
 * bookingCode + teléfono (regla #9/#7).
 */
final class GuestCustomer
{
    private function __construct(
        private readonly ?int $id,
        private string $name,
        private readonly PhoneNumber $phone,
        private readonly string $createdAt
    ) {
        $this->assertValidName($name);
    }

    public static function create(
        ?int $id,
        string $name,
        string $phone,
        ?string $createdAt = null
    ): self {
        return new self($id, $name, new PhoneNumber($phone), $createdAt ?? date('Y-m-d H:i:s'));
    }

    public static function fromState(int $id, string $name, string $phone, string $createdAt): self
    {
        return new self($id, $name, new PhoneNumber($phone), $createdAt);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function phone(): string
    {
        return $this->phone->value();
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function rename(string $name): void
    {
        $this->assertValidName($name);
        $this->name = $name;
    }

    /** @return array{id: ?int, name: string, phone: string, created_at: string} */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'phone'      => $this->phone->value(),
            'created_at' => $this->createdAt,
        ];
    }

    private function assertValidName(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('El nombre es obligatorio (máx. 100 caracteres).');
        }
    }
}
