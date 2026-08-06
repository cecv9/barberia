# 04 — Cómo Arrancar el Proyecto

Guía VERIFICADA para levantar el sistema en esta máquina
(Debian 13 trixie, XFCE). El proyecto YA está instalado y funcionando;
esta guía documenta el estado real y cómo recuperarlo si algo cambia.

## Estado actual (verificado)

| Componente | Estado | Detalle |
|---|---|---|
| PHP | ✅ 8.4.24 (CLI + FPM) y 7.3 | pdo_mysql/mysqli activos en ambos |
| MariaDB | ✅ 11.8.6 | user root, pass `cecv`, host localhost, **servicio activo** |
| Apache | ✅ activo | vhost `barberia.local` con PHP 8.4-FPM |
| Composer | ❌ NO instalado | se usa autoloader PSR-4 manual (`src/autoload.php`) |
| BD `barberia` | ✅ creada con 10 tablas + seed | utf8mb4, InnoDB |

## Acceso

```
URL pública:  http://barberia.local
Login cliente: http://barberia.local/login          (visible en la web)
Login staff:   http://barberia.local/panel/login    (NO está enlazado en menús públicos;
                                                    el personal lo usa por favoritos / se lo da el dueño)
Código:        /var/www/html/barberia/   (DocumentRoot: .../public)
Logs:          /var/log/apache2/barberia-error.log y barberia-access.log
Logo:          /assets/img/logo-el-patron.png
```

> **Seguridad de accesos:** el login de admin/barbero no se anuncia en la
> landing ni en “Entrar”. Detalle en `10-redisenio-ui-y-seguridad-accesos.md`
> y `07-seguridad-correcciones.md` §9.4. Tras 5 intentos fallidos de staff
> (misma IP + email) en 15 minutos, el login se bloquea temporalmente.

## Cómo se sirve PHP (importante)

- El módulo global de Apache es **php7.3** (reservado para los proyectos legacy
  como salud360mf). No lo cambies.
- `barberia.local` sirve PHP con **php8.4-fpm** vía `proxy_fcgi`:
  `SetHandler "proxy:unix:/run/php/php8.4-fpm.sock|fcgi://localhost"` en el vhost.
- El código de este proyecto usa sintaxis PHP 8 (readonly, str_starts_with...),
  no funciona con php7.3.

## Servicios a tener activos

```bash
sudo systemctl start mariadb apache2 php8.4-fpm
```

## Base de datos

BD: `barberia` (root/cecv). Migraciones idempotentes en `migrations/`:

```bash
# Recrear esquema + datos de ejemplo (borra todo y reinserta):
mariadb -u root -pcecv barberia < /var/www/html/barberia/migrations/001-schema.sql
mariadb -u root -pcecv barberia < /var/www/html/barberia/migrations/002-seed.sql
```

> Nota: el cliente `mariadb` funciona sin sudo (root/cecv).
> OJO: las migraciones hacen DROP TABLE, solo ejecutarlas si se quiere reiniciar.

## Permisos

Apache/FPM corre como `www-data`. Los archivos del proyecto deben ser legibles:

```bash
sudo chmod -R a+rX /var/www/html/barberia
```

(Se aplicó tras el arranque inicial; si creas archivos nuevos con la herramienta
de escritura, recuerda reaplicarlo para que www-data los lea.)

## Configuración de entorno

`.env` ya existe (copia de `.env.example`) con las credenciales locales.
No se versiona. Si cambias credenciales de BD, edítalo y recarga.

## Comandos útiles durante el desarrollo

```bash
# Verificación rápida del stack (autoload + config + PDO + MariaDB):
curl -s http://barberia.local/health

# Servir sin Apache (solo pruebas rápidas, usa el PHP CLI 8.4):
cd /var/www/html/barberia/public && php -S localhost:8080

# Logs:
sudo tail -f /var/log/apache2/barberia-error.log

# Sintaxis de todos los PHP:
find /var/www/html/barberia -name '*.php' -exec php -l {} \;
```

## Credenciales seed

| Rol | Email | Contraseña | Dónde iniciar sesión |
|---|---|---|---|
| Admin | admin@barberia.local | admin123 | `http://barberia.local/panel/login` |
| Barbero | barbero1@barberia.local | barbero123 | `http://barberia.local/panel/login` |
| Cliente | cliente@barberia.local | cliente123 | `http://barberia.local/login` |

> En producción: rotar estas contraseñas (doc 09). No mostrarlas en ninguna plantilla.

## Si algo no funciona

1. `curl -s http://barberia.local/health` → si `"db":"error:..."`, revisa
   MariaDB (`sudo systemctl status mariadb`).
2. HTTP 403 → permisos: `sudo chmod -R a+rX /var/www/html/barberia`.
3. 404 de Apache (no de la app) → comprueba `FallbackResource /index.php` en el vhost
   y que el sitio esté habilitado: `sudo a2ensite barberia.local && sudo systemctl reload apache2`.
4. Error de PHP-FPM → `sudo tail -f /var/log/apache2/barberia-error.log`.

## Estructura de migraciones

```
migrations/
├── 001-schema.sql   <- 10 tablas (idempotente)
└── 002-seed.sql     <- datos de ejemplo (admin, barbero, servicios, horarios)
```
