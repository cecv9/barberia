# Sistema de Agendamiento para Barbería — Documento de Requisitos y Diseño

**Stack:** PHP, DDD, MySQL, JavaScript, HTML, CSS — sin frameworks
**Estado del documento:** Planificación completa ✅ — listo para implementación

---

## 1. Visión general

Sistema de agendamiento de citas para barbería con tres actores:
- **Cliente**: agenda su corte, elige barbero, ve disponibilidad.
- **Barbero**: recibe notificaciones y gestiona su agenda desde un panel interno.
- **Administrador**: gestiona barberos, horarios y visibilidad general del negocio.

Incluye una vista interactiva que muestra horarios disponibles y ocupados.

---

## 2. Reglas de negocio (decisiones cerradas)

| # | Regla | Decisión |
|---|---|---|
| 1 | Anticipación mínima para agendar | 1 hora antes de la cita |
| 2 | Selección de barbero | El cliente elige un barbero específico |
| 3 | Notificación al barbero | Solo dentro del sistema (dashboard/panel interno) |
| 4 | Registro de cliente | Opcional — invitado o cuenta registrada |
| 5 | Gestión de horarios de barberos | Administrador central; puede definir horario único o individual por barbero |
| 6 | Duración del corte | Variable, según el tipo de servicio |
| 7 | Cancelación / reagendamiento | Permitido, realizado por el propio cliente |
| 8 | Catálogo de servicios | Cada barbero define qué servicios ofrece (no todos ofrecen lo mismo) |
| 9 | Identificación de cliente invitado | Código corto generado al agendar + enlace `wa.me` (click-to-chat) para guardarlo/compartirlo — sin WhatsApp Business API (fuera de alcance del MVP por costo/complejidad) |
| 10 | Snapshot de servicio en la cita | El precio y duración quedan "congelados" (copia) al momento de agendar; cambios futuros en el catálogo no afectan citas ya creadas |
| 11 | Bloqueos de horario (ausencias, imprevistos) | Solo el administrador puede crearlos |
| 12 | Creación manual de citas | El administrador puede agendar una cita en nombre de un cliente (ej. llamada telefónica) |
| 13 | Registro de inasistencia ("no-show") | Sí es necesario; lo marca el barbero |
| 14 | Marcar cita como completada | Lo marca el barbero (simétrico al no-show) |
| 15 | Bloqueo de horario en conflicto con citas confirmadas | No se permite crear el bloqueo; el admin debe resolver las citas primero (cancelar o reasignar) |
| 16 | Desactivar barbero con citas futuras pendientes | No se permite desactivar directamente; el admin debe reasignar cada cita a otro barbero o cancelarla primero |
| 17 | Inicio de sesión de cliente registrado | Con teléfono o email (cualquiera de los dos) + contraseña |
| 18 | Código de reserva (bookingCode) | Se genera para todas las citas, tanto de invitados como de clientes registrados |
| 19 | Historial de cambios de una cita | Se guarda un historial detallado de cada cambio (creación, reagendamiento, reasignación, cancelación, etc.) para soporte y auditoría |
| 20 | Horario partido del barbero | Un barbero puede tener varios bloques de horario el mismo día (ej. mañana y tarde con descanso al medio) |
| 21 | Autenticación de Barbero y Admin | Tabla `users` (staff) separada de `customers`, con rol `admin` o `barbero` |

---

## 3. Bounded Contexts (DDD)

1. **Scheduling / Booking** *(core domain)* — citas, disponibilidad, códigos de gestión.
2. **Barber Management** — barberos, horarios individuales, catálogo de servicios por barbero.
3. **Notification** — notificaciones internas al barbero (dashboard).
4. **Identity / Customer** — clientes registrados e invitados.

Los contextos se comunican entre sí mediante **eventos de dominio** (ej. Notification reacciona a eventos publicados por Scheduling/Booking), no mediante llamadas directas entre modelos.

---

## 4. Lenguaje ubicuo y agregados por contexto

### 4.1 Scheduling / Booking (core domain)

**Términos:**
- **Appointment (Cita):** reserva de un servicio con un barbero, en una franja horaria, hecha por un cliente (registrado o invitado).
- **TimeSlot:** bloque de tiempo (inicio/fin).
- **Availability (Disponibilidad):** conjunto de slots libres para un barbero en una fecha — **no se persiste**, se calcula al vuelo (servicio de dominio, no agregado).
- **BookingCode:** código corto para gestión de citas de invitados.
- **MinimumAdvanceBooking:** regla — no agendar/reagendar con menos de 1h de anticipación.

**Agregado: `Appointment`** (raíz)
- Value Objects internos:
  - `TimeSlot` (start, end)
  - `BookingCode`
  - `ServiceSnapshot` (nombre, duración, precio — copia congelada)
  - `Booker` (referencia con tipo: `CustomerId` o `GuestCustomerId`)
- Estados (`AppointmentStatus`): `Pendiente` → `Completada` | `Cancelada` | `NoShow`
- Invariantes:
  - No se crea/reagenda con menos de 1h de anticipación.
  - No se solapa con otra cita del mismo barbero.
  - Debe caer dentro del horario laboral vigente del barbero (y fuera de bloqueos).
  - Solo el dueño (cuenta o código+teléfono) puede cancelar/reagendar.
  - Solo el barbero puede marcar `Completada` o `NoShow`.

### 4.2 Barber Management

**Términos:**
- **Barber:** profesional que ofrece servicios.
- **Service:** servicio específico de un barbero (nombre, duración, precio).
- **BarberSchedule:** horario laboral de un barbero.
- **ScheduleBlock:** bloqueo manual (ausencia, imprevisto) — creado solo por el admin.

**Agregados (tres, independientes entre sí):**
- **`Barber`** (raíz): id, nombre, contacto, estado (activo/inactivo).
- **`Service`** (raíz, referencia `BarberId`): id, nombre, duración, precio, activo.
- **`BarberSchedule`** (raíz, referencia `BarberId`): días laborales + `ScheduleBlock[]`.

*(Se separan de `Barber` porque cambian con frecuencia e independientemente, evitando conflictos de concurrencia sobre un agregado grande.)*

### 4.3 Notification

**Términos:**
- **Notification:** mensaje dirigido a un barbero sobre un evento (nueva cita, cancelación, reagendamiento).
- **NotificationStatus:** Leída / No leída.

**Agregado: `Notification`** (raíz): id, `BarberId`, tipo, mensaje, estado, fecha.

Contexto reactivo: escucha eventos de dominio de Scheduling/Booking y genera notificaciones.

### 4.4 Identity / Customer

**Términos:**
- **Customer:** cliente registrado con cuenta.
- **GuestCustomer:** cliente invitado, identificado por teléfono, con historial liviano de visitas.

**Agregados:**
- **`Customer`** (raíz): id, nombre, email/teléfono, credenciales, fecha de registro.
- **`GuestCustomer`** (raíz): id, nombre, teléfono, fecha de primer registro. Se busca/crea por teléfono (evita duplicados).
- **`User`** (raíz — staff interno): id, nombre, credenciales, rol (`admin`/`barbero`), `barberId` (referencia, solo si rol=`barbero`). Gestiona el acceso al panel interno (regla #21).

---

## 5. Historias de usuario por actor

### 👤 Cliente
1. Ver lista de barberos disponibles.
2. Ver servicios de un barbero (duración, precio).
3. Ver vista visual de horarios disponibles/ocupados.
4. Agendar cita (barbero + servicio + horario).
5. *(Invitado)* Recibir código de confirmación al agendar.
6. *(Invitado)* Recibir enlace `wa.me` para guardar el código.
7. Cancelar su propia cita.
8. Reagendar su propia cita.
9. *(Registrado)* Crear cuenta / iniciar sesión.
10. *(Registrado)* Ver historial de citas pasadas y futuras.

### 💈 Barbero
1. Ver notificaciones de nuevas citas en el panel.
2. Ver agenda del día/semana visualmente.
3. Definir qué servicios ofrece (nombre, duración, precio).
4. Ver detalle de cada cita.
5. Marcar notificaciones como leídas.
6. Ser notificado de cancelaciones/reagendamientos.
7. Marcar una cita como completada.
8. Marcar una cita como no-show.

### 🛠️ Administrador
1. Crear, editar o desactivar barberos.
2. Definir horario laboral por barbero (único o individual).
3. Crear bloqueos de horario (único responsable).
4. Ver todas las citas de todos los barberos.
5. Agendar una cita manualmente en nombre de un cliente.
6. Reasignar una cita a otro barbero, para resolver conflictos (ej. antes de desactivar a un barbero con citas futuras) sin tener que cancelarla.

---

## 6. Eventos de dominio

Los eventos son la forma en que los bounded contexts se comunican entre sí sin acoplarse directamente. El agregado `Appointment` (Scheduling/Booking) es el principal emisor, y `Notification` es su principal consumidor.

### 6.1 Eventos publicados por `Appointment`

| Evento | Se dispara cuando... | Datos que lleva |
|---|---|---|
| `AppointmentCreated` | Un cliente (o el admin, en modo manual) agenda una cita | appointmentId, barberId, booker (customerId/guestId), serviceSnapshot, timeSlot, bookingCode, creadoPor |
| `AppointmentCancelled` | El cliente cancela su cita | appointmentId, barberId, timeSlot liberado |
| `AppointmentRescheduled` | El cliente cambia el horario de su cita | appointmentId, barberId, timeSlot anterior, timeSlot nuevo |
| `AppointmentReassigned` | El admin reasigna la cita a otro barbero | appointmentId, barberId anterior, barberId nuevo, nuevo timeSlot (si aplica) |
| `AppointmentCompleted` | El barbero marca la cita como atendida | appointmentId, barberId |
| `AppointmentNoShow` | El barbero marca que el cliente no llegó | appointmentId, barberId |

### 6.2 Quién consume cada evento

```
AppointmentCreated      ────────►  Notification: "Nueva cita"
AppointmentCancelled    ────────►  Notification: "Cita cancelada"
AppointmentRescheduled  ────────►  Notification: "Cita reagendada"
AppointmentReassigned   ────────►  Notification: "Cita asignada" (al nuevo barbero)
AppointmentCompleted    ────────►  Solo historial, sin notificación
AppointmentNoShow       ────────►  Solo historial, sin notificación
```

### 6.3 Interacciones que NO son eventos (consultas síncronas)

No toda comunicación entre contextos es un evento. Estas ocurren dentro de la misma operación, como consultas directas:

- **Cálculo de disponibilidad:** Scheduling/Booking consulta el horario y bloqueos vigentes en Barber Management.
- **Resolución de invitado:** al agendar, Scheduling/Booking pide a Identity/Customer que busque o cree el `GuestCustomer` por teléfono.

### 6.4 Reglas de conflicto relacionadas

- Un `ScheduleBlock` no puede crearse si se cruza con citas ya confirmadas (regla #15) — el admin debe resolverlas antes (cancelar o emitir `AppointmentReassigned`).
- Un `Barber` no puede desactivarse si tiene citas futuras pendientes (regla #16) — deben resolverse todas primero, vía reasignación o cancelación.

---

## 7. Atributos detallados de entidades

Base directa para el modelo relacional en MySQL (siguiente paso).

### 7.1 Scheduling / Booking

**`Appointment`** (aggregate root)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `barberId` | referencia | FK a `Barber` |
| `bookerType` | enum(`customer`, `guest`) | |
| `bookerId` | referencia | FK a `Customer` o `GuestCustomer` según `bookerType` |
| `serviceId` | referencia | FK original al `Service` (trazabilidad) |
| `serviceName` | texto | Snapshot congelado |
| `serviceDuration` | número (minutos) | Snapshot congelado |
| `servicePrice` | decimal | Snapshot congelado |
| `startDateTime` | fecha y hora | |
| `endDateTime` | fecha y hora | Calculado, guardado explícito para validar solapamientos |
| `status` | enum(`pending`, `completed`, `cancelled`, `no_show`) | |
| `bookingCode` | texto corto | Se genera para todos los bookers (regla #18) |
| `createdBy` | enum(`client`, `admin`) | |
| `createdAt` | fecha y hora | |
| `cancelledAt` / `completedAt` / `noShowAt` | fecha y hora (nullable) | |

**`AppointmentHistory`** (entidad de auditoría, referencia `appointmentId`) — nueva, por regla #19

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `appointmentId` | referencia | FK a `Appointment` |
| `action` | enum(`created`, `rescheduled`, `reassigned`, `cancelled`, `completed`, `no_show`) | |
| `previousData` | texto/JSON | Snapshot antes del cambio (ej. barberId, timeSlot, status anteriores) |
| `newData` | texto/JSON | Snapshot después del cambio |
| `performedByType` | enum(`client`, `admin`, `barber`) | Quién ejecutó la acción |
| `performedById` | referencia | Id de quien la ejecutó |
| `performedAt` | fecha y hora | |

### 7.2 Barber Management

**`Barber`**

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `name` | texto | |
| `phone` | texto | |
| `email` | texto (opcional) | |
| `active` | booleano | |
| `createdAt` | fecha y hora | |

**`Service`** (referencia `barberId`)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `barberId` | referencia | FK a `Barber` |
| `name` | texto | |
| `durationMinutes` | número | |
| `price` | decimal | |
| `active` | booleano | |

**`WorkingDay`** (referencia `barberId`)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `barberId` | referencia | FK a `Barber` |
| `dayOfWeek` | enum(0–6) | |
| `startTime` | hora | |
| `endTime` | hora | |
| `active` | booleano | |

📌 *Un barbero puede tener varias filas para el mismo `day_of_week` (horario partido, regla #20) — no hay restricción de unicidad por día.*

**`ScheduleBlock`** (referencia `barberId`)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `barberId` | referencia | FK a `Barber` |
| `startDateTime` | fecha y hora | |
| `endDateTime` | fecha y hora | |
| `reason` | texto (opcional) | |
| `createdAt` | fecha y hora | |

### 7.3 Notification

**`Notification`**

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `barberId` | referencia | FK a `Barber` (destinatario) |
| `appointmentId` | referencia | FK a `Appointment` relacionada |
| `type` | enum(`new_appointment`, `appointment_cancelled`, `appointment_rescheduled`, `appointment_reassigned`) | |
| `message` | texto | |
| `status` | enum(`unread`, `read`) | |
| `createdAt` | fecha y hora | |
| `readAt` | fecha y hora (nullable) | |

### 7.4 Identity / Customer

**`Customer`** (registrado)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `name` | texto | |
| `phone` | texto, único | Login (regla #17) |
| `email` | texto, único | Login (regla #17) |
| `passwordHash` | texto | |
| `createdAt` | fecha y hora | |

**`GuestCustomer`** (invitado)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `name` | texto | |
| `phone` | texto, único | Se usa para buscar/reutilizar el registro |
| `createdAt` | fecha y hora | Primer registro |

**`User`** (staff — admin/barbero)

| Atributo | Tipo | Notas |
|---|---|---|
| `id` | identificador único | PK |
| `name` | texto | |
| `email` | texto, único | Login |
| `passwordHash` | texto | |
| `role` | enum(`admin`, `barbero`) | |
| `barberId` | referencia (nullable) | FK a `Barber`, solo si `role = barbero` |
| `active` | booleano | |
| `createdAt` | fecha y hora | |

---

## 8. Modelo relacional (MySQL)

### `barbers`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(20) | NOT NULL |
| email | VARCHAR(150) | NULL |
| active | BOOLEAN | NOT NULL, default TRUE |
| created_at | DATETIME | NOT NULL |

### `services`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| name | VARCHAR(100) | NOT NULL |
| duration_minutes | INT | NOT NULL |
| price | DECIMAL(8,2) | NOT NULL |
| active | BOOLEAN | NOT NULL, default TRUE |

*Índice: (barber_id, active).*

### `working_days`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| day_of_week | TINYINT | NOT NULL (0–6) |
| start_time | TIME | NOT NULL |
| end_time | TIME | NOT NULL |
| active | BOOLEAN | NOT NULL, default TRUE |

*Sin restricción de unicidad por día — permite horario partido (regla #20). Índice: (barber_id, day_of_week).*

### `schedule_blocks`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| start_datetime | DATETIME | NOT NULL |
| end_datetime | DATETIME | NOT NULL |
| reason | VARCHAR(255) | NULL |
| created_at | DATETIME | NOT NULL |

*Índice: (barber_id, start_datetime, end_datetime).*

### `customers`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(20) | UNIQUE, NOT NULL |
| email | VARCHAR(150) | UNIQUE, NOT NULL |
| password_hash | VARCHAR(255) | NOT NULL |
| created_at | DATETIME | NOT NULL |

### `guest_customers`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(20) | UNIQUE, NOT NULL |
| created_at | DATETIME | NOT NULL |

### `users` (staff — admin/barbero)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(150) | UNIQUE, NOT NULL |
| password_hash | VARCHAR(255) | NOT NULL |
| role | ENUM(admin, barbero) | NOT NULL |
| barber_id | INT | FK → barbers.id, NULL (solo si role = barbero) |
| active | BOOLEAN | NOT NULL, default TRUE |
| created_at | DATETIME | NOT NULL |

### `appointments` (tabla central)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| customer_id | INT | FK → customers.id, NULL |
| guest_customer_id | INT | FK → guest_customers.id, NULL |
| service_id | INT | FK → services.id |
| service_name | VARCHAR(100) | NOT NULL (snapshot) |
| service_duration | INT | NOT NULL (snapshot) |
| service_price | DECIMAL(8,2) | NOT NULL (snapshot) |
| start_datetime | DATETIME | NOT NULL |
| end_datetime | DATETIME | NOT NULL |
| status | ENUM(pending, completed, cancelled, no_show) | NOT NULL, default pending |
| booking_code | VARCHAR(10) | UNIQUE, NOT NULL |
| created_by | ENUM(client, admin) | NOT NULL |
| created_at | DATETIME | NOT NULL |
| cancelled_at / completed_at / no_show_at | DATETIME | NULL |

*Índice clave: (barber_id, start_datetime, end_datetime) — para disponibilidad y solapamientos. Índice: booking_code.*

📌 **`customer_id` / `guest_customer_id`:** MySQL no soporta FK polimórfica hacia dos tablas distintas. Se usan dos columnas FK nullable (solo una con valor según `created_by`/tipo de booker) — mantiene integridad referencial real.

### `appointment_history`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| appointment_id | INT | FK → appointments.id |
| action | ENUM(created, rescheduled, reassigned, cancelled, completed, no_show) | NOT NULL |
| previous_data | JSON | NULL |
| new_data | JSON | NULL |
| performed_by_type | ENUM(client, admin, barber) | NOT NULL |
| performed_by_id | INT | NOT NULL |
| performed_at | DATETIME | NOT NULL |

*Índice: appointment_id.*

### `notifications`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| appointment_id | INT | FK → appointments.id |
| type | ENUM(new_appointment, appointment_cancelled, appointment_rescheduled, appointment_reassigned) | NOT NULL |
| message | VARCHAR(255) | NOT NULL |
| status | ENUM(unread, read) | NOT NULL, default unread |
| created_at | DATETIME | NOT NULL |
| read_at | DATETIME | NULL |

*Índice: (barber_id, status) — alimenta el panel de notificaciones del barbero.*

---

## 9. Vista interactiva de horarios — diseño funcional

### 9.1 Granularidad
Los horarios de inicio posibles se muestran cada **30 minutos**, independientemente de la duración del servicio.

### 9.2 Orden del flujo de agendamiento (cliente)
**Barbero → Horario → Servicio** (el servicio se elige al final, no filtra la grilla de entrada).

### 9.3 Validación en dos fases
- **Fase 1 (grid):** un slot de 30 min se marca `disponible` si no está cubierto por ninguna cita (`pending`/`completed`) ni `ScheduleBlock`.
- **Fase 2 (confirmación):** al elegir el servicio, se valida si su duración real cabe desde el horario elegido sin solaparse (misma invariante de `Appointment`). Si no cabe, se avisa y se sugiere el próximo horario que sí calce.

No requiere tablas nuevas — se apoya en `working_days`, `schedule_blocks` y `appointments` ya definidos.

### 9.4 Contrato de datos (salida para la vista)

Para un `barberId` + fecha, se entrega una lista de slots:

```
{ inicio, fin, estado: disponible | ocupado | bloqueado, appointmentId? , motivo? }
```

Slots contiguos que pertenecen a la misma cita se fusionan visualmente en un solo bloque.

### 9.5 Reutilización por actor

| Vista | Modo | Detalle |
|---|---|---|
| Cliente | Interactivo — click en slot disponible inicia la reserva | Un barbero a la vez |
| Barbero | Solo lectura — ve el detalle de sus propias citas | Es su agenda personal |
| Admin | Interactivo — puede crear una cita manual sobre un slot libre de cualquier barbero | Reutiliza el flujo de reserva, agregando selección de cliente/invitado |

---

## 10. Estructura de carpetas del proyecto (PHP, DDD, sin frameworks)

```
barberia-app/
├── composer.json                     # Solo autoload PSR-4 — sin frameworks
├── public/                           # Document root del servidor
│   ├── index.php                     # Front controller (bootstrap + router)
│   └── assets/
│       ├── css/
│       └── js/
│
├── src/
│   ├── Shared/                                # Shared Kernel
│   │   ├── Domain/
│   │   │   ├── ValueObject/                   # ej. PhoneNumber, Money
│   │   │   └── DomainEvent.php                # interfaz base de eventos
│   │   └── Infrastructure/
│   │       ├── Database/Connection.php        # conexión PDO
│   │       ├── EventBus/SimpleEventBus.php     # despachador síncrono de eventos
│   │       └── Http/ (Router, Request, Response)
│   │
│   ├── SchedulingBooking/                     # Bounded Context 1 (core domain)
│   │   ├── Domain/
│   │   │   ├── Appointment.php
│   │   │   ├── AppointmentStatus.php
│   │   │   ├── ValueObject/ (TimeSlot, BookingCode, ServiceSnapshot, Booker)
│   │   │   ├── Event/ (AppointmentCreated, Cancelled, Rescheduled, Reassigned, Completed, NoShow)
│   │   │   ├── Service/AvailabilityCalculator.php
│   │   │   └── Repository/AppointmentRepositoryInterface.php
│   │   ├── Application/
│   │   │   ├── Command/ (CreateAppointment, CancelAppointment, RescheduleAppointment, ReassignAppointment, MarkCompleted, MarkNoShow)
│   │   │   └── Query/ (GetBarberDayAgenda, FindAppointmentByBookingCode)
│   │   └── Infrastructure/
│   │       ├── Repository/MySqlAppointmentRepository.php
│   │       └── Http/Controller/
│   │
│   ├── BarberManagement/                      # Bounded Context 2
│   │   ├── Domain/ (Barber, Service, WorkingDay, ScheduleBlock, Repository/)
│   │   ├── Application/ (Command/, Query/)
│   │   └── Infrastructure/ (Repository/, Http/Controller/)
│   │
│   ├── Notification/                          # Bounded Context 3
│   │   ├── Domain/ (Notification, Repository/)
│   │   ├── Application/
│   │   │   ├── EventListener/ (OnAppointmentCreated, OnAppointmentCancelled, OnAppointmentRescheduled, OnAppointmentReassigned)
│   │   │   └── Query/ListUnreadNotifications/
│   │   └── Infrastructure/ (Repository/, Http/Controller/)
│   │
│   └── Identity/                              # Bounded Context 4 (Customer + Staff)
│       ├── Domain/ (Customer, GuestCustomer, User [admin/barbero], Repository/)
│       ├── Application/ (Command/: RegisterCustomer, LoginCustomer, FindOrCreateGuest, LoginStaff | Query/)
│       └── Infrastructure/ (Repository/, Http/Controller/)
│
├── templates/                                 # Vistas PHP puras (sin motor de plantillas)
│   ├── client/
│   ├── barber/
│   ├── admin/
│   └── layout/
│
├── config/ (database.php, routes.php)
├── migrations/                                # Scripts SQL de creación de tablas
└── .env
```

### Cómo funcionan las capas
- **Domain:** entidades, value objects, eventos, interfaces de repositorio — cero dependencias externas (ni PDO, ni HTTP).
- **Application:** casos de uso (`Command`/`Query` + su *handler*), orquesta el dominio y llama a los repositorios a través de sus interfaces.
- **Infrastructure:** implementaciones concretas (repositorios MySQL con PDO, controladores HTTP, routing).

### Cómo viajan los eventos entre contextos
Cuando `SchedulingBooking` guarda un cambio (ej. nueva cita), su *Command Handler* publica el evento al `SimpleEventBus` (Shared Kernel). Los `EventListener` de `Notification` están suscritos a esos eventos desde el bootstrap (`public/index.php`) y reaccionan creando el registro de `Notification` correspondiente — sin que `SchedulingBooking` conozca la existencia de `Notification`.

---

## 11. Alcance del MVP

### Explícitamente fuera de alcance
- Envío automático de WhatsApp (WhatsApp Business API) — se usa el link `wa.me` manual (regla #9).
- Facturación o generación de recibos.
- Múltiples sucursales/ubicaciones — se asume una sola barbería.
- Recuperación de contraseña por correo.
- Notificaciones en tiempo real tipo push (WebSockets) — el panel se actualiza por recarga o polling simple.

### Detalles menores diferidos a la implementación (no bloquean el inicio)
- Formato exacto del `bookingCode`.
- Mecanismo de refresco del panel del barbero (recarga manual vs. polling).
- Algoritmo de hash de contraseñas (estándar: `password_hash` de PHP).

---

## ✅ Planificación completa

Este documento cubre: reglas de negocio, bounded contexts, lenguaje ubicuo y agregados, historias de usuario, eventos de dominio, atributos detallados, modelo relacional MySQL, diseño de la vista interactiva de horarios, y estructura de carpetas del proyecto. Listo como base para iniciar la implementación.

---

*Documento vivo — se actualizará si surgen ajustes durante la implementación.*
