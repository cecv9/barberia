<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Database;

use Barberia\Shared\Application\TransactionRunnerInterface;
use PDO;
use Throwable;

/**
 * Implementación PDO/MySQL del TransactionRunner (misma conexión singleton
 * que usan todos los repositorios, por lo que sus queries participan de la
 * transacción automáticamente).
 */
final class PdoTransactionRunner implements TransactionRunnerInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::get();
    }

    public function run(callable $operation): mixed
    {
        if ($this->db->inTransaction()) {
            return $operation();
        }

        $this->db->beginTransaction();

        try {
            $result = $operation();
            $this->db->commit();

            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
