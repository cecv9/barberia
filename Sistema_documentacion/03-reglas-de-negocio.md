# 03 — Reglas de Negocio

Las 21 reglas de negocio cerradas. **Toda la lógica del sistema debe respetarlas
en el dominio (Domain), nunca en la vista ni sueltas en controladores.**

| # | Regla | Decisión |
|---|---|---|
| 1 | Anticipación mínima para agendar | 1 hora antes de la cita |
| 2 | Selección de barbero | El cliente elige un barbero específico |
| 3 | Notificación al barbero | Solo dentro del sistema (dashboard/panel interno) |
| 4 | Registro de cliente | Opcional — invitado o cuenta registrada |
| 5 | Gestión de horarios de barberos | Administrador central; horario único o individual por barbero |
| 6 | Duración del corte | Variable, según el tipo de servicio |
| 7 | Cancelación / reagendamiento | Permitido, realizado por el propio cliente |
| 8 | Catálogo de servicios | Cada barbero define qué servicios ofrece |
| 9 | Identificación de cliente invitado | Código corto al agendar + enlace `wa.me` (sin API de WhatsApp) |
| 10 | Snapshot de servicio en la cita | Precio y duración congelados al agendar |
| 11 | Bloqueos de horario | Solo el administrador puede crearlos |
| 12 | Creación manual de citas | El admin agenda en nombre de un cliente (ej. teléfono) |
| 13 | Registro de inasistencia (no-show) | Lo marca el barbero |
| 14 | Marcar cita como completada | Lo marca el barbero |
| 15 | Bloqueo en conflicto con citas | No se permite crear el bloqueo; el admin resuelve antes (cancelar o reasignar) |
| 16 | Desactivar barbero con citas futuras | No se permite; el admin reasigna o cancela cada cita primero |
| 17 | Login de cliente registrado | Teléfono O email + contraseña |
| 18 | Código de reserva (bookingCode) | Se genera para TODAS las citas (invitados y registrados) |
| 19 | Historial de cambios de una cita | Se guarda en `appointment_history` (auditoría) |
| 20 | Horario partido del barbero | Varios bloques el mismo día (ej. mañana y tarde) |
| 21 | Autenticación de Barbero y Admin | Tabla `users` separada de `customers`, rol `admin` o `barbero` |

## Invariantes del agregado Appointment (reglas 1, 2, 7, 15, 16)

El agregado `Appointment` (SchedulingBooking\Domain\Appointment) valida en su
construcción y en cada transición de estado:

1. No se crea/reagenda con menos de **1 hora de anticipación**.
2. No se **solapa** con otra cita del mismo barbero (pending/completed).
3. Debe caer **dentro del horario laboral** vigente del barbero y fuera de bloqueos.
4. Solo el **dueño** (cuenta registrada, o bookingCode+teléfono) cancela/reagenda.
5. Solo el **barbero** marca `completed` / `no_show`.

## Reglas de conflicto (15 y 16) — cómo se implementan

- **Crear ScheduleBlock:** antes de insertar, verificar que no cruce citas
  pending/completed del barbero. Si cruza → rechazar con mensaje claro.
- **Desactivar Barber:** si tiene citas futuras pending → rechazar; el admin
  debe primero reasignarlas (`AppointmentReassigned`) o cancelarlas.

## Estados de la cita

```
pending ──► completed   (lo marca el barbero)
pending ──► cancelled   (lo marca el cliente/owner, o admin)
pending ──► no_show     (lo marca el barbero)
```

Cada transición de estado registra una fila en `appointment_history`
(regla #19) con `performed_by_type` (client/admin/barber) y snapshots
anterior/nuevo en JSON.
