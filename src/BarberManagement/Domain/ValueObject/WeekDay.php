<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Día de la semana (0 = domingo ... 6 = sábado).
 * Value object inmutable del módulo BarberManagement.
 */
final class WeekDay
{
    public const SUNDAY    = 0;
    public const MONDAY    = 1;
    public const TUESDAY   = 2;
    public const WEDNESDAY = 3;
    public const THURSDAY  = 4;
    public const FRIDAY    = 5;
    public const SATURDAY  = 6;

    private readonly int $value;

    public function __construct(int $value)
    {
        if ($value < 0 || $value > 6) {
            throw new InvalidArgumentException("Día de semana inválido: {$value} (debe ser 0-6)");
        }
        $this->value = $value;
    }

    public function value(): int
    {
        return $this->value;
    }

    /** Nombres en español para la UI. */
    public function name(): string
    {
        return ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'][$this->value];
    }

    public function equals(WeekDay $other): bool
    {
        return $this->value === $other->value;
    }
}
