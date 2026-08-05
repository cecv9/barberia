# Módulo 02 — Barber Management

**Estado:** ✅ Implementado y verificado end-to-end (23/23 pruebas + reglas #15/#16).

## Responsabilidad

Gestiona todo lo relativo a los barberos: su catálogo de servicios, su horario
laboral y los bloqueos de horario. Es el bounded context #2 de la arquitectura
(ver `../01-arquitectura.md`). El panel administrativo (login de staff + CRUD)
vive aquí temporalmente; la autenticación de staff se consolidará en el módulo
Identity (04) cuando se implemente.

## Reglas de negocio aplicadas

| Regla | Cómo se implementa |
|---|---|
| #5 | El admin central gestiona horarios (único o individual por barbero) — panel admin |
| #8 | Catálogo de servicios POR barbero (`services.barber_id`) |
| #10 | Los servicios no se borran: se desactivan (`active=false`); las citas guardan snapshot |
| #11 | Solo el admin puede crear bloqueos (no hay vía pública) |
| #15 | No se permite crear un `ScheduleBlock` que cruce citas `pending/completed` — valida contra `appointments` en `CreateScheduleBlockHandler` |
| #16 | No se permite desactivar un barbero con citas futuras pendientes — `DeactivateBarberHandler` |
| #20 | Horario partido: varias filas por día en `working_days`, sin unicidad; filas del mismo día no pueden solaparse (`WorkingDayRepository::overlaps`) |

## Archivos del módulo

### Domain (`src/BarberManagement/Domain/`)

| Archivo | Contenido |
|---|---|
| `Barber.php` | Agregado Barber: nombre, teléfono, email, activo. Nunca se borra, se desactiva |
| `Service.php` | Agregado Service (ref. barberId): nombre, duración (1-600 min), precio ≥ 0, activo |
| `WorkingDay.php` | Entidad: día laboral (WeekDay + TimeOfDay). Invariante: inicio < fin |
| `ScheduleBlock.php` | Entidad: bloqueo (rango datetime + motivo). Invariante: inicio < fin |
| `ValueObject/WeekDay.php` | Día de la semana 0-6 (0=domingo), con nombre en español |
| `ValueObject/TimeOfDay.php` | Hora HH:MM con comparación en minutos |
| `Repository/*Interface.php` | 4 interfaces de repositorio (el dominio no conoce MySQL) |

### Application (`src/BarberManagement/Application/`)

Comandos (Command/) y consultas (Query/) como handlers `__invoke()`. DTOs
simples (argumentos tipados), sin clases Command separadas (decisión MVP).

| Handler | Operación | Reglas |
|---|---|---|
| `CreateBarberHandler` | Crear barbero | — |
| `UpdateBarberHandler` | Editar datos | — |
| `DeactivateBarberHandler` | Desactivar | **#16** (rechaza si hay citas futuras pending) |
| `ReactivateBarberHandler` | Reactivar | — |
| `CreateServiceHandler` | Crear servicio | #8 (valida barbero existente) |
| `UpdateServiceHandler` | Editar servicio | — |
| `ToggleServiceHandler` | Activar/desactivar servicio | #10 (no se borra) |
| `CreateWorkingDayHandler` | Crear día laboral | **#20** (rechaza solapamiento) |
| `UpdateWorkingDayHandler` | Editar día laboral | **#20** (excluye la propia fila) |
| `DeleteWorkingDayHandler` | Eliminar día laboral | — |
| `CreateScheduleBlockHandler` | Crear bloqueo | **#15** (rechaza si cruza citas) |
| `DeleteScheduleBlockHandler` | Eliminar bloqueo | — |
| `ListBarbersHandler` | Listar barberos | `activeOnly` para vista pública |
| `GetBarberByIdHandler` | Barbero por id | — |
| `ListServicesHandler` | Servicios por barbero | `activeOnly` |
| `ListWorkingDaysHandler` | Horarios por barbero | ordenados por día/hora |
| `ListScheduleBlocksHandler` | Bloqueos por barbero | — |

### Infrastructure (`src/BarberManagement/Infrastructure/`)

| Archivo | Contenido |
|---|---|
| `Repository/MySqlBarberRepository.php` | SELECT/INSERT/UPDATE barbers + `hasFuturePendingAppointments` (cruza `appointments`) |
| `Repository/MySqlServiceRepository.php` | CRUD services |
| `Repository/MySqlWorkingDayRepository.php` | CRUD working_days + `overlaps()` |
| `Repository/MySqlScheduleBlockRepository.php` | CRUD schedule_blocks + `overlapsConfirmedAppointments` (cruza `appointments`) |
| `Http/Controller/AdminBarberController.php` | Panel admin: CRUD completo (ver rutas) |
| `Http/Controller/PublicBarberController.php` | Vista pública: barberos activos + catálogo |

> La autenticación de staff (antes `AuthController` aquí) se CONSOLIDÓ en el
> módulo Identity (`StaffAuthController`, módulo 04) — ya no vive en este
> contexto.

### Shared Kernel usado por este módulo

- `Shared/Infrastructure/Auth/StaffSession.php` — sesión de staff (login, rol, middleware `requireAuth`/`requireRole`)
- `Shared/Infrastructure/Auth/Csrf.php` — tokens CSRF (`Csrf::field()` en forms, `Csrf::verify()` en POST)
- `Shared/Infrastructure/Http/Flash.php` — mensajes flash éxito/error tras redirect
- `Shared/Infrastructure/Database/Connection.php` — PDO singleton
- `Shared/Infrastructure/Http/Router.php` — convierte `{id}` numéricos a int automáticamente

## Endpoints / rutas

### Público
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/barberos` | Lista de barberos activos con su catálogo (cliente) |

### Autenticación
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/panel/login` | Formulario de login |
| POST | `/panel/login` | Valida email+password contra `users` |
| POST | `/panel/logout` | Cierra sesión |

### Panel admin (todas exigen rol `admin`; middleware en `public/index.php`)
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/panel` | Dashboard |
| GET | `/panel/barberos` | Lista de barberos |
| POST | `/panel/barberos` | Crear barbero |
| GET | `/panel/barberos/{id}/editar` | Editar barbero (datos + servicios + horarios + bloqueos) |
| POST | `/panel/barberos/{id}/editar` | Guardar datos del barbero |
| POST | `/panel/barberos/{id}/desactivar` | Desactivar (regla #16) |
| POST | `/panel/barberos/{id}/activar` | Reactivar |
| POST | `/panel/barberos/{id}/servicios` | Crear servicio |
| POST | `/panel/barberos/{id}/servicios/{serviceId}/actualizar` | Editar servicio |
| POST | `/panel/barberos/{id}/servicios/{serviceId}/toggle` | Activar/desactivar servicio |
| POST | `/panel/barberos/{id}/horarios` | Crear día laboral |
| POST | `/panel/barberos/{id}/horarios/{dayId}/actualizar` | Editar día laboral |
| POST | `/panel/barberos/{id}/horarios/{dayId}/eliminar` | Eliminar día laboral |
| POST | `/panel/barberos/{id}/bloqueos` | Crear bloqueo (regla #15) |
| POST | `/panel/barberos/{id}/bloqueos/{blockId}/eliminar` | Eliminar bloqueo |

## Vistas

```
templates/admin/
├── login.php            <- Login (sin layout)
├── layout.php           <- Layout del panel (sidebar + flash + usuario)
├── dashboard.php        <- Resumen
└── barbers/
    ├── index.php        <- Lista + form nuevo barbero
    └── edit.php         <- Datos + secciones servicios/horarios/bloqueos

templates/client/barbers.php  <- Vista pública (layout base)
```

CSS del panel: `public/assets/css/panel.css`.

## Seguridad

- **CSRF** en todos los formularios POST (token en sesión, `hash_equals`).
- **Contraseñas** con `password_hash()`/`password_verify()` (bcrypt, cost 12 en seed).
- **Sesión** regenerada en login/logout (`session_regenerate_id`).
- **Panel protegido** por middleware en el front controller: cualquier `/panel/*`
  sin sesión redirige a `/panel/login`; las acciones de BarberManagement exigen
  rol `admin` (`StaffSession::requireRole('admin')`).
- **Escapado** de toda salida con `htmlspecialchars()` en las vistas.

## Notas de implementación y decisiones

1. **DTOs como argumentos tipados** en los handlers (sin clases Command
   separadas) — simplifica el MVP sin perder la separación de capas.
2. **Login de staff temporal en BarberManagement** — la tabla `users` y el
   login pertenecen a Identity; cuando se implemente (módulo 04) se moverá
   `AuthController` allí y `StaffSession` quedará como mecanismo compartido.
3. **Consultas inter-contexto** (`hasFuturePendingAppointments`,
   `overlapsConfirmedAppointments`) cruzan la tabla `appointments` directo
   desde Infrastructure — permitido por el doc §6.3 (consultas síncronas).
   Cuando exista Scheduling/Booking, se pueden delegar a su repositorio.
4. **Router**: los `{id}` de las rutas llegan como string; el Router los
   convierte a int automáticamente (regex `^\d+$`).
5. **No hay DELETE físico de barberos ni servicios** — solo `active=false`
   (regla #10 y conservación de historial). Sí hay DELETE de `working_days`
   y `schedule_blocks` (datos de configuración sin referencias históricas).
6. **Listado de bloqueos**: trae los 100 más recientes (ordenados por inicio
   desc) — sin paginación por ahora.

## Verificación realizada (script ad-hoc)

- Login correcto / incorrecto rechazado / logout efectivo.
- CRUD completo de barberos, servicios, horarios y bloqueos vía HTTP + BD.
- Horario partido permitido (2 filas mismo día) y solapamiento rechazado.
- Regla #15: bloqueo que cruza cita pending → rechazado (0 insertados).
- Regla #16: desactivar barbero con cita futura pending → rechazado (sigue activo).
- Permisos y sintaxis PHP limpios.

## Pendiente / integración futura

- Al implementar Scheduling/Booking: la vista pública consumirá la grilla de
  disponibilidad; las citas usarán `service_id` y snapshot del catálogo.
- Al implementar Identity: mover `AuthController` y la lógica de `users`.
- Al implementar Notification: eventos de dominio de Barber Management si
  hicieran falta (hoy ninguno es consumido por Notification).
