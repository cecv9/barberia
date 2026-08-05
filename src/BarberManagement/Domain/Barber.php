<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain;

use InvalidArgumentException;

/**
 * Agregado: Barber (barbero).
 *
 * Reglas de negocio aplicadas:
 *  - Un barbero se desactiva (active=false), nunca se borra de la BD.
 *  - Regla #16: NO se permite desactivar un barbero con citas futuras
 *    pendientes; el admin debe reasignarlas o cancelarlas primero.
 *    (La verificación de citas pendientes la hace el caso de uso, porque
 *    cruza el contexto Scheduling/Booking.)
 */
final class Barber
{
    private function __construct(
        private readonly ?int $id,
        private string $name,
        private string $phone,
        private ?string $email,
        private bool $active,
        private string $createdAt
    ) {
        $this->assertValidName($name);
        $this->assertValidPhone($phone);
    }

    public static function create(
        ?int $id,
        string $name,
        string $phone,
        ?string $email,
        bool $active = true,
        ?string $createdAt = null
    ): self {
        return new self(
            $id,
            $name,
            $phone,
            $email !== '' ? $email : null,
            $active,
            $createdAt ?? date('Y-m-d H:i:s')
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
        return $this->phone;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function isActive(): bool
    {
        return $this->active;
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

    public function changeContact(string $phone, ?string $email): void
    {
        $this->assertValidPhone($phone);
        $this->phone = $phone;
        $this->email = $email !== '' ? $email : null;
    }

    /** Marca el barbero como inactivo (desactivación — regla #16 validada fuera). */
    public function deactivate(): void
    {
        $this->active = false;
    }

    public function activate(): void
    {
        $this->active = true;
    }

    private function assertValidName(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('El nombre es obligatorio (máx. 100 caracteres)');
        }
    }

    private function assertValidPhone(string $phone): void
    {
        $phone = trim($phone);
        if ($phone === '' || mb_strlen($phone) > 20) {
            throw new InvalidArgumentException('El teléfono es obligatorio (máx. 20 caracteres)');
        }
    }
}
