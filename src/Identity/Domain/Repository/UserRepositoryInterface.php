<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain\Repository;

use Barberia\Identity\Domain\User;

/**
 * Repositorio de User (staff — admin/barbero, regla #21).
 */
interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /** @return array<int, User> */
    public function findAll(): array;

    public function save(User $user): User;
}
