<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value object: PhoneNumber.
 *
 * Normaliza el teléfono (quita espacios y guiones) para que la búsqueda por
 * teléfono en login/agendamiento no falle por formato. Regla #17: el cliente
 * registrado inicia sesión con teléfono O email.
 */
final class PhoneNumber
{
    private readonly string $value;

    public function __construct(string $value)
    {
        // Normalizar: quitar espacios, guiones y paréntesis
        $value = preg_replace('/[\s\-()]+/', '', trim($value)) ?? '';

        if (preg_match('/^\+?[0-9]{7,20}$/', $value) !== 1) {
            throw new InvalidArgumentException('El teléfono no es válido (solo dígitos, 7-20).');
        }

        $this->value = $value;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
