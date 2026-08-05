<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain\Repository;

use Barberia\Identity\Domain\GuestCustomer;

/**
 * Repositorio de GuestCustomer (invitados — identificados por teléfono).
 */
interface GuestCustomerRepositoryInterface
{
    public function findById(int $id): ?GuestCustomer;

    public function findByPhone(string $phone): ?GuestCustomer;

    public function save(GuestCustomer $guest): GuestCustomer;
}
