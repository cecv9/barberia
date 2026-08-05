<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value object: ServiceSnapshot — copia congelada del servicio al agendar.
 *
 * Regla #10: el precio y la duración quedan "congelados" en la cita;
 * cambios futuros en el catálogo (services) NO afectan citas ya creadas.
 */
final class ServiceSnapshot
{
    private readonly string $name;

    public function __construct(
        private readonly int $serviceId,
        string $name,
        private readonly int $durationMinutes,
        private readonly string $price
    ) {
        // El trim debe aplicarse ANTES de asignar la propiedad: con promoted
        // property el valor quedaba sin recortar (solo se validaba el recortado).
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Nombre del servicio inválido');
        }
        if ($durationMinutes <= 0 || $durationMinutes > 600) {
            throw new InvalidArgumentException("Duración inválida: {$durationMinutes}");
        }
        if (!is_numeric($price) || (float) $price < 0) {
            throw new InvalidArgumentException("Precio inválido: {$price}");
        }

        $this->name = $name;
    }

    public function serviceId(): int
    {
        return $this->serviceId;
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

    /** @return array<string, mixed> Para historial y notificaciones. */
    public function toArray(): array
    {
        return [
            'service_id'       => $this->serviceId,
            'service_name'     => $this->name,
            'service_duration' => $this->durationMinutes,
            'service_price'    => $this->price,
        ];
    }
}
