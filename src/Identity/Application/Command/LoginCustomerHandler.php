<?php

declare(strict_types=1);

namespace Barberia\Identity\Application\Command;

use Barberia\Identity\Domain\Customer;
use Barberia\Identity\Domain\Repository\CustomerRepositoryInterface;
use DomainException;

/**
 * Caso de uso: iniciar sesión de cliente (regla #17).
 * El identificador puede ser el teléfono O el email + contraseña.
 */
final class LoginCustomerHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers)
    {
    }

    public function __invoke(string $identifier, string $password): Customer
    {
        $customer = $this->customers->findByPhoneOrEmail($identifier);

        if ($customer === null || !$customer->verifyPassword($password)) {
            throw new DomainException('Credenciales incorrectas.');
        }

        return $customer;
    }
}
