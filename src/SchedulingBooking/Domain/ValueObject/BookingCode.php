<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value object: BookingCode (código corto de gestión de la cita).
 *
 * Regla #18: se genera para TODAS las citas (invitados y registrados).
 * El cliente invitado lo recibe al agendar + enlace wa.me (regla #9);
 * con él (junto al teléfono) puede cancelar o reagendar su cita.
 *
 * Alfabeto sin caracteres ambiguos (0/O, 1/I/L) para que sea fácil de
 * dictar por teléfono o escribir en WhatsApp.
 */
final class BookingCode
{
    public const LENGTH = 8;

    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private readonly string $value;

    public function __construct(string $value)
    {
        $value = strtoupper(trim($value));

        if (!preg_match('/^[A-Z2-9]{' . self::LENGTH . '}$/', $value)) {
            throw new InvalidArgumentException(
                "BookingCode inválido: debe tener " . self::LENGTH . " caracteres alfanuméricos"
            );
        }

        $this->value = $value;
    }

    /** Genera un código aleatorio. La unicidad la garantiza el repositorio. */
    public static function generate(): self
    {
        $code = '';
        $max  = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return new self($code);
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
