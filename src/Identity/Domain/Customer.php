<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain;

use Barberia\Identity\Domain\ValueObject\EmailAddress;
use Barberia\Identity\Domain\ValueObject\Password;
use Barberia\Identity\Domain\ValueObject\PhoneNumber;

/**
 * Agregado: Customer (cliente registrado con cuenta).
 *
 * Reglas aplicadas:
 *  - #17: login con teléfono O email + contraseña (ambos únicos).
 *  - La contraseña se guarda SOLO como hash (Password VO).
 */
final class Customer
{
    private function __construct(
        private readonly ?int $id,
        private string $name,
        private readonly PhoneNumber $phone,
        private readonly EmailAddress $email,
        private readonly Password $password,
        private readonly string $createdAt
    ) {
        $this->assertValidName($name);
    }

    public static function create(
        ?int $id,
        string $name,
        string $phone,
        string $email,
        Password $password,
        ?string $createdAt = null
    ): self {
        return new self(
            $id,
            $name,
            new PhoneNumber($phone),
            new EmailAddress($email),
            $password,
            $createdAt ?? date('Y-m-d H:i:s')
        );
    }

    public static function fromState(
        int $id,
        string $name,
        string $phone,
        string $email,
        string $passwordHash,
        string $createdAt
    ): self {
        return new self(
            $id,
            $name,
            new PhoneNumber($phone),
            new EmailAddress($email),
            Password::fromHash($passwordHash),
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

    public function phone(): string
    {
        return $this->phone->value();
    }

    public function email(): string
    {
        return $this->email->value();
    }

    public function password(): Password
    {
        return $this->password;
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

    public function verifyPassword(string $plainPassword): bool
    {
        return $this->password->verify($plainPassword);
    }

    /** @return array{id: ?int, name: string, phone: string, email: string, created_at: string} */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'phone'      => $this->phone->value(),
            'email'      => $this->email->value(),
            'created_at' => $this->createdAt,
        ];
    }

    private function assertValidName(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new \InvalidArgumentException('El nombre es obligatorio (máx. 100 caracteres).');
        }
    }
}
