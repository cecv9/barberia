# Módulo 01 — Scheduling / Booking (core domain)

**Estado:** ✅ Implementado y verificado end-to-end (29/29 pruebas + reglas #1/#2/#3/#7/#8/#10/#12/#13/#14/#18/#19).

## Responsabilidad

Es el **core domain** del sistema: las citas, su disponibilidad, los códigos
de gestión y el historial de auditoría. Todo el flujo del cliente pasa por aquí:
ver horarios → agendar → confirmar → cancelar → reagendar. Es también el
principal **emisor de eventos de dominio** (6 eventos), consumidos por
Notification (módulo 03, parte reactiva ya activa).

## Reglas de negocio aplicadas (todas en el agregado `Appointment`)

| Regla | Dónde se valida |
|---|---|
| #1 | `Appointment::assertMinimumAdvance()` — mínimo 1 hora de anticipación para crear/reagendar |
| #2 | `Appointment::assertNoOverlap()` — no solaparse con citas pending/completed del barbero |
| #3 | `Appointment::assertInsideWorkingHours()` + `assertNotBlocked()` — dentro del horario laboral y fuera de bloqueos |
| #7 | Cancelación/reagendamiento por el propio cliente: `Appointment::canBeManagedBy()` (bookingCode + teléfono/cuenta) |
| #8 | `CreateAppointmentHandler` — el servicio debe pertenecer al catálogo del barbero |
| #10 | `ServiceSnapshot` — precio/duración congelados en la cita (columnas service_*) |
| #12 | Admin puede crear citas manualmente (`createdBy='admin'`) |
| #13/#14 | `markNoShow()` / `markCompleted()` exigen `performedByType === 'barber'` (en el dominio) |
| #18 | `BookingCode` para TODAS las citas: 8 caracteres sin ambiguos, único (reintentos) |
| #19 | `AppointmentHistory` — cada cambio registra auditoría con snapshots JSON |

Los datos de contexto (horario laboral, bloqueos, citas en conflicto) los reúne
`AppointmentContextService` (consultas síncronas a Barber Management — doc §6.3)
y se pasan al agregado, que valida SIN depender de repositorios.

## Arquitectura del módulo

```
src/SchedulingBooking/
├── Domain/
│   ├── Appointment.php            <- AGREGADO RAÍZ (invariantes + transiciones + eventos)
│   ├── AppointmentStatus.php      <- enum pending|completed|cancelled|no_show
│   ├── AppointmentHistory.php     <- entidad de auditoría (regla #19)
│   ├── ValueObject/
│   │   ├── TimeSlot.php           <- rango start/end; overlaps(), fitsInside()
│   │   ├── BookingCode.php        <- código 8 chars sin 0/O/1/I/L; generate()
│   │   ├── ServiceSnapshot.php    <- copia congelada (regla #10)
│   │   └── Booker.php             <- XOR customer|guest (FK polimórfica en dominio)
│   ├── Event/                     <- 6 eventos de dominio (doc §6.1)
│   ├── Service/AvailabilityCalculator.php <- grilla 30 min (NO se persiste)
│   └── Repository/                <- interfaces (Appointment, AppointmentHistory)
├── Application/
│   ├── Service/AppointmentContextService.php <- contexto (horarios/bloqueos/citas)
│   ├── Command/  (6 handlers)     <- Create, Cancel, Reschedule, Reassign,
│   │                                  MarkCompleted, MarkNoShow
│   └── Query/    (3 handlers + read model) <- GetAvailability, GetBarberDayAgenda,
│                                  FindAppointmentByBookingCode, AppointmentReadModelInterface
└── Infrastructure/
    ├── Repository/MySqlAppointmentRepository.php   <- persistencia del agregado
    ├── Repository/MySqlAppointmentHistoryRepository.php
    ├── Repository/MySqlAppointmentReadModel.php    <- proyecciones con JOINs (CQRS-lite)
    ├── Service/GuestCustomerService.php            <- TEMPORAL (migra a Identity)
    └── Http/Controller/  (3)     <- AppointmentController (público),
                                  AvailabilityController (JSON), BarberAgendaController (panel)
```

## Eventos de dominio publicados (doc §6.1/§6.2)

| Evento | Disparador | Consumidor |
|---|---|---|
| `AppointmentCreated` | cliente/admin agenda | **Notification** → "Nueva cita" ✅ |
| `AppointmentCancelled` | cliente cancela | **Notification** → "Cita cancelada" ✅ |
| `AppointmentRescheduled` | cliente cambia horario | **Notification** → "Cita reagendada" ✅ |
| `AppointmentReassigned` | admin reasigna | **Notification** → "Cita asignada" ✅ |
| `AppointmentCompleted` | barbero marca atendida | solo historial |
| `AppointmentNoShow` | barbero marca inasistencia | solo historial |

Los listeners de Notification se suscriben en `public/index.php` (bootstrap)
y viven en `src/Notification/Application/EventListener/` — el módulo 03 ya tiene
su parte reactiva operativa; falta solo el panel de lectura del barbero.

## Endpoints / rutas

### Cliente (público)
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/agendar` | Formulario: barbero → fecha → grilla → datos + servicio |
| POST | `/citas` | Crear cita (invitado: nombre + teléfono) |
| GET | `/citas/{bookingCode}` | Confirmación + gestión (cancelar/reagendar) + historial |
| POST | `/citas/{bookingCode}/cancelar` | Cancelar (dueño: código + teléfono) |
| GET | `/citas/{bookingCode}/reagendar` | Formulario de nuevo horario |
| POST | `/citas/{bookingCode}/reagendar` | Reagendar (dueño) |
| GET | `/api/barberos/{id}/disponibilidad?fecha=YYYY-MM-DD` | JSON de slots (grilla 30 min) |

### Panel del barbero (rol barbero; el admin solo ve)
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/panel/barbero/agenda?fecha=` | Agenda del día (admin: `?barbero=N`) |
| POST | `/panel/barbero/citas/{id}/completar` | Marcar completada (regla #14) |
| POST | `/panel/barbero/citas/{id}/no-show` | Marcar inasistencia (regla #13) |

## Flujo de creación de una cita (qué pasa en cada capa)

```
POST /citas
  → AppointmentController::create (valida CSRF + campos, calcula TimeSlot
     con la duración del servicio, resuelve/crea el GuestCustomer)
  → CreateAppointmentHandler:
      1. Consulta el Service (BarberManagement) → ServiceSnapshot (regla #8/#10)
      2. AppointmentContextService → workingRanges + blocks + conflicts
      3. Appointment::create → valida #1/#2/#3, genera BookingCode (#18)
      4. Repositorio INSERT → assignId() (misma instancia, conserva eventos)
      5. Publica AppointmentCreated en el SimpleEventBus → Notification crea
         "Nueva cita" (el handler reconstruye el evento con el id real)
      6. appointment_history ← action=created (regla #19)
  → redirect /citas/{bookingCode} (confirmación con wa.me — regla #9)
```

## Vistas

```
templates/client/
├── booking.php        <- formulario + grilla (JS /assets/js/booking.js)
├── confirmation.php   <- bookingCode destacado + wa.me + cancelar/reagendar + historial
└── reschedule.php     <- nueva grilla + validación de duración (JS inline)

templates/barber/agenda.php  <- agenda del día + botones completar/no-show (layout admin)
```

`booking.js` implementa la **validación en dos fases** (doc §9.3): la grilla
marca slots disponible/ocupado/bloqueado; al elegir el servicio valida que su
duración quepa desde el slot elegido y, si no, sugiere el próximo horario que
sí calce.

## Seguridad y validaciones

- CSRF en todos los POST (crear/cancelar/reagendar, panel barbero).
- Invitados: cancelar/reagendar exige **bookingCode + teléfono coincidente**
  (invariante #4). El agregado valida el código; el controlador compara el
  teléfono contra el read model.
- El barbero solo opera SU agenda (`barber_id` del staff == `barber_id` de la
  cita) y el dominio exige `performedByType === 'barber'` para completar/no-show.
- `AvailabilityController` valida el formato de fecha (422 si es inválida).
- Slots de la grilla: una cita pending/completed marca el slot ocupado
  (`AppointmentStatus::occupiesSlot()`).

## Notas de implementación y decisiones (importantes para el próximo agente)

1. **Eventos y repositorio — PITFALL RESUELTO:** `save()` debe devolver la
   MISMA instancia del agregado (INSERT: `assignId()`, UPDATE: devolver tal
   cual). Si se rehidrata con `findById()` se pierden los eventos de dominio
   pendientes (`pullEvents()` devuelve []) y las notificaciones no se crean.
   Fue la causa de 2 fallos detectados en verificación.
2. **AppointmentCreated se registra con appointmentId 0** (el id real llega en
   el INSERT). `CreateAppointmentHandler` lo reconstruye con el id real antes
   de publicarlo. Las transiciones (cancel/reschedule/...) sí conocen su id.
3. **`Appointment::fromState()`** hidrata desde BD sin re-validar invariantes
   (el estado ya pasó por create()/transiciones).
4. **DTOs como argumentos tipados** en los handlers (sin clases Command
   separadas) — mismo criterio que el módulo 02.
5. **`GuestCustomerService` fue temporal** y ya se ELIMINÓ: la resolución de
   invitados por teléfono ahora vive en Identity (`FindOrCreateGuestHandler`,
   módulo 04). `AppointmentController` la usa vía `Container::get('identity.guests')`.
6. **CQRS-lite**: las vistas usan `MySqlAppointmentReadModel` (JOINs, solo
   lectura) en lugar del agregado; el agregado queda para las operaciones.
7. **Container (ServiceLocator)**: el bootstrap registra los servicios
   compartidos (`eventBus`, repositorios, read model, contexto) y los
   controladores los obtienen con `Container::get()`. Garantiza que todos
   usen la MISMA instancia del bus con los listeners suscritos.
8. **Disponibilidad no se persiste** (doc §4.1): `AvailabilityCalculator`
   recalcula al vuelo con working_days + schedule_blocks + appointments.
9. **Cliente registrado (customer_id)**: implementado con Identity (módulo 04).
   Si hay sesión de cliente, la cita se crea con `Booker::customer` y el dueño
   cancela/reagenda sin teléfono; el flujo invitado sigue disponible (regla #4).
10. **Reasignación**: `ReassignAppointmentHandler` implementado y con endpoint
    en el panel admin (ver módulo 03: "Adición: Reasignación de citas").

## Verificación realizada (script ad-hoc, 29/29)

- Disponibilidad JSON con slots correctos (incluye ocupados tras agendar).
- Crear cita invitado → guest, historial `created`, notificación "Nueva cita".
- Reglas: <1h rechazada · fuera de horario rechazada · solapamiento rechazado.
- Cancelar: teléfono incorrecto rechazado; correcto → cancelled + historial +
  notificación "Cita cancelada".
- Reagendar → nuevo horario + historial `rescheduled` + notificación.
- Panel barbero: agenda 200, completar → completed + historial, no-show →
  no_show + historial.
- Limpieza total de datos de prueba.

## Pendiente / integración futura

- **Identity (módulo 04)** — ya implementado: login de clientes, consolidación
  de la auth de staff y reemplazo de GuestCustomerService. Ver `04-identity.md`.
- **Panel de notificaciones del barbero** — ya implementado (módulo 03).
- **Vista admin de todas las citas** (doc §5, admin historia #4) — implementada
  junto con la reasignación (ver módulo 03, "Adición: Reasignación de citas").
