<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Hora del día (HH:MM). Value object inmutable.
 * Se usa para start_time / end_time de WorkingDay.
 */
final class TimeOfDay
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $value = trim($value);

        // Acepta "HH:MM" o "HH:MM:SS"; normaliza a "HH:MM"
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m) !== 1) {
            throw new InvalidArgumentException("Hora inválida: {$value} (formato HH:MM)");
        }

        $hour = (int) $m[1];
        $min  = (int) $m[2];

        if ($hour > 23 || $min > 59) {
            throw new InvalidArgumentException("Hora fuera de rango: {$value}");
        }

        $this->value = sprintf('%02d:%02d', $hour, $min);
    }

    public function value(): string
    {
        return $this->value;
    }

    /** Compara en minutos desde medianoche. */
    public function toMinutes(): int
    {
        [$h, $m] = array_map('intval', explode(':', $this->value));
        return $h * 60 + $m;
    }

    public function isBefore(TimeOfDay $other): bool
    {
        return $this->toMinutes() < $other->toMinutes();
    }
}
