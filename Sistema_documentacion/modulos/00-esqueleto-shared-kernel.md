# Módulo 00 — Esqueleto del Proyecto + Shared Kernel

**Estado:** ✅ Implementado y verificado (todo el stack responde en Apache).

## Qué se construyó en esta fase

1. Estructura DDD completa de carpetas (según `barberia-requisitos-diseno6.md` §10).
2. Autoloader PSR-4 manual (`src/autoload.php`) — Composer no está instalado en
   la máquina; `composer.json` queda listo por si se instala.
3. Shared Kernel (`src/Shared/`).
4. Configuración de entorno (`.env` + `config/`).
5. Front controller + router + primeras vistas.
6. Migraciones SQL (schema + seed) y base de datos creada.
7. Servidor Apache con vhost `barberia.local` sirviendo con **PHP 8.4-FPM**
   (el módulo global de Apache es php7.3, reservado para proyectos legacy).

## Archivos del Shared Kernel

| Archivo | Responsabilidad |
|---|---|
| `src/Shared/Domain/DomainEvent.php` | Interfaz base de todos los eventos de dominio (`aggregateId()`, `occurredAt()`, `eventName()`) |
| `src/Shared/Infrastructure/EventBus/SimpleEventBus.php` | Bus síncrono: `subscribe(EventClass, callable)` + `publish(DomainEvent)`. Los listeners se registran en `public/index.php` |
| `src/Shared/Infrastructure/Database/Connection.php` | Singleton PDO (ERRMODE_EXCEPTION, FETCH_ASSOC, emulación OFF). Lee `config/database.php` |
| `src/Shared/Infrastructure/Http/Request.php` | Abstracción de la petición (`method()`, `path()`, `input()`, `all()`, `cookie()`) |
| `src/Shared/Infrastructure/Http/Response.php` | Respuesta (`html()`, `json()`, `redirect()`, `notFound()`, `error()`, `send()`) |
| `src/Shared/Infrastructure/Http/Router.php` | Router sin frameworks: rutas con `{param}`, handlers callable o `"Clase@metodo"` (PSR-4) |
| `src/Shared/Infrastructure/Http/ViewRenderer.php` | Renderizador ÚNICO de vistas: inyecta siempre `$usuario`, `$flash` y `$rutaActual`. TODOS los controladores deben usarlo (`ViewRenderer::render('admin/...', $data)`) — evita el bug de "variable indefinida en la vista" |
| `src/Shared/Infrastructure/Http/Flash.php` | Mensajes flash de una petición (éxito/error) |
| `src/Shared/Infrastructure/Auth/StaffSession.php` | Sesión de staff (admin/barbero) + middleware `requireAuth`/`requireRole` |
| `src/Shared/Infrastructure/Auth/CustomerSession.php` | Sesión de cliente registrado |
| `src/Shared/Infrastructure/Auth/Csrf.php` | Tokens CSRF para formularios POST (rotación al usarse) |
| `src/Shared/Infrastructure/Auth/Session.php` | Única forma de arrancar sesión (cookies httponly, samesite, secure si HTTPS) |
| `src/Shared/Infrastructure/Auth/LoginThrottle.php` | Límite de intentos fallidos de login staff (5 / 15 min, por IP+email; archivos en temp del servidor) |
| `src/Shared/Infrastructure/DependencyInjection/Container.php` | ServiceLocator: el bootstrap registra servicios compartidos (eventBus, repos, read models) |
| `src/Shared/Application/TransactionRunnerInterface.php` | Transacciones de aplicación (citas) |
| `src/Shared/Infrastructure/Database/PdoTransactionRunner.php` | Implementación PDO de transacciones |

> UI de marca y accesos: ver `../06-identidad-visual.md` y
> `../10-redisenio-ui-y-seguridad-accesos.md`. El throttle se usa en
> `StaffAuthController` (módulo Identity).

## Configuración y bootstrap

| Archivo | Qué hace |
|---|---|
| `src/autoload.php` | Registra autoloader PSR-4 `Barberia\` → `src/` |
| `.env` / `.env.example` | Variables de entorno (APP_DEBUG, DB_*) — `.env` NO se versiona |
| `config/database.php` | Lee `.env` y devuelve la config de BD para `Connection` |
| `config/routes.php` | Registra todas las rutas (callable que recibe el Router). Aquí se añaden las rutas de cada módulo |
| `public/index.php` | Front controller: autoload → debug → EventBus → rutas → dispatch → send |

## Rutas activas en esta fase

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/` | Home pública (vista `templates/client/home.php` con layout `templates/layout/base.php`) |
| GET | `/health` | Health check: autoload + config + conexión PDO + versión PHP |

## Migraciones aplicadas

| Script | Contenido |
|---|---|
| `migrations/001-schema.sql` | 10 tablas (barbers, services, working_days, schedule_blocks, customers, guest_customers, users, appointments, appointment_history, notifications) |
| `migrations/002-seed.sql` | Datos de ejemplo: 3 barberos, 9 servicios, 23 horarios, 1 cliente, 1 invitado, 2 usuarios staff |

### Nota técnica sobre el esquema

- **CHECK constraint de booker eliminada:** MariaDB no permite CHECK que
  referencie columnas FK nullable mixtas (error 1901). La exclusividad
  `customer_id XOR guest_customer_id` se valida en la capa de dominio
  (Value Object `Booker`) y en el repositorio al insertar.
- El CHECK `end_datetime > start_datetime` sí está activo en `appointments`.

## Servidor web

- Vhost: `/etc/apache2/sites-available/barberia.local.conf`
- DocumentRoot: `/var/www/html/barberia/public`
- PHP: `proxy_fcgi` → socket `/run/php/php8.4-fpm.sock` (PHP 8.4)
- `/etc/hosts`: `127.0.0.1 barberia.local`
- URL: http://barberia.local

### Comandos útiles

```bash
# Estado / reinicio del servicio web
sudo systemctl status apache2 php8.4-fpm

# Logs del vhost
sudo tail -f /var/log/apache2/barberia-error.log

# Verificación rápida del stack
curl -s http://barberia.local/health
```

## Credenciales seed (para probar)

| Rol | Email | Contraseña |
|---|---|---|
| Admin | admin@barberia.local | admin123 |
| Barbero | barbero1@barberia.local | barbero123 |
| Cliente | cliente@barberia.local | cliente123 |

## Siguiente paso

Implementar **Barber Management** (módulo 02): dominio (Barber, Service,
WorkingDay, ScheduleBlock), repositorios MySQL y CRUD del panel admin.
Ver `modulos/02-barber-management.md` (a crear al iniciar).
