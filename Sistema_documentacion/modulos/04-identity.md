# Módulo 04 — Identity (Clientes + Staff)

**Estado:** ✅ Implementado y verificado end-to-end (19/19 pruebas).

## Responsabilidad

Gestiona QUIÉN es quién en el sistema:
- **Customer**: cliente registrado con cuenta (teléfono/email únicos + contraseña).
- **GuestCustomer**: invitado identificado por teléfono (se busca/crea al agendar).
- **User**: staff interno (admin/barbero — regla #21).

Este módulo también **consolida los temporales** que vivían en otros contextos:
el login de staff (antes `AuthController` en BarberManagement) y la resolución
de invitados (antes `GuestCustomerService` en SchedulingBooking).

## Reglas de negocio aplicadas

| Regla | Cómo se implementa |
|---|---|
| #9 | Invitado: código corto + wa.me; se busca/crea por teléfono (sin duplicados) |
| #17 | Login de cliente con teléfono O email + contraseña (`findByPhoneOrEmail`) |
| #21 | Staff en tabla `users` separada, rol `admin`/`barbero`, `barber_id` solo si rol=barbero |

## Arquitectura del módulo

```
src/Identity/
├── Domain/
│   ├── Customer.php                  <- agregado (phone/email únicos, password hash)
│   ├── GuestCustomer.php             <- agregado (único por teléfono)
│   ├── User.php                      <- agregado staff (role, barber_id)
│   ├── ValueObject/
│   │   ├── EmailAddress.php          <- validación + minúsculas
│   │   ├── PhoneNumber.php           <- normaliza (quita espacios/guiones) + valida
│   │   └── Password.php              <- política ≥6 chars + hash bcrypt (fromPlain/fromHash/verify)
│   └── Repository/                   <- 3 interfaces
├── Application/Command/
│   ├── RegisterCustomerHandler.php   <- unicidad phone/email + hash
│   ├── LoginCustomerHandler.php      <- #17 (teléfono o email)
│   ├── LoginStaffHandler.php         <- users.active=1 + password_verify
│   └── FindOrCreateGuestHandler.php  <- busca por teléfono o crea (reemplaza GuestCustomerService)
└── Infrastructure/
    ├── Repository/ (MySqlCustomer, MySqlGuestCustomer, MySqlUser)
    └── Http/Controller/
        ├── CustomerAuthController.php <- registro/login/logout/mi-cuenta
        └── StaffAuthController.php    <- CONSOLIDADO (antes en BarberManagement)
```

### Sesión de cliente (Shared)

`src/Shared/Infrastructure/Auth/CustomerSession.php` — análoga a StaffSession:
`login/logout/user/isLoggedIn/requireAuth`, datos en `$_SESSION['customer']`
(id, name, phone, email).

## Endpoints / rutas

### Cliente
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/registro` | Formulario de registro |
| POST | `/registro` | Crear cuenta (nombre, teléfono, email, contraseña ≥6) |
| GET | `/login` | Formulario (teléfono o email + contraseña) |
| POST | `/login` | Validar e iniciar sesión (soporta `?next=` para volver) |
| POST | `/logout` | Cerrar sesión |
| GET | `/mi-cuenta` | Perfil + próximas citas + historial (historia #10) — exige login |

### Staff (consolidado aquí)
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/panel/login` | Formulario de staff — **no se enlaza desde la web pública** |
| POST | `/panel/login` | Email + contraseña contra `users` + throttle (5 fallos / 15 min) |
| POST | `/panel/logout` | Cerrar sesión |

> Seguridad: el login de clientes (`/login`) no muestra ni enlaza el acceso del
> personal. El personal usa la URL directa (favoritos). Ver `07-seguridad` §9.4.

## Integración con el agendamiento (Scheduling/Booking)

`AppointmentController::create()` decidía el booker según la sesión:

```php
$customer = CustomerSession::user();
if ($customer !== null) {
    $booker = Booker::customer((int) $customer['id']);   // cuenta registrada
} else {
    $guest = (new FindOrCreateGuestHandler(Container::get('identity.guests')))($nombre, $phone);
    $booker = Booker::guest($guest['id']);                // invitado (regla #9)
}
```

- **Cancelar/reagendar**: si el cliente logueado es el dueño
  (`customer_id` de la cita == sesión), NO se pide teléfono; si es invitado,
  se exige el teléfono de la reserva (invariante #4).
- **Mi cuenta** (`/mi-cuenta`) usa `AppointmentReadModel::getByCustomer()`.

## Vistas

```
templates/client/
├── register.php   <- registro (cáscara auth de marca El Patrón)
├── login.php      <- SOLO login de cliente (sin pestaña ni enlace a staff)
└── account.php    <- perfil + próximas citas + historial + cerrar sesión

templates/admin/
└── login.php      <- SOLO login de staff (misma estética; NO enlazado en web pública)

templates/layout/
└── base.php       <- cabecera con logo El Patrón + nav pública
```

Documentación de marca y accesos: `../06-identidad-visual.md`,
`../10-redisenio-ui-y-seguridad-accesos.md`.

`templates/layout/base.php` muestra en la cabecera según las sesiones activas:
- Cliente logueado → "Mi cuenta (nombre)" (en vez de Entrar/Registrarse).
- **Staff logueado (admin o barbero) → enlace "Panel"** — solo si ya hay
  sesión de staff (no es un enlace al login del personal).
- Sin sesión → Entrar (`/login`) / Registrarse. **Nunca** `/panel/login`.

> NOTA de navegación: el dashboard admin puede enlazar a la vista pública
> en la MISMA pestaña; el regreso al panel es vía el enlace "Panel" del header
> **cuando ya estás autenticado como staff**.

## Seguridad

- Contraseñas SOLO como hash bcrypt (`password_hash`, cost por defecto).
- Unicidad de phone/email validada en el caso de uso ANTES del INSERT
  (además de los UNIQUE de la BD).
- CSRF en todos los POST.
- `CustomerSession::requireAuth()` protege `/mi-cuenta`; el staff sigue
  protegido por el middleware de `/panel` + `StaffSession::requireRole`.
- **Acceso staff no anunciado:** la web pública no enlaza `/panel/login`.
- **Throttle staff:** `LoginThrottle` (Shared) — 5 fallos por IP+email en
  15 minutos bloquean nuevos intentos. Mensaje de fallo siempre genérico
  (“Credenciales incorrectas”). Ver `../07-seguridad-correcciones.md` §9.4.
- Open redirect en `next` del login cliente: solo rutas internas
  (`^/(?![/\\])`).

## Temporales ELIMINADOS (consolidación)

| Archivo eliminado | Reemplazado por |
|---|---|
| `src/BarberManagement/Infrastructure/Http/Controller/AuthController.php` | `Identity\...\StaffAuthController` (rutas actualizadas) |
| `src/SchedulingBooking/Infrastructure/Service/GuestCustomerService.php` | `Identity\...\FindOrCreateGuestHandler` |

## Pitfalls resueltos durante la verificación (esta fase)

1. **Variable `PASS` colisionaba en el script de verificación** con la
   contraseña (contador vs. contraseña) — bug del script, no del código.
2. **`bookingForm` no mostraba el flash de error**: `Flash::pull()` no se
   llamaba, así que los errores de agendamiento quedaban invisibles (dificultó
   el diagnóstico). Fix: añadir `$flash = Flash::pull()` en `bookingForm`.
3. **Resto del handler de creación con el booker viejo**: al introducir el
   flujo customer/guest, la llamada a `CreateAppointmentHandler` seguía con
   `Booker::guest($guest['id'])` en vez de `$booker` — TypeError latente que
   solo explotaba con cliente logueado. Fix: pasar `$booker`.

## Verificación realizada (script ad-hoc, 19/19)

- Registro → 302 /mi-cuenta; customer con hash bcrypt; mi-cuenta 200.
- Email duplicado y teléfono duplicado → rechazados.
- Login con email OK, con teléfono OK, password incorrecta rechazada.
- Logout → /mi-cuenta redirige.
- Agendar logueado → cita con `customer_id` (guest NULL) + notificación.
- Mi cuenta lista la cita; cancelar logueado SIN teléfono OK.
- Invitado: se crea, se reutiliza por teléfono (sin duplicados), teléfono
  malo no cancela.
- Staff login OK desde el nuevo StaffAuthController (Identity).
- Limpieza total.

## Pendiente

- Nada bloqueante en Identity.
- Opcional (documentado en doc 10): URL de staff configurable en `.env`,
  throttle también en login de cliente, 2FA para admin.

## Referencias

- Marca y accesos: `../06-identidad-visual.md`, `../10-redisenio-ui-y-seguridad-accesos.md`
- Throttle y hallazgo: `../07-seguridad-correcciones.md` §9.4
- Arranque y seed: `../04-como-arrancar.md`
