<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\ValueObject;

use DateTimeImmutable;
use DateInterval;
use InvalidArgumentException;

/**
 * Value object: TimeSlot (bloque de tiempo con inicio y fin).
 *
 * Es la base de la disponibilidad y de la invariante de solapamiento:
 * dos citas del mismo barbero no pueden tener TimeSlots que se crucen.
 */
final class TimeSlot
{
    public function __construct(
        private readonly DateTimeImmutable $start,
        private readonly DateTimeImmutable $end
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException(
                'TimeSlot inválido: el fin debe ser posterior al inicio'
            );
        }
    }

    public static function fromStrings(string $start, string $end): self
    {
        return new self(new DateTimeImmutable($start), new DateTimeImmutable($end));
    }

    public function start(): DateTimeImmutable
    {
        return $this->start;
    }

    public function end(): DateTimeImmutable
    {
        return $this->end;
    }

    public function startString(): string
    {
        return $this->start->format('Y-m-d H:i:s');
    }

    public function endString(): string
    {
        return $this->end->format('Y-m-d H:i:s');
    }

    public function durationMinutes(): int
    {
        // Con timestamps se cuentan también los días (un slot que cruza
        // medianoche reportaba antes una duración incorrecta).
        return (int) (($this->end->getTimestamp() - $this->start->getTimestamp()) / 60);
    }

    /** ¿Se cruza con otro TimeSlot? (invariante de solapamiento) */
    public function overlaps(TimeSlot $other): bool
    {
        return $this->start < $other->end && $this->end > $other->start;
    }

    /** ¿Cabe completamente dentro de otro TimeSlot? (validación de horario laboral) */
    public function fitsInside(TimeSlot $container): bool
    {
        return $this->start >= $container->start && $this->end <= $container->end;
    }

    /** ¿Comienza dentro de un rango dado (sin importar el fin)? */
    public function startsWithin(TimeSlot $container): bool
    {
        return $this->start >= $container->start && $this->start < $container->end;
    }
}
