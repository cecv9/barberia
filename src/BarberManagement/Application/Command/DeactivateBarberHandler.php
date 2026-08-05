<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use DomainException;

/**
 * Caso de uso: desactivar un barbero (admin).
 *
 * Regla #16: NO se permite desactivar un barbero con citas futuras
 * pendientes — el admin debe reasignarlas o cancelarlas primero.
 */
final class DeactivateBarberHandler
{
    public function __construct(private readonly BarberRepositoryInterface $barbers)
    {
    }

    public function __invoke(int $id): Barber
    {
        $barber = $this->barbers->findById($id);

        if ($barber === null) {
            throw new DomainException("Barbero {$id} no encontrado");
        }

        if ($this->barbers->hasFuturePendingAppointments($id)) {
            throw new DomainException(
                'No se puede desactivar: el barbero tiene citas futuras pendientes. ' .
                'Reasigna o cancela sus citas primero (regla de negocio #16).'
            );
        }

        $barber->deactivate();

        return $this->barbers->save($barber);
    }
}
