<?php

declare(strict_types=1);

namespace Barberia\SchedulingBooking\Domain;

use Barberia\SchedulingBooking\Domain\Event\AppointmentCancelled;
use Barberia\SchedulingBooking\Domain\Event\AppointmentCompleted;
use Barberia\SchedulingBooking\Domain\Event\AppointmentCreated;
use Barberia\SchedulingBooking\Domain\Event\AppointmentNoShow;
use Barberia\SchedulingBooking\Domain\Event\AppointmentReassigned;
use Barberia\SchedulingBooking\Domain\Event\AppointmentRescheduled;
use Barberia\SchedulingBooking\Domain\ValueObject\BookingCode;
use Barberia\SchedulingBooking\Domain\ValueObject\Booker;
use Barberia\SchedulingBooking\Domain\ValueObject\ServiceSnapshot;
use Barberia\SchedulingBooking\Domain\ValueObject\TimeSlot;
use Barberia\Shared\Domain\DomainEvent;
use DateTimeImmutable;
use DomainException;

/**
 * AGREGADO RAÍZ: Appointment (Cita) — núcleo del sistema.
 *
 * Invariantes (reglas de negocio, doc §4.1 y §6.4):
 *  1. No se crea/reagenda con menos de 1 HORA de anticipación (regla #1).
 *  2. No se solapa con otra cita del mismo barbero (pending/completed).
 *  3. Debe caer dentro del horario laboral vigente del barbero y fuera de
 *     bloqueos (ScheduleBlock).
 *  4. Solo el dueño (cuenta registrada, o bookingCode+teléfono) puede
 *     cancelar/reagendar (regla #7).
 *  5. Solo el barbero puede marcar `completed` / `no_show` (reglas #13/#14).
 *
 * Los datos de contexto (horario laboral, bloqueos, citas en conflicto) se
 * PASAN desde el caso de uso (Application) — el agregado no depende de
 * repositorios. Al mutar, registra eventos de dominio que el handler
 * publica en el SimpleEventBus (pullEvents).
 */
final class Appointment
{
    /** @var array<int, DomainEvent> */
    private array $domainEvents = [];

    private function __construct(
        private ?int $id,
        private int $barberId,
        private readonly Booker $booker,
        private readonly ServiceSnapshot $serviceSnapshot,
        private TimeSlot $timeSlot,
        private AppointmentStatus $status,
        private readonly string $bookingCode,
        private readonly string $createdBy,      // 'client' | 'admin'
        private readonly string $createdAt,
        private ?string $cancelledAt = null,
        private ?string $completedAt = null,
        private ?string $noShowAt = null
    ) {
    }

    /**
     * Asigna el id persistido (lo llama el repositorio tras el INSERT).
     * Solo puede asignarse una vez y si aún no existe.
     */
    public function assignId(int $id): void
    {
        if ($this->id !== null) {
            throw new \DomainException('La cita ya tiene un id asignado.');
        }

        $this->id = $id;
    }

    /**
     * Crea una cita validando todas las invariantes.
     *
     * @param array<int, TimeSlot> $workingRanges rangos laborales del barbero para la fecha
     * @param array<int, TimeSlot> $blocks        bloqueos vigentes que cruzan la fecha
     * @param array<int, TimeSlot> $conflicts     slots ocupados por otras citas (pending/completed)
     */
    public static function create(
        ?int $id,
        int $barberId,
        Booker $booker,
        ServiceSnapshot $serviceSnapshot,
        TimeSlot $slot,
        string $createdBy,
        array $workingRanges,
        array $blocks,
        array $conflicts,
        ?BookingCode $bookingCode = null,
        ?string $now = null
    ): self {
        $nowDt = new DateTimeImmutable($now ?? 'now');

        self::assertSlotMatchesService($slot, $serviceSnapshot);
        self::assertMinimumAdvance($slot, $nowDt);
        self::assertInsideWorkingHours($slot, $workingRanges);
        self::assertNotBlocked($slot, $blocks);
        self::assertNoOverlap($slot, $conflicts);

        $appointment = new self(
            $id,
            $barberId,
            $booker,
            $serviceSnapshot,
            $slot,
            AppointmentStatus::Pending,
            ($bookingCode ?? BookingCode::generate())->value(),
            $createdBy,
            $nowDt->format('Y-m-d H:i:s')
        );

        // NOTA: el evento AppointmentCreated se registra con appointmentId 0
        // porque el id real lo asigna el repositorio tras el INSERT. El
        // CreateAppointmentHandler lo reconstruye con el id real antes de
        // publicarlo (ver su implementación).
        $appointment->domainEvents[] = new AppointmentCreated(
            0,
            $barberId,
            $booker,
            $serviceSnapshot,
            $slot,
            $appointment->bookingCode,
            $createdBy,
            $appointment->createdAt
        );

        return $appointment;
    }

    /**
     * Hidrata una cita desde el estado persistido (repositorio).
     * NO valida invariantes: el estado ya pasó por create()/transiciones.
     */
    public static function fromState(
        int $id,
        int $barberId,
        Booker $booker,
        ServiceSnapshot $serviceSnapshot,
        TimeSlot $slot,
        AppointmentStatus $status,
        string $bookingCode,
        string $createdBy,
        string $createdAt,
        ?string $cancelledAt = null,
        ?string $completedAt = null,
        ?string $noShowAt = null
    ): self {
        return new self(
            $id,
            $barberId,
            $booker,
            $serviceSnapshot,
            $slot,
            $status,
            $bookingCode,
            $createdBy,
            $createdAt,
            $cancelledAt,
            $completedAt,
            $noShowAt
        );
    }

    // ────────────────────────── Lectura ─────────────────────────────

    public function id(): ?int
    {
        return $this->id;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function booker(): Booker
    {
        return $this->booker;
    }

    public function serviceSnapshot(): ServiceSnapshot
    {
        return $this->serviceSnapshot;
    }

    public function timeSlot(): TimeSlot
    {
        return $this->timeSlot;
    }

    public function status(): AppointmentStatus
    {
        return $this->status;
    }

    public function bookingCode(): string
    {
        return $this->bookingCode;
    }

    public function createdBy(): string
    {
        return $this->createdBy;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function cancelledAt(): ?string
    {
        return $this->cancelledAt;
    }

    public function completedAt(): ?string
    {
        return $this->completedAt;
    }

    public function noShowAt(): ?string
    {
        return $this->noShowAt;
    }

    public function isPending(): bool
    {
        return $this->status === AppointmentStatus::Pending;
    }

    /**
     * Invariante #4: ¿quién puede gestionar esta cita?
     * - Invitado: debe presentar el bookingCode correcto y su teléfono.
     * - Registrado: bookingCode + su customerId.
     * La comparación del teléfono contra el GuestCustomer se hace en el caso
     * de uso (el agregado no consulta BD).
     */
    public function canBeManagedBy(
        BookingCode $code,
        ?string $guestPhone = null,
        ?int $customerId = null
    ): bool {
        if (!hash_equals($this->bookingCode, $code->value())) {
            return false;
        }

        if ($this->booker->isGuest()) {
            return $guestPhone !== null && $guestPhone !== '';
        }

        return $customerId !== null && $this->booker->id() === $customerId;
    }

    // ───────────────────── Transiciones de estado ────────────────────

    /**
     * Cancela la cita (dueño o admin). Reglas #7, #12.
     * Solo una cita `pending` puede cancelarse.
     */
    public function cancel(string $performedByType, int $performedById): void
    {
        $this->assertPending();

        $now = date('Y-m-d H:i:s');
        $this->status      = AppointmentStatus::Cancelled;
        $this->cancelledAt = $now;

        $this->domainEvents[] = new AppointmentCancelled(
            $this->id ?? 0,
            $this->barberId,
            $this->timeSlot,
            $now,
            $this->bookingCode
        );
    }

    /**
     * Reagenda la cita a un nuevo horario (dueño o admin). Regla #7.
     * Valida TODAS las invariantes contra el nuevo slot; los conflictos se
     * pasan SIN incluir la propia cita.
     *
     * @param array<int, TimeSlot> $workingRanges
     * @param array<int, TimeSlot> $blocks
     * @param array<int, TimeSlot> $conflicts
     */
    public function reschedule(
        TimeSlot $newSlot,
        array $workingRanges,
        array $blocks,
        array $conflicts,
        string $performedByType,
        int $performedById
    ): void {
        $this->assertPending();

        self::assertSlotMatchesService($newSlot, $this->serviceSnapshot);
        self::assertMinimumAdvance($newSlot, new DateTimeImmutable('now'));
        self::assertInsideWorkingHours($newSlot, $workingRanges);
        self::assertNotBlocked($newSlot, $blocks);
        self::assertNoOverlap($newSlot, $conflicts);

        $previousSlot = $this->timeSlot;
        $this->timeSlot = $newSlot;

        $this->domainEvents[] = new AppointmentRescheduled(
            $this->id ?? 0,
            $this->barberId,
            $previousSlot,
            $newSlot,
            date('Y-m-d H:i:s'),
            $this->bookingCode
        );
    }

    /**
     * Reasigna la cita a otro barbero (SOLO admin). Reglas #15/#16.
     * Opcionalmente cambia también el horario. Valida invariantes contra
     * el nuevo barbero.
     *
     * @param array<int, TimeSlot> $workingRanges horario del NUEVO barbero
     * @param array<int, TimeSlot> $blocks        bloqueos del NUEVO barbero
     * @param array<int, TimeSlot> $conflicts     citas del NUEVO barbero
     */
    public function reassign(
        int $newBarberId,
        ?TimeSlot $newSlot,
        array $workingRanges,
        array $blocks,
        array $conflicts,
        string $performedByType,
        int $performedById
    ): void {
        if ($performedByType !== 'admin') {
            throw new DomainException('Solo el administrador puede reasignar citas (regla #15/#16).');
        }

        $this->assertPending();

        $slot = $newSlot ?? $this->timeSlot;

        if ($newSlot !== null) {
            self::assertSlotMatchesService($newSlot, $this->serviceSnapshot);
            self::assertMinimumAdvance($newSlot, new DateTimeImmutable('now'));
        }
        self::assertInsideWorkingHours($slot, $workingRanges);
        self::assertNotBlocked($slot, $blocks);
        self::assertNoOverlap($slot, $conflicts);

        $previousBarberId = $this->barberId;
        $this->timeSlot   = $slot;
        $this->barberId   = $newBarberId;

        $this->domainEvents[] = new AppointmentReassigned(
            $this->id ?? 0,
            $previousBarberId,
            $newBarberId,
            $newSlot,
            date('Y-m-d H:i:s'),
            $this->bookingCode
        );
    }

    /**
     * Marca la cita como completada (SOLO barbero — regla #14).
     * Invariante #5 validada en el dominio.
     */
    public function markCompleted(string $performedByType, int $performedById): void
    {
        if ($performedByType !== 'barber') {
            throw new DomainException('Solo el barbero puede marcar una cita como completada (regla #14).');
        }
        $this->assertPending();

        $this->status      = AppointmentStatus::Completed;
        $this->completedAt = date('Y-m-d H:i:s');

        $this->domainEvents[] = new AppointmentCompleted(
            $this->id ?? 0,
            $this->barberId,
            $this->completedAt
        );
    }

    /**
     * Marca la cita como no-show (SOLO barbero — regla #13).
     * Invariante #5 validada en el dominio.
     */
    public function markNoShow(string $performedByType, int $performedById): void
    {
        if ($performedByType !== 'barber') {
            throw new DomainException('Solo el barbero puede marcar una cita como no-show (regla #13).');
        }
        $this->assertPending();

        $this->status   = AppointmentStatus::NoShow;
        $this->noShowAt = date('Y-m-d H:i:s');

        $this->domainEvents[] = new AppointmentNoShow(
            $this->id ?? 0,
            $this->barberId,
            $this->noShowAt
        );
    }

    /** @return array<int, DomainEvent> Eventos pendientes (se consumen con pullEvents). */
    public function pullEvents(): array
    {
        $events          = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    /** Snapshot plano para historial (appointment_history) y vistas. */
    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'barber_id'        => $this->barberId,
            'booker_type'      => $this->booker->type(),
            'booker_id'        => $this->booker->id(),
            'service_id'       => $this->serviceSnapshot->serviceId(),
            'service_name'     => $this->serviceSnapshot->name(),
            'service_duration' => $this->serviceSnapshot->durationMinutes(),
            'service_price'    => $this->serviceSnapshot->price(),
            'start_datetime'   => $this->timeSlot->startString(),
            'end_datetime'     => $this->timeSlot->endString(),
            'status'           => $this->status->value,
            'booking_code'     => $this->bookingCode,
            'created_by'       => $this->createdBy,
            'created_at'       => $this->createdAt,
            'cancelled_at'     => $this->cancelledAt,
            'completed_at'     => $this->completedAt,
            'no_show_at'       => $this->noShowAt,
        ];
    }

    // ───────────────────── Invariantes (privadas) ────────────────────

    private function assertPending(): void
    {
        if ($this->status !== AppointmentStatus::Pending) {
            throw new DomainException(
                "La cita {$this->id} ya está {$this->status->value}; solo las citas pendientes admiten cambios."
            );
        }
    }

    /**
     * La duración del slot debe coincidir EXACTAMENTE con la del servicio
     * congelado (regla #10): impide reservar menos/más tiempo del que ocupa
     * el servicio manipulando el slot desde fuera.
     */
    private static function assertSlotMatchesService(TimeSlot $slot, ServiceSnapshot $service): void
    {
        if ($slot->durationMinutes() !== $service->durationMinutes()) {
            throw new DomainException(sprintf(
                'La duración del horario (%d min) no coincide con la del servicio "%s" (%d min).',
                $slot->durationMinutes(),
                $service->name(),
                $service->durationMinutes()
            ));
        }
    }

    private static function assertMinimumAdvance(TimeSlot $slot, DateTimeImmutable $now): void
    {
        $minStart = $now->modify('+1 hour');

        if ($slot->start() < $minStart) {
            throw new DomainException(
                'La cita debe agendarse con al menos 1 hora de anticipación (regla #1). ' .
                'El horario elegido inicia ' . $slot->start()->format('d/m H:i') .
                ' y la hora límite es ' . $minStart->format('d/m H:i') . '.'
            );
        }
    }

    /** @param array<int, TimeSlot> $workingRanges */
    private static function assertInsideWorkingHours(TimeSlot $slot, array $workingRanges): void
    {
        foreach ($workingRanges as $range) {
            if ($slot->fitsInside($range)) {
                return;
            }
        }

        throw new DomainException(
            'El horario elegido no cabe dentro del horario laboral del barbero para esa fecha.'
        );
    }

    /** @param array<int, TimeSlot> $blocks */
    private static function assertNotBlocked(TimeSlot $slot, array $blocks): void
    {
        foreach ($blocks as $block) {
            if ($slot->overlaps($block)) {
                throw new DomainException(
                    'El horario elegido cae dentro de un bloqueo del barbero (ausencia/imprevisto). ' .
                    'Elige otro horario.'
                );
            }
        }
    }

    /** @param array<int, TimeSlot> $conflicts */
    private static function assertNoOverlap(TimeSlot $slot, array $conflicts): void
    {
        foreach ($conflicts as $conflict) {
            if ($slot->overlaps($conflict)) {
                throw new DomainException(
                    'El horario elegido se solapa con otra cita del barbero. Elige otro horario.'
                );
            }
        }
    }
}
