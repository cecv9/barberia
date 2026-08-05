<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain;

use Barberia\Identity\Domain\ValueObject\EmailAddress;
use Barberia\Identity\Domain\ValueObject\Password;

/**
 * Agregado: User (staff interno — regla #21).
 *
 * Tabla `users` separada de `customers`, con rol `admin` o `barbero`.
 * Un barbero tiene barberId (referencia a barbers) solo si role=barbero.
 */
final class User
{
    public const ROLE_ADMIN   = 'admin';
    public const ROLE_BARBERO = 'barbero';

    private function __construct(
        private readonly ?int $id,
        private string $name,
        private readonly EmailAddress $email,
        private readonly Password $password,
        private readonly string $role,
        private readonly ?int $barberId,
        private bool $active,
        private readonly string $createdAt
    ) {
        if (!in_array($role, [self::ROLE_ADMIN, self::ROLE_BARBERO], true)) {
            throw new \InvalidArgumentException("Rol inválido: {$role}");
        }
        if ($role === self::ROLE_BARBERO && $barberId === null) {
            throw new \InvalidArgumentException('Un usuario barbero debe tener barberId.');
        }
    }

    public static function create(
        ?int $id,
        string $name,
        string $email,
        Password $password,
        string $role,
        ?int $barberId,
        bool $active = true,
        ?string $createdAt = null
    ): self {
        return new self($id, $name, new EmailAddress($email), $password, $role, $barberId, $active, $createdAt ?? date('Y-m-d H:i:s'));
    }

    public static function fromState(
        int $id,
        string $name,
        string $email,
        string $passwordHash,
        string $role,
        ?int $barberId,
        bool $active,
        string $createdAt
    ): self {
        return new self(
            $id,
            $name,
            new EmailAddress($email),
            Password::fromHash($passwordHash),
            $role,
            $barberId,
            $active,
            $createdAt
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email->value();
    }

    public function role(): string
    {
        return $this->role;
    }

    public function barberId(): ?int
    {
        return $this->barberId;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function verifyPassword(string $plainPassword): bool
    {
        return $this->password->verify($plainPassword);
    }

    /** @return array{id: ?int, name: string, email: string, role: string, barber_id: ?int, active: bool, created_at: string} */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email->value(),
            'role'       => $this->role,
            'barber_id'  => $this->barberId,
            'active'     => $this->active,
            'created_at' => $this->createdAt,
        ];
    }
}
