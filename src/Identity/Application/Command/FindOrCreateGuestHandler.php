<?php

declare(strict_types=1);

namespace Barberia\Identity\Application\Command;

use Barberia\Identity\Domain\GuestCustomer;
use Barberia\Identity\Domain\Repository\GuestCustomerRepositoryInterface;

/**
 * Caso de uso: buscar un invitado por teléfono o crearlo (evita duplicados).
 * Sustituye al GuestCustomerService temporal de SchedulingBooking.
 *
 * @return array{id: int, name: string, phone: string}
 */
final class FindOrCreateGuestHandler
{
    public function __construct(private readonly GuestCustomerRepositoryInterface $guests)
    {
    }

    public function __invoke(string $name, string $phone): array
    {
        $existing = $this->guests->findByPhone($phone);

        if ($existing !== null) {
            return [
                'id'    => (int) $existing->id(),
                'name'  => $existing->name(),
                'phone' => $existing->phone(),
            ];
        }

        $guest = GuestCustomer::create(null, $name, $phone);
        $saved = $this->guests->save($guest);

        return [
            'id'    => (int) $saved->id(),
            'name'  => $saved->name(),
            'phone' => $saved->phone(),
        ];
    }
}
