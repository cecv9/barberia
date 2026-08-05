<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\DependencyInjection;

use RuntimeException;

/**
 * Contenedor de servicios (ServiceLocator) mínimo, sin frameworks.
 *
 * El bootstrap (public/index.php) registra los servicios compartidos
 * (eventBus, repositorios, read models); los controladores los obtienen
 * con Container::get(). Evita acoplar los controladores a la construcción
 * manual de dependencias y garantiza que TODOS usen la MISMA instancia del
 * SimpleEventBus (con los listeners de Notification suscritos).
 *
 * Claves registradas (ver public/index.php):
 *   eventBus, appointments.repository, appointments.history,
 *   appointments.readModel, scheduling.context,
 *   barbermanagement.workingDays, barbermanagement.blocks,
 *   barbermanagement.services, notifications.repository
 */
final class Container
{
    /** @var array<string, mixed> */
    private static array $services = [];

    public static function set(string $id, mixed $service): void
    {
        self::$services[$id] = $service;
    }

    public static function get(string $id): mixed
    {
        if (!array_key_exists($id, self::$services)) {
            throw new RuntimeException("Servicio no registrado en el contenedor: {$id}");
        }

        return self::$services[$id];
    }

    public static function has(string $id): bool
    {
        return array_key_exists($id, self::$services);
    }
}
