# 01 — Arquitectura

## Patrón general: DDD con 4 Bounded Contexts

El sistema se divide en 4 contextos delimitados. Cada contexto vive en
`src/<NombreContexto>/` y tiene SIEMPRE la misma estructura interna de 3 capas:

```
src/<Contexto>/
├── Domain/          <- Entidades, value objects, eventos, interfaces de repositorio
│                       (CERO dependencias externas: ni PDO, ni HTTP)
├── Application/     <- Casos de uso (Command/Query + handlers)
│                       Orquesta el dominio y llama repositorios por sus interfaces
└── Infrastructure/  <- Implementaciones concretas (repositorios MySQL con PDO,
                        controladores HTTP, rutas)
```

## Los 4 bounded contexts

| # | Contexto | Carpeta | Responsabilidad |
|---|---|---|---|
| 1 | **Scheduling / Booking** (core domain) | `src/SchedulingBooking/` | Citas, disponibilidad, códigos de gestión |
| 2 | **Barber Management** | `src/BarberManagement/` | Barberos, servicios por barbero, horarios, bloqueos |
| 3 | **Notification** | `src/Notification/` | Notificaciones internas al barbero |
| 4 | **Identity / Customer** | `src/Identity/` | Clientes registrados, invitados y staff (users) |

Además existe el **Shared Kernel** en `src/Shared/` con lo que comparten todos:

```
src/Shared/
├── Domain/
│   ├── ValueObject/          <- Value objects genéricos (PhoneNumber, Money...)
│   └── DomainEvent.php       <- Interfaz base de todos los eventos de dominio
└── Infrastructure/
    ├── Database/Connection.php   <- Conexión PDO (singleton)
    ├── EventBus/SimpleEventBus.php <- Despachador síncrono de eventos
    └── Http/                  <- Router, Request, Response
```

## Comunicación entre contextos: Eventos de dominio

Los contextos NO se llaman entre sí directamente. El agregado `Appointment`
(Scheduling/Booking) publica eventos; el contexto Notification los escucha y
reacciona creando notificaciones. El bus es síncrono (SimpleEventBus).

```
SchedulingBooking ──(publica)──► SimpleEventBus ──(despacha)──► Notification.EventListener
      (CommandHandler)                                          (crea Notification)
```

Eventos publicados por `Appointment`:

| Evento | Consumidor |
|---|---|
| `AppointmentCreated` | Notification → "Nueva cita" |
| `AppointmentCancelled` | Notification → "Cita cancelada" |
| `AppointmentRescheduled` | Notification → "Cita reagendada" |
| `AppointmentReassigned` | Notification → "Cita asignada" (al nuevo barbero) |
| `AppointmentCompleted` | Solo historial (sin notificación) |
| `AppointmentNoShow` | Solo historial (sin notificación) |

> IMPORTANTE: hay interacciones que NO son eventos, son consultas síncronas
> dentro de la misma operación: calcular disponibilidad (SchedulingBooking
> consulta horarios/bloqueos de BarberManagement) y resolver invitado por
> teléfono (consulta a Identity).

## Agregados por contexto

### Scheduling/Booking (core)
- **`Appointment`** (aggregate root)
  - Value objects: `TimeSlot`, `BookingCode`, `ServiceSnapshot`, `Booker`
  - Estados: `pending → completed | cancelled | no_show`
  - Invariantes:
    - No se crea/reagenda con menos de 1h de anticipación
    - No se solapa con otra cita del mismo barbero
    - Debe caer dentro del horario laboral vigente (y fuera de bloqueos)
    - Solo el dueño (cuenta o código+teléfono) cancela/reagenda
    - Solo el barbero marca `completed` o `no_show`
  - `Availability` NO se persiste: se calcula al vuelo (servicio de dominio).

### Barber Management (3 agregados independientes)
- **`Barber`**: id, nombre, contacto, estado activo/inactivo
- **`Service`** (ref. BarberId): nombre, duración, precio, activo
- **`BarberSchedule`** (ref. BarberId): días laborales + `ScheduleBlock[]`
  - Se separan para evitar conflictos de concurrencia sobre un agregado grande.

### Notification
- **`Notification`**: id, BarberId, tipo, mensaje, estado (leída/no leída), fecha

### Identity / Customer
- **`Customer`**: cliente registrado (name, phone único, email único, passwordHash)
- **`GuestCustomer`**: invitado (name, phone único; se busca/crea por teléfono)
- **`User`**: staff interno (name, email único, passwordHash, role admin|barbero,
  barberId nullable solo si role=barbero)

## Flujo de una petición HTTP

```
public/index.php (front controller)
  → bootstrap: carga config, crea Connection PDO, crea SimpleEventBus,
    suscribe listeners de Notification, registra rutas
  → Router despacha a Controller (Infrastructure)
  → Controller construye Command/Query (Application)
  → Handler ejecuta la lógica con las entidades (Domain)
  → Handler persiste vía repositorio (Infrastructure) y publica eventos
  → EventBus despacha a listeners (Notification crea su registro)
  → Controller renderiza vista (templates/) o devuelve JSON
```

## Convenciones

- Nombres de clases en inglés (código), comentarios/UI en español.
- PSR-4: `Barberia\` → `src/`, cada contexto es un namespace:
  `Barberia\SchedulingBooking\...`, `Barberia\Shared\...`, etc.
- Domain no importa nada de Infrastructure (regla de dependencias).
