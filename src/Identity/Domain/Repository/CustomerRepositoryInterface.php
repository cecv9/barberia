<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain\Repository;

use Barberia\Identity\Domain\Customer;

/**
 * Repositorio de Customer (clientes registrados).
 */
interface CustomerRepositoryInterface
{
    public function findById(int $id): ?Customer;

    public function findByPhone(string $phone): ?Customer;

    public function findByEmail(string $email): ?Customer;

    /** Para login (#17): busca por teléfono O email (normalizados). */
    public function findByPhoneOrEmail(string $identifier): ?Customer;

    public function save(Customer $customer): Customer;
}
