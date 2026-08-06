# 09 — Checklist de producción (endurecimiento antes de salir en vivo)

> **Propósito:** dejar el sistema listo para atender clientes reales. Reúne
> lo que YA se dejó hecho o preparado (4 ago 2026) y los pasos que TÚ debes
> ejecutar en el servidor de producción (requieren `sudo`, dominio o
> credenciales reales que no se pueden automatizar desde aquí).
>
> **Audiencia:** agente de IA o desarrollador junior que hará el despliegue.
> **Estado del código:** funcionalmente completo y seguro a nivel de lógica
> (ver `07-seguridad-correcciones.md`). Este documento cubre el
> "endurecimiento de despliegue", que es distinto de la seguridad del código.

---

## Resumen: semáforo de producción

| # | Bloqueador | Estado | Quién lo termina |
|---|---|---|---|
| 1 | `.gitignore` inexistente | ✅ **Resuelto** | — |
| 2 | `.env` versionado (con contraseña) | ⚠️ **Desrastreado**, pero el secreto sigue en el historial de GitHub | Tú: cambiar la contraseña (§2) |
| 3 | `APP_DEBUG=true` en producción | ✅ **Preparado** (plantilla + errores seguros) | Tú: usar `.env.production.example` (§3) |
| 4 | Contraseñas del seed públicas | ✅ **Herramienta lista** | Tú: rotar con el script (§4) |
| 5 | Sin HTTPS | ✅ **Plantilla lista** | Tú: certbot + vhost (§5) |
| — | Sin tests automatizados | ⛔ **Pendiente** (deuda) | Recomendado antes de escalar (§6) |

---

## 1. `.gitignore` — RESUELTO ✅

Se creó `/.gitignore` que excluye: `.env` y variantes, `*.pem`/`*.key`,
`/vendor/`, `*.log`, carpetas de editores y `.claude/settings.local.json`.
Las plantillas (`.env.example`, `.env.production.example`) SÍ se versionan
porque no contienen secretos.

**No hay nada que hacer aquí**, salvo confirmar que futuros archivos
sensibles caigan bajo alguna regla.

---

## 2. El `.env` y el secreto ya expuesto — ACCIÓN REQUERIDA ⚠️

### Lo que se hizo
- `git rm --cached .env` → git **deja de rastrear** el archivo (el archivo
  local sigue intacto). Lo mismo con `.claude/settings.local.json`.
- El `.env.example` ya no lleva la contraseña real de desarrollo, ahora dice
  `CAMBIA_ESTO`.

### El problema que NO se puede deshacer desde el código
La contraseña de la BD de desarrollo **ya está en el historial de git y en
GitHub** (commit inicial del repo). Sacar el archivo
del tracking **no borra el pasado**. Trata esa contraseña como comprometida.

### Lo que TÚ debes hacer

**a) Confirmar y commitear el desrastreo** (los cambios están preparados,
falta confirmarlos):

```bash
cd /var/www/html/barberia
git add .gitignore .env.example .env.production.example
git status   # revisa: .env y settings.local.json deben aparecer como "deleted" (solo del índice)
git commit -m "seguridad: dejar de versionar .env y añadir .gitignore"
git push
```

> Tras esto, `git ls-files | grep .env` NO debe listar `.env` (solo los
> `.example`). El archivo `.env` sigue en tu disco y la app funciona igual.

**b) Cambiar la contraseña de la base de datos** (la vieja está expuesta):

```sql
-- Como root de MySQL:
ALTER USER 'root'@'localhost' IDENTIFIED BY 'UNA_CONTRASENA_NUEVA_FUERTE';
```
Luego actualiza `DB_PASS` en tu `.env` local con la nueva.

**c) (Recomendado) No usar root para la app.** Crea un usuario con permisos
mínimos, solo sobre la base `barberia`:

```sql
CREATE USER 'barberia_app'@'localhost' IDENTIFIED BY 'OTRA_CONTRASENA_FUERTE';
GRANT SELECT, INSERT, UPDATE, DELETE ON barberia.* TO 'barberia_app'@'localhost';
FLUSH PRIVILEGES;
```
Y en `.env`: `DB_USER=barberia_app` + `DB_PASS=...`.

**d) (Opcional avanzado) Purgar el secreto del historial de GitHub.** Si el
repo es privado y solo tú tienes acceso, con cambiar la contraseña (paso b)
basta. Si el repo es público o compartido y quieres borrar el rastro:
usa `git filter-repo` o BFG Repo-Cleaner para reescribir el historial, luego
`git push --force`. Es una operación delicada (reescribe hashes); solo hazla
si entiendes las implicaciones para otros clones.

---

## 3. Modo producción (APP_DEBUG=false) — PREPARADO ✅

### Lo que se hizo
- Se creó **`.env.production.example`**: plantilla con `APP_ENV=production`,
  `APP_DEBUG=false`, usuario de BD dedicado y notificaciones apagadas.
- Se endureció el manejo de errores en `public/index.php`:
  - **Todo error 500 ahora se registra siempre** en el log del servidor
    (antes, en producción, un fallo era invisible para quien mantiene).
  - En producción se muestra una **página HTML amable** ("Ocurrió un error
    inesperado…") en vez del JSON crudo o la traza. **Verificado**: no
    filtra el mensaje interno de la excepción al cliente.
  - En desarrollo (`APP_DEBUG=true`) se mantiene la traza completa para
    depurar.

### Lo que TÚ debes hacer
En el servidor de producción, tu `.env` debe basarse en la plantilla:

```bash
cp .env.production.example .env
# edita .env: dominio, DB_USER/DB_PASS reales, APP_TIMEZONE
```

Verifica que quedó en modo producción:
```bash
php -r '$e=parse_ini_file(".env"); echo $e["APP_DEBUG"]==="false" ? "OK produccion\n" : "OJO: debug activo\n";'
```

> Por qué importa: con `APP_DEBUG=true`, un error muestra rutas del servidor,
> nombres de clases y líneas de código a cualquier visitante.

---

## 4. Contraseñas del seed — HERRAMIENTA LISTA ✅

Las cuentas demo (`admin123`, `barbero123`, `cliente123`) son públicas
(están en `002-seed.sql` y en git).

### Lo que se hizo
- **`bin/generar-hash-password.php`**: genera el hash bcrypt (cost 12,
  compatible con el `password_verify` del login). Verificado.
- **`migrations/003-rotar-credenciales.sql.example`**: plantilla con los
  `UPDATE` listos para pegar los hashes nuevos.

### Lo que TÚ debes hacer

```bash
# 1. Genera un hash por cada cuenta (con contraseñas NUEVAS y fuertes):
php bin/generar-hash-password.php 'ClaveNuevaDelAdmin'
php bin/generar-hash-password.php 'ClaveNuevaDelBarbero'

# 2. Copia migrations/003-rotar-credenciales.sql.example SIN el .example,
#    pega cada hash en su UPDATE, y ejecútalo:
cp migrations/003-rotar-credenciales.sql.example migrations/003-rotar-credenciales.sql
# (edita el archivo, reemplaza <HASH_ADMIN> y <HASH_BARBERO>)
mysql -u barberia_app -p barberia < migrations/003-rotar-credenciales.sql

# 3. Borra el .sql rellenado (contiene los hashes reales):
rm migrations/003-rotar-credenciales.sql
```

> El cliente demo (`cliente@barberia.local`) es mejor **eliminarlo** en
> producción: los clientes reales se registran solos.

---

## 5. HTTPS — PLANTILLA LISTA ✅

Sin HTTPS, la cookie de sesión `secure` (configurada en `Session.php`) no se
activa y las credenciales viajan en texto plano.

### Lo que se hizo
- **`deploy/barberia-produccion.conf.example`**: vhost de Apache con
  redirección 80→443, SSL, cabeceras de seguridad (HSTS, X-Frame-Options,
  X-Content-Type-Options, Referrer-Policy), `DocumentRoot` apuntando a
  `public/` (deja `src/`, `.env`, `migrations/` fuera del alcance web) y
  bloqueo explícito de `.env`.

### Lo que TÚ debes hacer (requiere un dominio real apuntando al servidor)

```bash
# 1. Habilita los módulos necesarios de Apache:
sudo a2enmod ssl headers rewrite

# 2. Instala certbot y saca el certificado gratuito de Let's Encrypt:
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d tudominio.com -d www.tudominio.com
#    (certbot puede configurar el vhost SSL automáticamente; si prefieres
#     el control manual, usa la plantilla de deploy/ y solo pide el cert con
#     'sudo certbot certonly --apache -d tudominio.com')

# 3. Si usas la plantilla manual:
sudo cp deploy/barberia-produccion.conf.example /etc/apache2/sites-available/barberia.conf
sudo nano /etc/apache2/sites-available/barberia.conf   # ajusta dominio y rutas del cert
sudo a2ensite barberia
sudo apache2ctl configtest && sudo systemctl reload apache2

# 4. Verifica la renovación automática del certificado:
sudo certbot renew --dry-run
```

> **HSTS:** la cabecera `Strict-Transport-Security` de la plantilla obliga
> HTTPS por 1 año. Actívala SOLO cuando HTTPS ya funcione bien, porque los
> navegadores la recordarán y bloquearán el acceso HTTP.

---

## 6. Deuda que NO bloquea el arranque pero deberías atender pronto

Ver la lista completa en `07-seguridad-correcciones.md` §8. Lo más urgente:

1. **Tests automatizados (PHPUnit).** El proyecto no tiene ninguno; todo se
   probó manualmente. Para un sistema que maneja precios y agenda, esta es
   la deuda más seria. Empieza por el dominio (`Appointment`, `TimeSlot`,
   `AvailabilityCalculator`).
2. **Backups automáticos de la BD** (`mysqldump` diario a otro disco/nube).
3. **Rotación de logs** (`logrotate`) para que `error.log` no crezca sin
   límite.
4. **Monitoreo básico**: revisar `barberia-error.log` regularmente, o un
   uptime check externo.

---

## Checklist final antes de "salir en vivo"

Marca cada uno en el servidor de producción:

- [ ] `git ls-files | grep .env` NO muestra `.env` (solo `.example`)
- [ ] Contraseña de la BD cambiada (la vieja, del seed, está comprometida)
- [ ] `.env` de producción con `APP_DEBUG=false` y `APP_ENV=production`
- [ ] Contraseñas de `admin`/`barbero` rotadas; cliente demo eliminado
- [ ] HTTPS funcionando y HTTP redirige a HTTPS
- [ ] `DocumentRoot` apunta a `public/` (probar que `/​.env` da 403/404)
- [ ] Zona horaria (`APP_TIMEZONE`) coincide con MySQL
- [ ] Backups de BD configurados
- [ ] (Recomendado) Suite de tests mínima corriendo
- [ ] El personal conoce la URL de `/panel/login` (no está en la web pública)
- [ ] Verificar que `/login` (cliente) **no** muestra enlace a administración
- [ ] Probar que el throttle de staff sigue activo tras el despliegue

---

*Documento vivo — actualízalo si cambias el proceso de despliegue.*
