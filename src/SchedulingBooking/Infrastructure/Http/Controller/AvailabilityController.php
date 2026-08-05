<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Infrastructure\Http\Controller;

use Barberia\SchedulingBooking\Application\Query\GetAvailabilityHandler;
use Barberia\SchedulingBooking\Domain\Service\AvailabilityCalculator;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * API JSON de disponibilidad (alimenta la grilla interactiva — doc §9).
 *
 * GET /api/barberos/{id}/disponibilidad?fecha=YYYY-MM-DD
 * → { "barberId": 1, "fecha": "...", "slots": [ {inicio, fin, estado, appointmentId, motivo}, ... ] }
 */
final class AvailabilityController
{
    public function availability(Request $request, int $id): Response
    {
        $fecha = (string) $request->query('fecha', (new DateTimeImmutable('now'))->format('Y-m-d'));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1 || !$this->isValidDate($fecha)) {
            return Response::json(['error' => 'Fecha inválida. Usa formato YYYY-MM-DD.'], 422);
        }

        try {
            $slots = (new GetAvailabilityHandler(
                Container::get('scheduling.context'),
                new AvailabilityCalculator()
            ))($id, $fecha);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }

        // Endpoint PÚBLICO: no exponer ids internos de citas (enumeración) ni
        // el servicio agendado por otros clientes; la grilla solo necesita
        // inicio/fin/estado y un motivo genérico.
        $publicSlots = array_map(static function (array $slot): array {
            unset($slot['appointmentId']);

            if ($slot['estado'] === AvailabilityCalculator::STATE_OCCUPIED) {
                $slot['motivo'] = 'Ocupado';
            }

            return $slot;
        }, $slots);

        return Response::json([
            'barberId' => $id,
            'fecha'    => $fecha,
            'slots'    => $publicSlots,
        ]);
    }

    private function isValidDate(string $date): bool
    {
        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y);
    }
}
