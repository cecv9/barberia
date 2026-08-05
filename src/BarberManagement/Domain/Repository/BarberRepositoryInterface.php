<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Domain\Repository;

use Barberia\BarberManagement\Domain\Barber;

/**
 * Repositorio de Barber. La implementación concreta vive en Infrastructure
 * (MySqlBarberRepository). El dominio depende solo de esta interfaz.
 */
interface BarberRepositoryInterface
{
    /** @return array<int, Barber> */
    public function findAll(bool $activeOnly = false): array;

    public function findById(int $id): ?Barber;

    public function save(Barber $barber): Barber;

    /**
     * Regla #16: ¿el barbero tiene citas futuras pendientes?
     * Consulta síncrona al contexto Scheduling/Booking (appointments).
     */
    public function hasFuturePendingAppointments(int $barberId): bool;
}
