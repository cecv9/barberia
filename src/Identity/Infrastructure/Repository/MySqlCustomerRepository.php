<?php

declare(strict_types=1);

namespace Barberia\Identity\Infrastructure\Repository;

use Barberia\Identity\Domain\Customer;
use Barberia\Identity\Domain\Repository\CustomerRepositoryInterface;
use Barberia\Shared\Infrastructure\Database\Connection;
use PDO;

/**
 * Implementación MySQL del repositorio de Customer (tabla customers).
 */
final class MySqlCustomerRepository implements CustomerRepositoryInterface
{
    private PDO $db;

    private const COLUMNS = 'id, name, phone, email, password_hash, created_at';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function findById(int $id): ?Customer
    {
        return $this->find('id = ?', [$id]);
    }

    public function findByPhone(string $phone): ?Customer
    {
        return $this->find('phone = ?', [$phone]);
    }

    public function findByEmail(string $email): ?Customer
    {
        return $this->find('email = ?', [strtolower(trim($email))]);
    }

    public function findByPhoneOrEmail(string $identifier): ?Customer
    {
        $identifier = strtolower(trim($identifier));

        return $this->find('phone = ? OR email = ?', [$identifier, $identifier]);
    }

    public function save(Customer $customer): Customer
    {
        if ($customer->id() === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO customers (name, phone, email, password_hash, created_at)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $customer->name(),
                $customer->phone(),
                $customer->email(),
                $customer->password()->hash(),
                $customer->createdAt(),
            ]);

            return $this->findById((int) $this->db->lastInsertId()) ?? $customer;
        }

        $stmt = $this->db->prepare(
            'UPDATE customers SET name = ? WHERE id = ?'
        );
        $stmt->execute([$customer->name(), $customer->id()]);

        return $this->findById($customer->id()) ?? $customer;
    }

    /** @param array<int, mixed> $params */
    private function find(string $where, array $params): ?Customer
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM customers WHERE ' . $where . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row
            ? Customer::fromState(
                (int) $row['id'],
                (string) $row['name'],
                (string) $row['phone'],
                (string) $row['email'],
                (string) $row['password_hash'],
                (string) $row['created_at']
            )
            : null;
    }
}
