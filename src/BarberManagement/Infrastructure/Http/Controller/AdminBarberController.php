<?php

declare(strict_types=1);

namespace Barberia\BarberManagement\Infrastructure\Http\Controller;

use Barberia\BarberManagement\Application\Command\CreateBarberHandler;
use Barberia\BarberManagement\Application\Command\CreateScheduleBlockHandler;
use Barberia\BarberManagement\Application\Command\CreateServiceHandler;
use Barberia\BarberManagement\Application\Command\CreateWorkingDayHandler;
use Barberia\BarberManagement\Application\Command\DeactivateBarberHandler;
use Barberia\BarberManagement\Application\Command\DeleteScheduleBlockHandler;
use Barberia\BarberManagement\Application\Command\DeleteWorkingDayHandler;
use Barberia\BarberManagement\Application\Command\ToggleServiceHandler;
use Barberia\BarberManagement\Application\Command\UpdateBarberHandler;
use Barberia\BarberManagement\Application\Command\UpdateServiceHandler;
use Barberia\BarberManagement\Application\Command\UpdateWorkingDayHandler;
use Barberia\BarberManagement\Application\Query\GetBarberByIdHandler;
use Barberia\BarberManagement\Application\Query\ListBarbersHandler;
use Barberia\BarberManagement\Application\Query\ListScheduleBlocksHandler;
use Barberia\BarberManagement\Application\Query\ListServicesHandler;
use Barberia\BarberManagement\Application\Query\ListWorkingDaysHandler;
use Barberia\BarberManagement\Domain\Repository\BarberRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\ScheduleBlockRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\ServiceRepositoryInterface;
use Barberia\BarberManagement\Domain\Repository\WorkingDayRepositoryInterface;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlBarberRepository;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlScheduleBlockRepository;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlServiceRepository;
use Barberia\BarberManagement\Infrastructure\Repository\MySqlWorkingDayRepository;
use Barberia\Shared\Infrastructure\Auth\Csrf;
use Barberia\Shared\Infrastructure\Auth\StaffSession;
use Barberia\Shared\Infrastructure\DependencyInjection\Container;
use Barberia\Shared\Infrastructure\Http\Flash;
use Barberia\Shared\Infrastructure\Http\Request;
use Barberia\Shared\Infrastructure\Http\Response;
use Barberia\Shared\Infrastructure\Http\ViewRenderer;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Panel administrativo del módulo Barber Management.
 *
 * CRUD de:
 *  - Barberos (crear, editar, desactivar/activar — regla #16)
 *  - Servicios por barbero (crear, editar, activar/desactivar — reglas #8, #10)
 *  - Días laborales (crear, editar, eliminar — regla #20)
 *  - Bloqueos de horario (crear, eliminar — reglas #11, #15)
 *
 * Todas las rutas exigen sesión de staff y rol 'admin' (middleware en
 * public/index.php + requireRole).
 */
final class AdminBarberController
{
    private BarberRepositoryInterface $barbers;
    private ServiceRepositoryInterface $services;
    private WorkingDayRepositoryInterface $workingDays;
    private ScheduleBlockRepositoryInterface $blocks;

    public function __construct()
    {
        $this->barbers     = new MySqlBarberRepository();
        $this->services    = new MySqlServiceRepository();
        $this->workingDays = new MySqlWorkingDayRepository();
        $this->blocks      = new MySqlScheduleBlockRepository();
    }

    // ─────────────────────────── Dashboard ───────────────────────────

    public function dashboard(Request $request): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        $barbers = (new ListBarbersHandler($this->barbers))();

        // Citas de hoy (todas menos canceladas) para la tarjeta del dashboard.
        $citasHoy = array_filter(
            Container::get('appointments.readModel')->getAll(null, date('Y-m-d')),
            fn (array $row) => $row['status'] !== 'cancelled'
        );

        return $this->render('dashboard', [
            'titulo'   => 'Panel de administración',
            'barbers'  => $barbers,
            'citasHoy' => count($citasHoy),
        ]);
    }

    // ─────────────────────────── Barberos ────────────────────────────

    public function index(Request $request): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        $barbers = (new ListBarbersHandler($this->barbers))();

        return $this->render('barbers/index', [
            'titulo'  => 'Barberos',
            'barbers' => $barbers,
        ]);
    }

    public function store(Request $request): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos');
        }

        try {
            $barber = (new CreateBarberHandler($this->barbers))(
                trim((string) $request->input('name', '')),
                trim((string) $request->input('phone', '')),
                trim((string) $request->input('email', '')) ?: null
            );
            Flash::set('success', "Barbero \"{$barber->name()}\" creado.");
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos');
    }

    public function edit(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        try {
            $barber = (new GetBarberByIdHandler($this->barbers))($id);
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
            return Response::redirect('/panel/barberos');
        }

        return $this->render('barbers/edit', [
            'titulo'       => 'Editar barbero: ' . $barber->name(),
            'barber'       => $barber,
            'services'     => (new ListServicesHandler($this->services))($id),
            'workingDays'  => (new ListWorkingDaysHandler($this->workingDays))($id),
            'scheduleBlocks' => (new ListScheduleBlocksHandler($this->blocks))($id),
        ]);
    }

    public function update(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            $barber = (new UpdateBarberHandler($this->barbers))(
                $id,
                trim((string) $request->input('name', '')),
                trim((string) $request->input('phone', '')),
                trim((string) $request->input('email', '')) ?: null
            );
            Flash::set('success', "Barbero \"{$barber->name()}\" actualizado.");
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    public function deactivate(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos');
        }

        try {
            $barber = (new DeactivateBarberHandler($this->barbers))($id);
            Flash::set('success', "Barbero \"{$barber->name()}\" desactivado.");
        } catch (InvalidArgumentException|DomainException $e) {
            // Regla #16: mensaje claro si tiene citas futuras pendientes.
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos');
    }

    public function reactivate(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos');
        }

        try {
            $barber = (new \Barberia\BarberManagement\Application\Command\ReactivateBarberHandler($this->barbers))($id);
            Flash::set('success', "Barbero \"{$barber->name()}\" activado.");
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos');
    }

    // ─────────────────────────── Servicios ───────────────────────────

    public function storeService(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            $service = (new CreateServiceHandler($this->services, $this->barbers))(
                $id,
                trim((string) $request->input('name', '')),
                (int) $request->input('duration_minutes', 0),
                (string) $request->input('price', '0')
            );
            Flash::set('success', "Servicio \"{$service->name()}\" creado.");
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    public function updateService(Request $request, int $id, int $serviceId): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            $service = (new UpdateServiceHandler($this->services))(
                $serviceId,
                trim((string) $request->input('name', '')),
                (int) $request->input('duration_minutes', 0),
                (string) $request->input('price', '0')
            );
            Flash::set('success', "Servicio \"{$service->name()}\" actualizado.");
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    public function toggleService(Request $request, int $id, int $serviceId): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            $service = (new ToggleServiceHandler($this->services))($serviceId);
            Flash::set(
                'success',
                "Servicio \"{$service->name()}\" " . ($service->isActive() ? 'activado' : 'desactivado') . '.'
            );
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    // ─────────────────────────── Horarios ────────────────────────────

    public function storeWorkingDay(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            $day = (new CreateWorkingDayHandler($this->workingDays, $this->barbers))(
                $id,
                (int) $request->input('day_of_week', 0),
                (string) $request->input('start_time', ''),
                (string) $request->input('end_time', '')
            );
            Flash::set('success', "Horario agregado ({$day->dayOfWeek()->name()} {$day->startTime()->value()}-{$day->endTime()->value()}).");
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    public function updateWorkingDay(Request $request, int $id, int $dayId): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            (new UpdateWorkingDayHandler($this->workingDays))(
                $dayId,
                (string) $request->input('start_time', ''),
                (string) $request->input('end_time', ''),
                (bool) $request->input('active', true)
            );
            Flash::set('success', 'Horario actualizado.');
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    public function deleteWorkingDay(Request $request, int $id, int $dayId): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            (new DeleteWorkingDayHandler($this->workingDays))($dayId);
            Flash::set('success', 'Horario eliminado.');
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    // ─────────────────────────── Bloqueos ────────────────────────────

    public function storeBlock(Request $request, int $id): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            $block = (new CreateScheduleBlockHandler($this->blocks, $this->barbers))(
                $id,
                (string) $request->input('start_datetime', ''),
                (string) $request->input('end_datetime', ''),
                trim((string) $request->input('reason', '')) ?: null
            );
            Flash::set('success', "Bloqueo creado ({$block->startDateTime()} → {$block->endDateTime()}).");
        } catch (InvalidArgumentException|DomainException $e) {
            // Regla #15: mensaje claro si cruza citas confirmadas.
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    public function deleteBlock(Request $request, int $id, int $blockId): Response
    {
        $auth = StaffSession::requireRole('admin');
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->verifyCsrf($request)) {
            return Response::redirect('/panel/barberos/' . $id . '/editar');
        }

        try {
            (new DeleteScheduleBlockHandler($this->blocks))($blockId);
            Flash::set('success', 'Bloqueo eliminado.');
        } catch (InvalidArgumentException|DomainException $e) {
            Flash::set('error', $e->getMessage());
        }

        return Response::redirect('/panel/barberos/' . $id . '/editar');
    }

    // ─────────────────────────── Helpers ─────────────────────────────

    private function verifyCsrf(Request $request): bool
    {
        if (Csrf::verify($request->input('_token'))) {
            return true;
        }

        Flash::set('error', 'Token de seguridad inválido. Intenta de nuevo.');
        return false;
    }

    /** Renderiza una vista del panel dentro del layout admin. */
    private function render(string $view, array $data = [], int $status = 200): Response
    {
        return ViewRenderer::render('admin/' . $view, $data, $status);
    }
}
