<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use DomainException;

/**
 * Caso de uso: actualizar datos de un barbero (admin).
 */
final class UpdateBarberHandler
{
    public function __construct(private readonly BarberRepositoryInterface $barbers)
    {
    }

    public function __invoke(int $id, string $name, string $phone, ?string $email = null): Barber
    {
        $barber = $this->barbers->findById($id);

        if ($barber === null) {
            throw new DomainException("Barbero {$id} no encontrado");
        }

        $barber->rename($name);
        $barber->changeContact($phone, $email);

        return $this->barbers->save($barber);
    }
}
