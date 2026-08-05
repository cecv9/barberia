<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain;

use InvalidArgumentException;

/**
 * Entidad: ScheduleBlock (bloqueo de horario).
 *
 * Reglas de negocio aplicadas:
 *  - Regla #11: solo el administrador puede crearlos (el controlador admin
 *    lo garantiza; no hay vía pública).
 *  - Regla #15: NO se permite crear un bloqueo que cruce citas confirmadas
 *    (pending/completed); el admin debe resolverlas antes. La verificación
 *    cruza el contexto Scheduling/Booking y se hace en el caso de uso.
 */
final class ScheduleBlock
{
    private function __construct(
        private readonly ?int $id,
        private readonly int $barberId,
        private string $startDateTime,
        private string $endDateTime,
        private ?string $reason,
        private string $createdAt
    ) {
        $this->assertValidRange($startDateTime, $endDateTime);
    }

    public static function create(
        ?int $id,
        int $barberId,
        string $startDateTime,
        string $endDateTime,
        ?string $reason = null,
        ?string $createdAt = null
    ): self {
        return new self(
            $id,
            $barberId,
            self::normalizeDateTime($startDateTime, 'inicio'),
            self::normalizeDateTime($endDateTime, 'fin'),
            $reason !== '' ? $reason : null,
            $createdAt ?? date('Y-m-d H:i:s')
        );
    }

    /**
     * Normaliza al formato canónico 'Y-m-d H:i:s' (la comparación lexicográfica
     * solo es cronológica si TODOS los valores comparten formato). Acepta el
     * formato del input datetime-local ('2026-08-02T14:30') y variantes con
     * segundos; rechaza cualquier valor que no sea una fecha real.
     */
    private static function normalizeDateTime(string $value, string $label): string
    {
        $value = trim($value);

        foreach (['Y-m-d H:i:s', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!' . $format, $value);

            if ($parsed !== false && ($parsed->format($format) === $value)) {
                return $parsed->format('Y-m-d H:i:s');
            }
        }

        throw new InvalidArgumentException(
            "Bloqueo inválido: {$label} \"{$value}\" no es una fecha válida."
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function startDateTime(): string
    {
        return $this->startDateTime;
    }

    public function endDateTime(): string
    {
        return $this->endDateTime;
    }

    public function reason(): ?string
    {
        return $this->reason;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    private function assertValidRange(string $start, string $end): void
    {
        if ($start >= $end) {
            throw new InvalidArgumentException(
                "Bloqueo inválido: inicio {$start} debe ser anterior a fin {$end}"
            );
        }
    }
}
