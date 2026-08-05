# Módulo 03 — Notification

**Estado:** ✅ Implementado (parte reactiva + panel del barbero), verificado end-to-end.

## Responsabilidad

Notifica al barbero, **solo dentro del sistema** (regla #3), los eventos de su
agenda. Es un contexto **reactivo**: escucha los eventos de dominio publicados
por Scheduling/Booking y crea registros en `notifications` — no conoce cómo ni
quién crea las citas.

## Reglas de negocio aplicadas

| Regla | Cómo se implementa |
|---|---|
| #3 | Notificaciones solo en el panel interno (sin WhatsApp/email/push) |
| §6.2 | AppointmentCreated/Cancelled/Rescheduled/Reassigned → notificación; Completed/NoShow → solo historial (sin notificación) |

## Arquitectura del módulo

```
src/Notification/
├── Domain/
│   ├── Notification.php               <- entidad (status unread|read, readAt)
│   └── Repository/NotificationRepositoryInterface.php
├── Application/
│   ├── EventListener/                 <- PARTE REACTIVA (4 listeners + externo)
│   │   ├── OnAppointmentCreated.php        → "Nueva cita: {servicio} el {fecha} a las {hora} (código {bookingCode})"
│   │   ├── OnAppointmentCancelled.php      → "Cita cancelada: {fecha} a las {hora} (código {bookingCode})"
│   │   ├── OnAppointmentRescheduled.php    → "Cita reagendada: {antes} → {después} (código {bookingCode})"
│   │   └── OnAppointmentReassigned.php     → al NUEVO barbero Y al anterior, ambos con el código
│   ├── Command/MarkAsReadHandler.php  <- marcar una como leída (solo suyas)
│   ├── Command/MarkAllAsReadHandler.php <- marcar todas las del barbero
│   └── Query/ListNotificationsHandler.php <- unread + recent + unreadCount
└── Infrastructure/
    ├── Repository/MySqlNotificationRepository.php  <- CRUD + markAsRead + markAllAsRead
    └── Http/Controller/NotificationController.php  <- panel del barbero
```

> **Regla (desde 4 ago 2026):** TODOS los mensajes de notificación incluyen
> el `bookingCode` — es el identificador que entienden barberos y clientes.
> Los eventos `AppointmentCancelled/Rescheduled/Reassigned` lo transportan
> como último parámetro del constructor. Si agregas un evento nuevo sobre
> citas, inclúyelo también. Detalle de esta corrección (y del arreglo de
> zona horaria `APP_TIMEZONE`) en `07-seguridad-correcciones.md` §9.

## Cómo se suscriben los listeners (bootstrap)

En `public/index.php` (bootstrap) se crea el `MySqlNotificationRepository` y se
suscriben los 4 listeners al `SimpleEventBus`. **Importante:** todos los
controladores obtienen ese MISMO bus vía `Container::get('eventBus')` — si un
handler publicara en un bus distinto, las notificaciones no se crearían.

```php
$notificationRepo = new MySqlNotificationRepository();
$eventBus->subscribe(AppointmentCreated::class, new OnAppointmentCreated($notificationRepo));
$eventBus->subscribe(AppointmentCancelled::class, new OnAppointmentCancelled($notificationRepo));
$eventBus->subscribe(AppointmentRescheduled::class, new OnAppointmentRescheduled($notificationRepo));
$eventBus->subscribe(AppointmentReassigned::class, new OnAppointmentReassigned($notificationRepo));
```

## Endpoints / rutas (panel del barbero — rol barbero)

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/panel/barbero/notificaciones` | No leídas destacadas + recientes + botón "marcar todas" |
| GET | `/panel/barbero/notificaciones/stream` | SSE: empuja `data: {"count":N}` en tiempo real (~2 s) al badge de la sidebar |
| GET | `/panel/barbero/notificaciones/contador` | JSON `{"count": N}` — fallback de polling (30 s) si SSE no está disponible |
| POST | `/panel/barbero/notificaciones/{id}/leida` | Marcar una como leída (solo las suyas) |
| POST | `/panel/barbero/notificaciones/leidas-todas` | Marcar todas como leídas |

## Vistas y UI

- `templates/barber/notifications.php` — lista (no leídas con borde dorado, leídas atenuadas).
- `templates/admin/layout.php` — sidebar del barbero con enlace "Notificaciones"
  y **contador de no leídas** (`ViewHelpers::unreadNotificationsCount` en
  `src/Shared/Infrastructure/Http/ViewHelpers.php` — consulta de lectura
  puntual para UI; no sustituye casos de uso).
- CSS: `public/assets/css/panel.css` (`.notif`, `.badge-contador`).
- **Contador en tiempo real** (agregado 2 ago 2026):
  `public/assets/js/panel-notifications.js` actualiza el badge
  `#contador-notificaciones` sin recargar: primero intenta SSE
  (`/panel/barbero/notificaciones/stream`, latencia ~2 s, reconexión
  automática) y si falla repetidamente o no hay `EventSource`, cae a polling
  cada 30 s (`/contador`). El script solo se carga en el layout cuando el
  rol es `barbero`. Detalles de implementación del stream (lock de sesión,
  ventana de 25 s) en `Sistema_documentacion/07-seguridad-correcciones.md` §6.3.

## Canales externos: email y WhatsApp (agregado 2 ago 2026)

> **¿Quieres ACTIVARLOS?** La guía completa paso a paso (instalación del
> MTA, trámite con Meta, verificación y solución de problemas) está en
> `Sistema_documentacion/08-activar-canales-externos.md`. Esta sección solo
> describe la arquitectura.

Además de la notificación en BD (que SIEMPRE se guarda y es la fuente de
verdad), el sistema puede avisar al barbero por canales externos. La regla #3
original ("solo dentro del sistema") se amplía: los canales externos son un
COMPLEMENTO opt-in, nunca un reemplazo.

### Arquitectura

```
Evento de dominio (AppointmentCreated/Cancelled/Rescheduled/Reassigned)
   │
   ├─► Listener On*                → guarda Notification en BD  (siempre)
   └─► Listener NotifyBarberExternally → ExternalNotifier       (solo si hay
            │                                                    canales en .env)
            ▼
       ExternalNotifier (Application/Service)
            │  busca el Barber (email/teléfono) y recorre los canales
            ▼
       NotificationChannelInterface (Domain/Channel — puerto)
            ├─ EmailChannel     (Infrastructure/Channel — mail() + MTA)
            └─ WhatsAppChannel  (Infrastructure/Channel — Meta Cloud API)
```

- Los canales NUNCA lanzan por fallos de entrega: registran en `error_log`
  y devuelven `false`. Un canal caído no afecta a los demás ni al cliente.
- El listener externo solo se suscribe en `public/index.php` si hay al menos
  un canal habilitado (cero costo cuando está apagado).
- `Recipient` (DTO) evita que Notification dependa de la entidad Barber.

### Configuración (.env)

```ini
; Email — requiere MTA en el servidor (postfix/sendmail/msmtp)
NOTIFY_EMAIL_ENABLED=true
NOTIFY_EMAIL_FROM="Sistema Barbería <no-reply@barberia.local>"

; WhatsApp — API oficial de Meta (Business Cloud API)
NOTIFY_WHATSAPP_ENABLED=true
WHATSAPP_TOKEN=EAAG...
WHATSAPP_PHONE_ID=123456789012345
```

**Email:** el servidor debe tener un MTA (`apt install postfix` o msmtp
apuntando a un SMTP real) y el barbero debe tener email registrado. Si
`mail()` falla se registra en `error_log`.

**WhatsApp — pasos previos obligatorios:**
1. Cuenta Meta Business verificada (business.facebook.com).
2. App en developers.facebook.com con el producto "WhatsApp".
3. Número registrado → copiar su `PHONE_NUMBER_ID` (no es el número).
4. Token permanente de System User con permiso `whatsapp_business_messaging`.
5. ⚠️ **Ventana de 24 h de Meta:** un mensaje de texto libre solo llega si el
   barbero escribió al número del sistema en las últimas 24 h. Para avisos
   fuera de ventana hay que registrar una PLANTILLA aprobada y adaptar el
   payload en `WhatsAppChannel` a `type=template`. El teléfono del barbero
   debe incluir código de país.

### Verificación realizada

- Canal falso inyectado en `ExternalNotifier`: entrega 1 mensaje por evento
  de creación, y 2 en reasignación (nuevo barbero + anterior); barbero
  inexistente no rompe.
- SSE probado de punta a punta: cliente agendó una cita real con el stream
  del barbero abierto → el badge pasó de 1 a 2 en ~2 segundos.

## Seguridad

- Solo rol `barbero` (el controlador valida `role` y `barber_id`).
- `MarkAsReadHandler` verifica que la notificación pertenezca al barbero
  (`barberId` coincide).
- CSRF en los POST.

## Verificación realizada (script ad-hoc)

- Barbero ve notificaciones (200); sin sesión redirige (302).
- Crear cita → notificación `new_appointment` no leída → panel muestra
  "Sin leer (1)" (contador).
- Marcar una → `status=read` con `read_at` seteado.
- Crear más citas → "marcar todas" → 0 no leídas.
- Reasignar cita → notificación `appointment_reassigned` al NUEVO barbero.
- Limpieza total.

## Nota para el próximo agente

Los eventos `AppointmentCompleted` y `AppointmentNoShow` NO tienen listener
(doc §6.2: "solo historial, sin notificación") — no agregar listeners para
ellos sin revisar el documento de requisitos.

## Pitfalls resueltos durante la verificación (esta fase)

1. **`Appointment::reassign()` no cambiaba `barberId`** (campo readonly): el
   evento/historial decían el nuevo barbero pero la BD seguía con el anterior.
   Fix: `barberId` mutable y asignado en `reassign()` con
   `$previousBarberId` capturado antes.
2. **`AppointmentContextService::conflictsFor()` devolvía `Appointment[]`**
   pero el agregado espera `TimeSlot[]` (TypeError latente que SOLO explota
   cuando hay conflictos reales). Fix: `array_map(fn ($a) => $a->timeSlot(), ...)`.
3. **Ruta del layout en vistas de `admin/appointments/`**: `__DIR__ . '/../../layout.php'`
   apuntaba a `templates/layout.php` (no existe); debe ser `../layout.php`
   (el layout está en `templates/admin/`). El fallo rompía las páginas en
   silencio (warning de include) y ocultaba los flash de error.

---

# Adición: Reasignación de citas (admin) — reglas #15/#16

Parte del módulo 01 (Scheduling/Booking), endpoint añadido en esta fase:

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/panel/admin/citas` | Todas las citas (filtros por estado y fecha) |
| GET | `/panel/admin/citas/{id}/reasignar` | Form: barbero destino + grilla de su disponibilidad |
| POST | `/panel/admin/citas/{id}/reasignar` | Ejecuta `ReassignAppointmentHandler` |

- Controlador: `SchedulingBooking/Infrastructure/Http/Controller/AdminAppointmentsController.php`.
- Vistas: `templates/admin/appointments/index.php` y `reassign.php`.
- Read model ampliado: `getById()` y `getAll(?status, ?date)`.
- La reasignación mantiene el horario salvo que se elija uno nuevo (se valida
  contra la agenda del barbero de destino: horario laboral, bloqueos, solapes).
- Registra `AppointmentHistory` (action=reassigned) y publica
  `AppointmentReassigned` → notificación al nuevo barbero.
- Útil para resolver bloqueos (regla #15) y desactivar barberos (regla #16).
