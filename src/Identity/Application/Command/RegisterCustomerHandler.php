<?php

declare(strict_types=1);

namespace Barberia\Identity\Application\Command;

use Barberia\Identity\Domain\Customer;
use Barberia\Identity\Domain\Repository\CustomerRepositoryInterface;
use Barberia\Identity\Domain\ValueObject\Password;
use DomainException;

/**
 * Caso de uso: registrar un cliente (historia de usuario cliente #9).
 *
 * Reglas: teléfono y email ÚNICOS; contraseña ≥ 6 chars (hasheada con
 * password_hash — nunca en texto plano).
 */
final class RegisterCustomerHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers)
    {
    }

    public function __invoke(string $name, string $phone, string $email, string $password): Customer
    {
        // Unicidad (reglas de la tabla customers: UNIQUE phone y email)
        if ($this->customers->findByPhone($phone) !== null) {
            throw new DomainException('Ya existe una cuenta con ese teléfono.');
        }
        if ($this->customers->findByEmail($email) !== null) {
            throw new DomainException('Ya existe una cuenta con ese email.');
        }

        $customer = Customer::create(
            null,
            $name,
            $phone,
            $email,
            Password::fromPlain($password)
        );

        return $this->customers->save($customer);
    }
}
