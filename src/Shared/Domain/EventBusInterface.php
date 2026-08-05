<?php

declare(strict_types=1);

namespace Barberia\Shared\Domain;

/**
 * Puerto del bus de eventos de dominio.
 *
 * Los casos de uso (Application) dependen de esta interfaz — no de la
 * implementación concreta (SimpleEventBus) — para poder sustituir el bus
 * (ej. asíncrono con cola) sin tocar los handlers.
 */
interface EventBusInterface
{
    public function publish(DomainEvent $event): void;
}
