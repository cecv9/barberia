<?php

declare(strict_types=1);

namespace Barberia\Shared\Application;

/**
 * Abstracción de transacción para los casos de uso (Application).
 *
 * Permite a los handlers agrupar save + historial en una unidad atómica sin
 * conocer PDO. Los eventos de dominio deben publicarse DESPUÉS del commit
 * (fuera del callable) para no notificar sobre estados revertidos.
 */
interface TransactionRunnerInterface
{
    /**
     * Ejecuta el callable dentro de una transacción: commit si retorna,
     * rollback si lanza. Si ya hay una transacción activa, se reutiliza.
     *
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public function run(callable $operation): mixed;
}
