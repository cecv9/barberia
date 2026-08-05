<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value object: EmailAddress (validado y normalizado a minúsculas).
 */
final class EmailAddress
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $value = strtolower(trim($value));

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false || strlen($value) > 150) {
            throw new InvalidArgumentException('El email no es válido.');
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
