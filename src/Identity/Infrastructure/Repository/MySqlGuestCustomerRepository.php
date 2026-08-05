<?php

declare(strict_types=1);

namespace Barberia\Identity\Infrastructure\Repository;

use Barberia\Identity\Domain\GuestCustomer;
use Barberia\Identity\Domain\Repository\GuestCustomerRepositoryInterface;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de GuestCustomer (tabla guest_customers).
 */
final class MySqlGuestCustomerRepository implements GuestCustomerRepositoryInterface
{
    private PDO $db;

    private const COLUMNS = 'id, name, phone, created_at';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findById(int $id): ?GuestCustomer
    {
        return $this->find('id = ?', [$id]);
    }

    public function findByPhone(string $phone): ?GuestCustomer
    {
        return $this->find('phone = ?', [$phone]);
    }

    public function save(GuestCustomer $guest): GuestCustomer
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO guest_customers (name, phone, created_at) VALUES (?, ?, ?)'
            );
            $stmt->execute([$guest->name(), $guest->phone(), $guest->createdAt()]);
        } catch (\PDOException $e) {
            // Carrera de find-or-create: otra petición insertó el mismo teléfono
            // entre el findByPhone() y este INSERT. El UNIQUE de la BD manda:
            // se devuelve el registro existente en lugar de fallar.
            if ((string) $e->getCode() === '23000') {
                $existing = $this->findByPhone($guest->phone());

                if ($existing !== null) {
                    return $existing;
                }
            }

            throw $e;
        }

        return $this->findById((int) $this->db->lastInsertId()) ?? $guest;
    }

    /** @param array<int, mixed> $params */
    private function find(string $where, array $params): ?GuestCustomer
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM guest_customers WHERE ' . $where . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row
            ? GuestCustomer::fromState((int) $row['id'], (string) $row['name'], (string) $row['phone'], (string) $row['created_at'])
            : null;
    }
}
