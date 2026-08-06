# 07 — Seguridad: vulnerabilidades encontradas y corregidas

> **Fecha de la revisión y correcciones:** 2 de agosto de 2026
> **Alcance:** revisión completa de los 4 bounded contexts, Shared Kernel,
> plantillas, migraciones y assets. Se corrigieron **7 hallazgos críticos**,
> **11 importantes** y **más de 10 mejoras**, además de 2 arreglos al panel
> del barbero hechos después de la revisión.
>
> **Audiencia:** agentes de IA y desarrolladores junior. Cada hallazgo explica
> *qué estaba mal*, *por qué era peligroso*, *cómo se corrigió* y *qué patrón
> seguir* para no reintroducirlo.

---

## Índice

1. [Resumen ejecutivo](#1-resumen-ejecutivo)
2. [Vulnerabilidades críticas corregidas](#2-vulnerabilidades-críticas-corregidas)
3. [Hallazgos importantes corregidos](#3-hallazgos-importantes-corregidos)
4. [Mejoras aplicadas](#4-mejoras-aplicadas)
5. [Nueva infraestructura compartida (úsala en código nuevo)](#5-nueva-infraestructura-compartida)
6. [Panel del barbero: acceso y contador en vivo](#6-panel-del-barbero-acceso-y-contador-en-vivo)
7. [Checklist para código nuevo](#7-checklist-para-código-nuevo)
8. [Deuda técnica pendiente](#8-deuda-técnica-pendiente)
9. [Correcciones posteriores — 4 ago 2026](#9-correcciones-posteriores-4-ago-2026)

---

## 1. Resumen ejecutivo

| Severidad | Encontrados | Corregidos | Estado |
|---|---|---|---|
| Crítico | 7 | 7 | ✅ Todos |
| Importante | 11 | 11 | ✅ Todos |
| Mejora | 15 | 8 | ⚠️ Los refactors grandes quedan como deuda (ver §8) |
| Sugerencia | 13 | 7 | ⚠️ Parciales (ver §8) |

Verificación realizada: `php -l` sobre todos los archivos, smoke test de
dominio (13/13 casos) y ejecución de las consultas SQL corregidas contra la
base de datos real.

---

## 2. Vulnerabilidades críticas corregidas

### 2.1 Race condition: dos clientes podían reservar el mismo horario

**Qué estaba mal.** El flujo de crear cita era: (1) consultar conflictos,
(2) validar en memoria, (3) insertar — sin transacción ni bloqueo. Dos
peticiones simultáneas para el mismo slot pasaban ambas la validación del
paso 2 (ninguna veía la cita de la otra) e insertaban **dos citas solapadas**.

**Cómo se corrigió.** Se introdujo un patrón de *transacción + mutex por
barbero* que usan TODOS los command handlers de citas:

```php
$saved = $this->transaction->run(function () use (...) {
    // 1. Bloquear la fila del barbero: SELECT ... FOR UPDATE.
    //    Dos transacciones concurrentes se SERIALIZAN aquí: la segunda
    //    espera a que la primera haga commit, y entonces SÍ ve su cita
    //    al consultar conflictos → falla por solape. Además valida que
    //    el barbero exista y esté activo.
    $barberActive = $this->appointments->lockBarberAgenda($barberId);

    // 2. Validar invariantes y persistir cita + historial (misma transacción:
    //    o se guardan ambos o ninguno).
    $saved = $this->appointments->save($appointment);
    $this->history->append(...);

    return $saved;
});

// 3. Publicar eventos SOLO después del commit: nunca notificar sobre
//    un estado que podría revertirse.
foreach ($saved->pullEvents() as $event) {
    $this->eventBus->publish($event);
}
```

**Archivos:** los 6 handlers de `src/SchedulingBooking/Application/Command/`
(`CreateAppointmentHandler`, `RescheduleAppointmentHandler`,
`ReassignAppointmentHandler`, `CancelAppointmentHandler`,
`MarkCompletedHandler`, `MarkNoShowHandler`),
`MySqlAppointmentRepository::lockBarberAgenda()` (nuevo),
`Shared/Application/TransactionRunnerInterface.php` (nuevo),
`Shared/Infrastructure/Database/PdoTransactionRunner.php` (nuevo).

### 2.2 Operaciones sin transacción de base de datos

**Qué estaba mal.** Si el `save()` de la cita tenía éxito pero el
`history->append()` fallaba, quedaba una cita **sin rastro de auditoría**
(violando la regla #19). Los eventos se publicaban antes de saber si todo
se persistió.

**Cómo se corrigió.** Mismo patrón de §2.1: `save` + `history` van dentro de
la transacción; los eventos se publican después del commit.

### 2.3 Cookies de sesión sin protección

**Qué estaba mal.** Cinco clases distintas llamaban `session_start()` por su
cuenta, sin configurar nada. La cookie de sesión era legible desde JavaScript
(robo de sesión vía XSS), viajaba por HTTP plano y aceptaba ids de sesión
inventados por el cliente (fijación de sesión).

**Cómo se corrigió.** Nueva clase única
[`Shared/Infrastructure/Auth/Session.php`](../src/Shared/Infrastructure/Auth/Session.php):

```php
Session::start();   // ÚNICA forma permitida de arrancar sesión
```

Configura `httponly` (JS no puede leer la cookie), `samesite=Lax` (mitiga
CSRF), `secure` cuando hay HTTPS y `use_strict_mode` (rechaza ids no
generados por el servidor). `Csrf`, `Flash`, `StaffSession` y
`CustomerSession` ahora pasan por ella.

> **Regla para código nuevo:** NUNCA llames `session_start()` directamente.
> Usa `Session::start()`.

### 2.4 Path traversal en el renderizador de vistas

**Qué estaba mal.** `ViewRenderer::render($view, ...)` concatenaba `$view`
directo en un `include`. Un valor como `../../../../etc/passwd` habría
incluido archivos arbitrarios del sistema.

**Cómo se corrigió.** En [`ViewRenderer.php`](../src/Shared/Infrastructure/Http/ViewRenderer.php):
1. El nombre de vista debe cumplir `^[a-zA-Z0-9_-]+(/[a-zA-Z0-9_-]+)*$`
   (sin `..`, sin null bytes, sin rutas absolutas).
2. Se resuelve con `realpath()` y se verifica que el archivo final quede
   **dentro** de `templates/`.

### 2.5 Credenciales de demo visibles en el login

**Qué estaba mal.** `templates/admin/login.php` mostraba en pantalla
`Demo: admin@barberia.local / admin123`. En producción, cualquiera podía
entrar como administrador.

**Cómo se corrigió.** Se eliminó la línea y el placeholder con el email real.
Las credenciales de desarrollo viven SOLO en `migrations/002-seed.sql`
(y deben cambiarse antes de desplegar — ver §8).

### 2.6 Open redirect en el login del cliente

**Qué estaba mal.** El parámetro `next` del login solo verificaba que
empezara con `/`. Pero `//atacante.com` y `/\atacante.com` empiezan con `/`
y el navegador los interpreta como **URL externa** → phishing: la víctima
inicia sesión en el sitio real y termina en el sitio del atacante.

**Cómo se corrigió.** Doble defensa:
- `CustomerAuthController`: `next` debe cumplir `^/(?![/\\])` (una ruta
  interna real).
- [`Response::redirect()`](../src/Shared/Infrastructure/Http/Response.php)
  ahora sanea **toda** redirección de la app: elimina `\r\n` (inyección de
  cabeceras) y fuerza destino interno; cualquier URL externa colapsa a `/`.

### 2.7 SQL inválido en la verificación de horarios solapados

**Qué estaba mal.** En `MySqlWorkingDayRepository::overlaps()`, la cláusula
`AND id != ?` (excluir la propia fila al editar) se concatenaba **fuera**
del `EXISTS(...)`, generando SQL sintácticamente inválido:
`SELECT EXISTS(...) AND id != ?`. Editar un horario lanzaba error 500.

**Cómo se corrigió.** La exclusión se construye **dentro** del subquery del
`EXISTS`. Verificado ejecutando la consulta contra la BD real.

---

## 3. Hallazgos importantes corregidos

| # | Hallazgo | Corrección | Archivo clave |
|---|---|---|---|
| 3.1 | Token CSRF eterno (si se filtraba, servía para siempre) | El token se **invalida al usarse** (rotación); el siguiente formulario genera uno nuevo | `Shared/Infrastructure/Auth/Csrf.php` |
| 3.2 | API pública de disponibilidad exponía `appointmentId` y el servicio de citas ajenas | El endpoint elimina `appointmentId` y devuelve `motivo: "Ocupado"` genérico | `AvailabilityController.php` |
| 3.3 | Enumeración de códigos de reserva sin límite | Throttle por sesión: tras 20 códigos inexistentes responde `429`; además, un código inválido ya no lanza excepción sin capturar (antes → error 500) | `AppointmentController.php` |
| 3.4 | Comparación de teléfono literal al cancelar/reagendar (`+52 555...` ≠ `555...`) | Ambos lados se normalizan (misma regla que el VO `PhoneNumber`: sin espacios/guiones/paréntesis) y se comparan con `hash_equals` | `AppointmentController.php` |
| 3.5 | Se podía enviar un slot de 5 min para un servicio de 60 | Nueva invariante de dominio: la duración del slot debe coincidir EXACTAMENTE con la del `ServiceSnapshot` (crear, reagendar y reasignar) | `Domain/Appointment.php` |
| 3.6 | Un barbero podía cancelar citas (violando la invariante #4) | `CancelAppointmentHandler` solo acepta `performedByType` ∈ {`client`, `admin`} | `CancelAppointmentHandler.php` |
| 3.7 | El Router devolvía nombres de clases internas al cliente | Mensaje genérico al cliente; el detalle va a `error_log` | `Shared/Infrastructure/Http/Router.php` |
| 3.8 | Carrera en find-or-create de invitados (duplicados / PDOException) | El repositorio captura el error de clave duplicada (SQLSTATE 23000) y devuelve el registro existente | `MySqlGuestCustomerRepository.php` |
| 3.9 | Bug: `trim()` no afectaba la propiedad readonly de `ServiceSnapshot` | `$name` dejó de ser promoted property; se asigna DESPUÉS del trim y la validación | `ServiceSnapshot.php` |
| 3.10 | Bug: `TimeSlot::durationMinutes()` ignoraba los días (un bloqueo 22:00→06:00 reportaba duración errónea) | Cálculo por diferencia de timestamps | `TimeSlot.php` |
| 3.11 | Redirección abierta genérica en `Response::redirect()` | Cubierto por §2.6 (saneo central) | `Response.php` |

---

## 4. Mejoras aplicadas

- **Bus de eventos robusto** (`SimpleEventBus`): si un listener falla (ej. no
  se pudo guardar una notificación), se registra en `error_log` y los demás
  listeners **siguen ejecutándose**. Antes, una notificación caída abortaba
  la petición completa aunque la cita ya estaba guardada.
- **`EventBusInterface`** (`Shared/Domain`): los handlers dependen de la
  interfaz, no de la clase concreta. Permite cambiar a un bus asíncrono sin
  tocar los casos de uso.
- **`Notification` validada**: constructor privado; `create()` /
  `fromState()` como únicas vías; `type` y `status` se validan contra los
  valores permitidos.
- **Reasignación completa**: valida que el barbero destino exista, esté
  activo **y ofrezca el servicio** de la cita (regla #8); notifica al nuevo
  barbero Y al anterior (antes el anterior nunca se enteraba).
- **`ScheduleBlock` con fechas confiables**: normaliza al formato canónico
  `Y-m-d H:i:s` (acepta el `datetime-local` del formulario que enviaba
  `2026-08-02T14:30`) y rechaza valores que no son fechas.
- **Plantillas sin lógica de infraestructura**: `barber/agenda.php` ya no
  instancia repositorios; el controlador le pasa los datos.
- **UX**: el botón "Agendar" público enlaza a `/agendar?barbero=ID` (decía
  "próximamente"); confirmación (`confirm()`) antes de Completada/No-show;
  dashboard con el conteo real de citas de hoy y sin enlace fijo al barbero 1.
- **Rendimiento**: el contador de notificaciones de la sidebar se cachea por
  petición (una sola query aunque se renderice varias veces).

---

## 5. Nueva infraestructura compartida

Piezas creadas en esta revisión que **debes usar** al escribir código nuevo:

| Pieza | Ubicación | Para qué |
|---|---|---|
| `Session::start()` | `src/Shared/Infrastructure/Auth/Session.php` | Única forma de arrancar sesión (cookies endurecidas) |
| `LoginThrottle` | `src/Shared/Infrastructure/Auth/LoginThrottle.php` | Límite de intentos fallidos (staff): 5 / 15 min por IP+email |
| `TransactionRunnerInterface` | `src/Shared/Application/` | Los casos de uso agrupan escrituras en una transacción sin conocer PDO |
| `PdoTransactionRunner` | `src/Shared/Infrastructure/Database/` | Implementación MySQL; registrada en el contenedor como `db.transaction` |
| `EventBusInterface` | `src/Shared/Domain/` | Tipo que deben pedir los handlers en su constructor (no `SimpleEventBus`) |
| `lockBarberAgenda(int): ?bool` | `AppointmentRepositoryInterface` | Mutex por barbero dentro de una transacción; devuelve `null` (no existe), `false` (inactivo), `true` (ok) |

Registro en el contenedor (`public/index.php`):

```php
Container::set('db.transaction', new PdoTransactionRunner());
// Los controladores lo pasan a los handlers:
Container::get('db.transaction')
```

---

## 6. Panel del barbero: acceso y contador en vivo

### 6.1 Bug corregido: el barbero aterrizaba en un 403

Tras iniciar sesión, TODOS los usuarios eran redirigidos a `/panel`
(dashboard), pero esa ruta exige rol `admin` → el barbero recibía
`403 Acceso denegado` y parecía que "no tenía vista".

**Corrección** (`StaffAuthController`): redirección por rol —
`admin` → `/panel`, `barbero` → `/panel/barbero/agenda`. El enlace
"Dashboard" de la sidebar ahora solo se muestra al admin.

### 6.2 ¿Cómo se entera el barbero de una cita nueva?

Flujo completo (todo existente, ahora accesible):

```
Cliente agenda en /agendar
        │
        ▼
CreateAppointmentHandler  ──commit──►  publica AppointmentCreated
        │
        ▼
OnAppointmentCreated (listener) guarda una Notification:
"Nueva cita: Corte clásico el 05/08/2026 a las 10:00 (código ABC123XY)"
        │
        ▼
Panel del barbero:
  · Sidebar → badge rojo con el nº de no leídas (en cada página)
  · /panel/barbero/notificaciones → lista completa, marcar leídas
  · /panel/barbero/agenda → citas del día con Completada / No-show
```

### 6.3 Contador en TIEMPO REAL (SSE) con fallback a polling

Para que el barbero vea citas nuevas **sin recargar la página**, en tiempo
real (latencia ~2 s):

- **Stream SSE:** `GET /panel/barbero/notificaciones/stream`
  (`NotificationController::stream()`). Mantiene la conexión abierta ~25 s,
  revisa el contador cada 2 s y emite `data: {"count":N}` solo cuando cambia;
  al cerrarse, el `EventSource` del navegador reconecta solo. Detalles
  críticos de la implementación (leer antes de tocar ese método):
  - `session_write_close()` ANTES del bucle — PHP bloquea el archivo de
    sesión por petición; sin esa línea, el stream congelaría TODA la
    navegación del panel del mismo usuario.
  - No usa `ViewHelpers::unreadNotificationsCount()` (cachea por petición);
    re-ejecuta el prepared statement en cada ciclo.
  - Ventana de 25 s para no chocar con `max_execution_time` (30 s).
- **Fallback polling:** `GET /panel/barbero/notificaciones/contador` →
  `{"count": N}` cada 30 s, usado si el navegador no soporta `EventSource`
  o si el stream falla 5 veces seguidas (ej. sesión expirada) para no
  martillar el servidor.
- **Cliente:** `public/assets/js/panel-notifications.js` implementa ambas
  estrategias y actualiza el badge `#contador-notificaciones`. Solo se carga
  en `templates/admin/layout.php` cuando el rol es `barbero`.

**Verificado de punta a punta:** con el stream del barbero abierto, un
cliente agendó una cita real y el badge pasó de 1 → 2 en ~2 segundos.

Coste: cada barbero con el panel abierto mantiene 1 conexión (1 worker PHP)
con una query COUNT cada 2 s. Para una barbería (pocos barberos) es
despreciable; con decenas de paneles simultáneos habría que subir
`MaxRequestWorkers` de Apache o migrar a WebSockets.

> **Nota para desarrollo:** el servidor embebido (`php -S`) atiende UNA
> petición a la vez por defecto — el stream abierto bloquearía todo lo demás.
> Usa `PHP_CLI_SERVER_WORKERS=4 php -S ...` para probar en local.

### 6.4 Notificaciones externas: email y WhatsApp (opt-in)

Además del panel, el barbero puede recibir avisos por **email** y/o
**WhatsApp**. Apagados por defecto; se activan por `.env`. Arquitectura y
configuración completa en `modulos/03-notification.md` (sección "Canales
externos"). Principio de diseño: la notificación en BD es la fuente de
verdad; los canales externos son *best effort* — si fallan, se registra en
`error_log` y la operación del cliente no se ve afectada.

---

## 7. Checklist para código nuevo

Antes de mergear cualquier cambio, verifica:

- [ ] ¿Escrituras múltiples (cita + historial, etc.)? → envuélvelas en
      `$this->transaction->run(...)`.
- [ ] ¿Tocas la agenda de un barbero? → `lockBarberAgenda()` DENTRO de la
      transacción, antes de validar conflictos.
- [ ] ¿Publicas eventos de dominio? → SIEMPRE después del commit.
- [ ] ¿Handler nuevo? → pide `EventBusInterface` y
      `TransactionRunnerInterface` en el constructor, no clases concretas.
- [ ] ¿Necesitas sesión? → `Session::start()` (nunca `session_start()`).
- [ ] ¿Formulario POST? → `Csrf::field()` en la vista + `Csrf::verify()` en
      el controlador (recuerda: el token rota tras cada verificación).
- [ ] ¿Redirección con datos del usuario? → `Response::redirect()` ya sanea,
      pero valida el destino igualmente (patrón `^/(?![/\\])`).
- [ ] ¿Endpoint público JSON? → no expongas ids internos ni datos de otros
      usuarios (ver §3.2).
- [ ] ¿Comparas teléfonos? → normaliza ambos lados primero.
- [ ] ¿Comparas secretos (tokens, códigos)? → `hash_equals()`, nunca `===`.
- [ ] ¿Nueva vista? → nombre `carpeta/archivo` simple; `ViewRenderer` rechaza
      cualquier otra cosa.

---

## 8. Deuda técnica pendiente

Refactors identificados en la revisión que NO se aplicaron por ser cambios
amplios y arriesgados **sin una suite de tests** (el proyecto no tiene
ninguna — esa es la primera tarea recomendada):

1. **Tests**: montar PHPUnit y cubrir el dominio (Appointment, TimeSlot,
   AvailabilityCalculator) antes de cualquier refactor de los siguientes.
2. **Inyección de dependencias real**: sustituir el Service Locator estático
   (`Container::get()`) por constructor injection.
3. **Dividir `AdminBarberController`** (18 métodos, 4 entidades) en
   controladores cohesivos.
4. **Anti-corruption layer** entre bounded contexts (SchedulingBooking
   importa repositorios de BarberManagement directamente).
5. **Excepciones de dominio específicas** (`BarberNotFoundException`, etc.)
   para mapear respuestas HTTP 404/409/422 en lugar de `DomainException`
   genérica.
6. **`save()` incompletos** en Identity: `GuestCustomer::rename()` no
   persiste; `Customer`/`User` solo actualizan algunos campos.
7. **Zonas horarias**: mitigado parcialmente el 4 ago 2026 (ver §9.2 —
   `APP_TIMEZONE` alinea PHP con MySQL). Sigue pendiente el manejo real
   multi-zona (almacenar en UTC, convertir al mostrar).
8. **Paginación** en listados admin (hoy `LIMIT 200` fijo).
9. **Preservar datos de formularios** tras un error de validación.
10. **`eventId()` único en `DomainEvent`** (idempotencia/trazabilidad).
11. **Accesibilidad**: badges solo-color, faltan atributos ARIA.
12. **Antes de desplegar a producción:** cambiar las contraseñas del seed
    (`admin123` / `barbero123`), poner `APP_DEBUG=false` y servir por HTTPS
    (la cookie `secure` depende de ello).

---

## 9. Correcciones posteriores (4 ago 2026)

Bugs detectados en pruebas reales DESPUÉS de la revisión inicial.

### 9.1 Las notificaciones de reagendado/cancelación no decían QUÉ cita era

**Qué estaba mal.** La notificación de cita nueva incluía el código de
reserva ("...código DR66YF38"), pero las de **reagendado**, **cancelación**
y **reasignación** no — el barbero veía "Cita reagendada: 05/08 09:30 →
05/08 17:30" sin poder saber de cuál cita ni de qué cliente se trataba.

**Causa raíz.** Los eventos de dominio `AppointmentRescheduled`,
`AppointmentCancelled` y `AppointmentReassigned` no transportaban el
`bookingCode` (solo `AppointmentCreated` lo tenía).

**Cómo se corrigió.**
1. Los 3 eventos ahora reciben `bookingCode` en el constructor (último
   parámetro, con default `''` para no romper construcciones existentes)
   y exponen `bookingCode()`.
2. `Appointment.php` lo pasa al emitir cada evento (métodos `cancel()`,
   `reschedule()`, `reassign()`).
3. Todos los mensajes lo incluyen — tanto los del panel (listeners `On*`)
   como los de email/WhatsApp (`NotifyBarberExternally`):

| Evento | Mensaje resultante |
|---|---|
| Reagendada | `Cita reagendada: 06/08 a las 10:00 → 06/08 a las 11:30 (código 8ZSP6YAD)` |
| Cancelada | `Cita cancelada: 06/08/2026 a las 10:00 (código 8ZSP6YAD)` |
| Reasignada (barbero nuevo) | `Cita asignada a tu agenda: 06/08 10:00 (código 8ZSP6YAD)` |
| Reasignada (barbero anterior) | `La cita con código 8ZSP6YAD fue removida de tu agenda...` |

> **Regla para código nuevo:** si agregas un evento de dominio sobre citas,
> incluye SIEMPRE el `bookingCode` — es el identificador que entienden
> humanos (barberos y clientes), no el id interno.

**Verificado:** flujo real por la web (agendar + reagendar) → ambas
notificaciones en BD con el código.

### 9.2 Fechas imposibles: notificaciones "leídas antes de crearse"

**Qué estaba mal.** El panel mostraba cosas como
`2026-08-05 02:51:00 · leída 2026-08-04 20:51:48` — leída 6 horas ANTES de
existir.

**Causa raíz.** Dos relojes distintos: `created_at` lo genera PHP con
`date()` (PHP corría en **UTC**, su default sin configurar) y `read_at` lo
genera MySQL con `NOW()` (el servidor está en **America/El_Salvador**,
UTC-6). Este desfase afectaba TODO lo que PHP fecha: notificaciones,
historial, `created_at` de citas, y potencialmente la regla de anticipación
de 1 hora.

**Cómo se corrigió.** Nueva clave `APP_TIMEZONE` en `.env` (default
`America/El_Salvador`); el bootstrap (`public/index.php`) hace
`date_default_timezone_set()` con ella antes de todo. PHP y MySQL quedan en
el mismo reloj. **Verificado:** `created_at` de una notificación nueva
coincide al segundo con la hora local del servidor.

> Si el servidor se muda de país/región: cambiar `APP_TIMEZONE` en `.env`
> y verificar que MySQL (`@@system_time_zone`) coincida. Las filas antiguas
> creadas con el bug conservan sus fechas desfasadas (+6 h).

### 9.3 Enrutado roto bajo el servidor embebido de PHP

**Qué estaba mal.** Con `php -S` (servidor de desarrollo), `/panel/login`
se enrutaba al login de clientes y la mayoría de rutas daban 404. Bajo
Apache funcionaba bien, por lo que pasó desapercibido.

**Causa raíz.** `Request::path()` recortaba `dirname(SCRIPT_NAME)` de la
ruta; con router script, el servidor embebido pone en `SCRIPT_NAME` la
propia URL solicitada (no `/index.php`), y el recorte destruía la ruta.

**Cómo se corrigió.** El recorte solo se aplica cuando
`basename(SCRIPT_NAME) === 'index.php'` (es decir, cuando SCRIPT_NAME
apunta de verdad al front controller). Ahora el proyecto corre igual bajo
Apache y bajo `php -S` (recuerda `PHP_CLI_SERVER_WORKERS=4` si vas a probar
el SSE en local — ver §6.3).

---

### 9.4 Acceso del personal no anunciado + throttle de login (ago 2026)

**Qué estaba mal.** El portal de acceso unificado mostraba pestañas
Cliente | Personal en `/login`. Cualquier visitante veía la puerta del panel
(`/panel/login`) y se invitaba a probar fuerza bruta ahí.

**Cómo se corrigió.**
1. **Separación de UI:** `/login` solo es para clientes (sin pestaña ni enlace
   al panel). `/panel/login` mantiene la misma estética pero **no se enlaza**
   desde la web pública. El personal llega por URL directa.
2. **Throttle de intentos** (`LoginThrottle` en Shared): tras 5 fallos por
   combinación IP + email en 15 minutos, el login de staff se bloquea con
   mensaje genérico. El contador vive en archivos temporales del servidor
   (no en la cookie del atacante). Mensaje de fallo siempre genérico
   (“Credenciales incorrectas”) para no enumerar emails.

**Archivos:**  
`src/Shared/Infrastructure/Auth/LoginThrottle.php`,  
`src/Identity/Infrastructure/Http/Controller/StaffAuthController.php`,  
`templates/client/login.php`, `templates/admin/login.php`  
(se eliminó `templates/client/auth-portal.php`).

**Registro completo del rediseño y de esta decisión:**  
`Sistema_documentacion/10-redisenio-ui-y-seguridad-accesos.md`.

**Regla:** no volver a poner un enlace “Personal / Admin / Panel login” en
plantillas públicas (`base.php`, home, login cliente, registro).

---

## 10. Checklist de seguridad (complemento UI/accesos)

Antes de mergear cambios de auth o plantillas públicas:

- [ ] ¿Hay algún enlace nuevo a `/panel/login` en la web del cliente? → quitarlo.
- [ ] ¿Login staff sigue pasando por `LoginThrottle`?
- [ ] ¿Mensajes de error de staff son genéricos (sin “usuario no existe”)?
- [ ] ¿CSRF en todos los POST de auth?
- [ ] ¿`Session::start()` y no `session_start()` suelto?

---

*Documento vivo — si corriges una vulnerabilidad nueva o saldas un punto de
la deuda técnica, actualiza este archivo en el mismo commit.*
