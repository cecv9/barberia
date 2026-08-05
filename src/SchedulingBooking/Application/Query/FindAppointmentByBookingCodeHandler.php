<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Application\Query;

use DomainException;

/**
 * Consulta: detalle de una cita por su bookingCode (página pública de
 * confirmación/gestión del cliente invitado).
 *
 * @return array<string, mixed> fila enriquecida del read model
 */
final class FindAppointmentByBookingCodeHandler
{
    public function __construct(private readonly AppointmentReadModelInterface $readModel)
    {
    }

    public function __invoke(string $bookingCode): array
    {
        $row = $this->readModel->getByBookingCode($bookingCode);

        if ($row === null) {
            throw new DomainException('No se encontró ninguna cita con ese código de reserva.');
        }

        return $row;
    }
}
