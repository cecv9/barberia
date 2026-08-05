<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Infrastructure\Http\Controller;

use Barberia\BarberManagement\Application\Query\ListBarbersHandler;
use Barberia\BarberManagement\Application\Query\ListServicesHandler;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlBarberRepository;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlServiceRepository;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;

/**
 * Vista pública del cliente: lista de barberos activos con su catálogo.
 *
 * Es la base del flujo de agendamiento (módulo Scheduling/Booking):
 * Barbero → Horario → Servicio (ver Sistema_documentacion/05-flujo-agendamiento.md).
 */
final class PublicBarberController
{
    private BarberRepositoryInterface $barbers;
    private ServiceRepositoryInterface $services;

    public function __construct()
    {
        $this->barbers  = new MySqlBarberRepository();
        $this->services = new MySqlServiceRepository();
    }

    public function index(Request $request): Response
    {
        $barbers = (new ListBarbersHandler($this->barbers))(activeOnly: true);

        // Catálogo por barbero (solo activos — regla #8)
        $catalog = [];
        foreach ($barbers as $barber) {
            $catalog[$barber->id()] = (new ListServicesHandler($this->services))(
                (int) $barber->id(),
                activeOnly: true
            );
        }

        return ViewRenderer::render('client/barbers', [
            'barbers' => $barbers,
            'catalog' => $catalog,
        ]);
    }
}
