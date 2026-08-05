<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain;

use InvalidArgumentException;

/**
 * Agregado: Service (servicio de un barbero).
 *
 * Reglas de negocio aplicadas:
 *  - Regla #8: el catálogo es POR barbero (cada uno define sus servicios).
 *  - Un servicio se desactiva (active=false), no se borra: las citas
 *    existentes guardan su snapshot (regla #10) y lo referencian por FK.
 */
final class Service
{
    private function __construct(
        private readonly ?int $id,
        private readonly int $barberId,
        private string $name,
        private int $durationMinutes,
        private string $price,
        private bool $active
    ) {
        $this->assertValidName($name);
        $this->assertValidDuration($durationMinutes);
        $this->assertValidPrice($price);
    }

    public static function create(
        ?int $id,
        int $barberId,
        string $name,
        int $durationMinutes,
        string|float|int $price,
        bool $active = true
    ): self {
        return new self($id, $barberId, $name, $durationMinutes, (string) $price, $active);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function durationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function price(): string
    {
        return $this->price;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function rename(string $name): void
    {
        $this->assertValidName($name);
        $this->name = $name;
    }

    public function changeDetails(int $durationMinutes, string|float|int $price): void
    {
        $this->assertValidDuration($durationMinutes);
        $this->assertValidPrice((string) $price);
        $this->durationMinutes = $durationMinutes;
        $this->price = (string) $price;
    }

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
            throw new InvalidArgumentException('El nombre del servicio es obligatorio (máx. 100 caracteres)');
        }
    }

    private function assertValidDuration(int $minutes): void
    {
        if ($minutes <= 0 || $minutes > 600) {
            throw new InvalidArgumentException("Duración inválida: {$minutes} minutos (1-600)");
        }
    }

    private function assertValidPrice(string $price): void
    {
        if (!is_numeric($price) || (float) $price < 0) {
            throw new InvalidArgumentException("Precio inválido: {$price}");
        }
    }
}
