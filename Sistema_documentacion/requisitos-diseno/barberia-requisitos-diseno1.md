# Sistema de Agendamiento para Barbería — Documento de Requisitos y Diseño

**Stack:** PHP, DDD, MySQL, JavaScript, HTML, CSS — sin frameworks
**Estado del documento:** En construcción iterativa (Planificación → Diseño de dominio)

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

---

## 6. Pendiente por definir (próximos pasos de planificación)

- [ ] Eventos de dominio explícitos por agregado (`AppointmentCreated`, `AppointmentCancelled`, `AppointmentNoShow`, etc.) y sus consumidores.
- [ ] Atributos detallados de cada entidad/value object (tipos de dato, longitudes, campos exactos) — base para el modelo de base de datos MySQL.
- [ ] Modelo relacional de base de datos (tablas, claves foráneas, índices).
- [ ] Diseño de la vista interactiva de horarios (estructura de datos que la alimenta).
- [ ] Estructura de carpetas/capas del proyecto PHP (Domain, Application, Infrastructure) según DDD.

---

*Documento vivo — se actualizará a medida que avancemos en la planificación.*
