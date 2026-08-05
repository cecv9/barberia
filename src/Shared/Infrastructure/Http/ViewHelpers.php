<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Http;

use Barberia\Shared\Infrastructure\Database\Connection;

/**
 * Helpers de presentación para las vistas (consultas de LECTURA puntuales).
 *
 * NOTA: son consultas read-model directas para elementos de UI globales
 * (ej. contador de notificaciones en la sidebar). No mutan estado y no
 * sustituyen a los casos de uso.
 */
final class ViewHelpers
{
    /** @var array<int, int> Cache por petición: barberId => contador. */
    private static array $unreadCountCache = [];

    private function __construct()
    {
    }

    /** Contador de notificaciones NO leídas de un barbero (sidebar del panel). */
    public static function unreadNotificationsCount(?int $barberId): int
    {
        if ($barberId === null) {
            return 0;
        }

        // La sidebar puede renderizarse varias veces por petición; con el
        // cache la query COUNT(*) se ejecuta una sola vez.
        if (!isset(self::$unreadCountCache[$barberId])) {
            $stmt = Connection::get()->prepare(
                "SELECT COUNT(*) FROM notifications WHERE barber_id = ? AND status = 'unread'"
            );
            $stmt->execute([$barberId]);

            self::$unreadCountCache[$barberId] = (int) $stmt->fetchColumn();
        }

        return self::$unreadCountCache[$barberId];
    }
}
