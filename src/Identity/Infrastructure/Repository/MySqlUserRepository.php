<?php

declare(strict_types=1);

namespace Barberia\Identity\Infrastructure\Repository;

use Barberia\Identity\Domain\Repository\UserRepositoryInterface;
use Barberia\Identity\Domain\User;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de User (tabla users — staff).
 */
final class MySqlUserRepository implements UserRepositoryInterface
{
    private PDO $db;

    private const COLUMNS = 'id, name, email, password_hash, role, barber_id, active, created_at';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findById(int $id): ?User
    {
        return $this->find('id = ?', [$id]);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->find('email = ?', [strtolower(trim($email))]);
    }

    public function findAll(): array
    {
        $rows = $this->db->query('SELECT ' . self::COLUMNS . ' FROM users ORDER BY name')->fetchAll();

        return array_map(fn (array $row) => $this->hydrate($row), $rows);
    }

    public function save(User $user): User
    {
        if ($user->id() === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO users (name, email, password_hash, role, barber_id, active, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $user->name(),
                $user->email(),
                $user->password()->hash(),
                $user->role(),
                $user->barberId(),
                $user->isActive() ? 1 : 0,
                $user->createdAt(),
            ]);

            return $this->findById((int) $this->db->lastInsertId()) ?? $user;
        }

        $stmt = $this->db->prepare('UPDATE users SET name = ?, active = ? WHERE id = ?');
        $stmt->execute([$user->name(), $user->isActive() ? 1 : 0, $user->id()]);

        return $this->findById($user->id()) ?? $user;
    }

    /** @param array<int, mixed> $params */
    private function find(string $where, array $params): ?User
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE ' . $where . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): User
    {
        return User::fromState(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            (string) $row['password_hash'],
            (string) $row['role'],
            $row['barber_id'] !== null ? (int) $row['barber_id'] : null,
            (bool) $row['active'],
            (string) $row['created_at']
        );
    }
}
