<?php

declare(strict_types=1);

namespace Barberia\Identity\Application\Command;

use Barberia\Identity\Domain\Repository\UserRepositoryInterface;
use DomainException;

/**
 * Caso de uso: iniciar sesión del STAFF (admin/barbero — regla #21).
 * Valida email + contraseña contra la tabla users (active=1).
 *
 * @return array{id: int, name: string, role: string, barber_id: ?int}
 */
final class LoginStaffHandler
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function __invoke(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || !$user->isActive() || !$user->verifyPassword($password)) {
            throw new DomainException('Credenciales incorrectas.');
        }

        return [
            'id'       => (int) $user->id(),
            'name'     => $user->name(),
            'role'     => $user->role(),
            'barber_id'=> $user->barberId(),
        ];
    }
}
