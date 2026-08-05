<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Application\Command;

use Barberia\BarberManagement\Domain\Barber;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;

/**
 * Caso de uso: crear un barbero (admin).
 */
final class CreateBarberHandler
{
    public function __construct(private readonly BarberRepositoryInterface $barbers)
    {
    }

    public function __invoke(string $name, string $phone, ?string $email = null): Barber
    {
        $barber = Barber::create(null, $name, $phone, $email);

        return $this->barbers->save($barber);
    }
}
