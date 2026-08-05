<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\EventBus;

use Barberia\Shared\Domain\DomainEvent;
use Barberia\Shared\Domain\EventBusInterface;
use Throwable;

/**
 * Despachador síncrono de eventos de dominio (Shared Kernel).
 *
 * Los listeners se registran desde el bootstrap (public/index.php) y se
 * invocan en el mismo proceso, en orden de registro, cuando se publica un
 * evento. Sin colas, sin librerías externas (alcance MVP).
 */
final class SimpleEventBus implements EventBusInterface
{
    /**
     * @var array<string, array<int, callable>> evento => lista de listeners
     */
    private array $listeners = [];

    /**
     * Suscribe un listener a un evento concreto.
     *
     * @param string   $eventClass FQCN del evento (ej. AppointmentCreated::class)
     * @param callable $listener   Recibe el DomainEvent como único argumento.
     */
    public function subscribe(string $eventClass, callable $listener): void
    {
        $this->listeners[$eventClass][] = $listener;
    }

    /**
     * Publica un evento: lo entrega a todos los listeners suscritos.
     */
    public function publish(DomainEvent $event): void
    {
        $class = get_class($event);

        foreach ($this->listeners[$class] ?? [] as $listener) {
            try {
                $listener($event);
            } catch (Throwable $e) {
                // Un listener fallido (ej. notificación) no debe abortar los
                // demás ni revertir la operación principal ya persistida.
                error_log(sprintf(
                    'Listener falló para %s (agregado %s): %s',
                    $event->eventName(),
                    (string) $event->aggregateId(),
                    $e->getMessage()
                ));
            }
        }
    }
}
