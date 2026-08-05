# 08 — Guía de activación: notificaciones por Email y WhatsApp

> **Propósito de este documento:** explicar, paso a paso y sin asumir
> conocimientos previos, cómo ACTIVAR los canales externos de notificación
> al barbero (email y WhatsApp). El código ya está programado y probado;
> ambos canales están **apagados por defecto** y se encienden SOLO con
> configuración — no hay que tocar ni una línea de PHP para activarlos.
>
> **Audiencia:** agentes de IA y desarrolladores junior.
> **Última actualización:** 2 de agosto de 2026.

---

## Índice

1. [Estado actual: qué está listo y qué falta](#1-estado-actual)
2. [Cómo funciona por dentro (2 minutos de contexto)](#2-cómo-funciona-por-dentro)
3. [Reglas del archivo .env (leer antes de editarlo)](#3-reglas-del-archivo-env)
4. [ACTIVAR EMAIL — guía paso a paso](#4-activar-email)
5. [ACTIVAR WHATSAPP — guía paso a paso](#5-activar-whatsapp)
6. [Cómo verificar que funciona](#6-cómo-verificar-que-funciona)
7. [Solución de problemas](#7-solución-de-problemas)
8. [Seguridad: qué NO hacer](#8-seguridad-qué-no-hacer)

---

## 1. Estado actual

| Componente | Estado | Qué falta para que envíe |
|---|---|---|
| Notificación en el panel (BD + badge en tiempo real) | ✅ **Funcionando** | Nada — funciona hoy |
| Canal Email (`EmailChannel`) | ✅ Programado y probado, ⛔ apagado | Instalar un programa de envío de correo (MTA) en el servidor + encender el flag en `.env` |
| Canal WhatsApp (`WhatsAppChannel`) | ✅ Programado, ⛔ apagado | Crear cuenta en Meta (trámite del dueño del negocio) + pegar 2 credenciales en `.env` |

**Importante:** el panel del barbero SIEMPRE recibe la notificación, con o sin
canales externos. Email y WhatsApp son un COMPLEMENTO: si fallan, la cita se
agenda igual y el aviso del panel llega igual. Un fallo de estos canales solo
deja una línea en el log de errores del servidor.

Archivos involucrados (por si necesitas leer el código):

```
src/Notification/Domain/Channel/NotificationChannelInterface.php  <- contrato de un canal
src/Notification/Domain/Channel/Recipient.php                     <- datos del destinatario
src/Notification/Infrastructure/Channel/EmailChannel.php          <- envío por mail()
src/Notification/Infrastructure/Channel/WhatsAppChannel.php       <- envío por API de Meta
src/Notification/Application/Service/ExternalNotifier.php         <- orquesta los canales
src/Notification/Application/EventListener/NotifyBarberExternally.php <- escucha los eventos
public/index.php                                                  <- lee .env y arma los canales
.env                                                              <- AQUÍ se enciende/apaga todo
```

---

## 2. Cómo funciona por dentro

Cuando un cliente agenda (o cancela, reagenda, o el admin reasigna):

```
Evento de dominio (ej. AppointmentCreated)
   │
   ├─► Listener On*            → guarda la notificación en BD   (SIEMPRE)
   │                              → el badge del panel se actualiza en ~2s
   │
   └─► NotifyBarberExternally  → ExternalNotifier                (SOLO si hay
             │                                                    canales activos)
             │  busca el email y teléfono del barbero en la BD
             ▼
        ┌── EmailChannel    → mail() de PHP → MTA del servidor → bandeja del barbero
        └── WhatsAppChannel → HTTPS POST a graph.facebook.com  → WhatsApp del barbero
```

Puntos clave del diseño:

- El bootstrap (`public/index.php`) lee `.env` en cada petición. Si
  `NOTIFY_EMAIL_ENABLED` y `NOTIFY_WHATSAPP_ENABLED` están en `false`,
  el listener externo NI SIQUIERA se suscribe → costo cero.
- Cada canal captura sus propios errores: **nunca** lanzan excepción por un
  fallo de entrega; registran en el log y devuelven `false`.
- Los mensajes ya están redactados en el código (asunto + cuerpo por cada
  tipo de evento). No hay que escribirlos.

---

## 3. Reglas del archivo .env

El `.env` se lee con `parse_ini_file()` de PHP. Esto impone reglas de
sintaxis que, si se rompen, **tiran TODA la aplicación** (error de conexión
a BD incluido, porque el .env deja de parsear):

1. **Comentarios con `;` (punto y coma)**, no con `#`. Un comentario `#` que
   contenga paréntesis `(` `)` rompe el parser. Regla simple: usa siempre `;`.
2. **Valores con espacios o caracteres especiales van entre comillas dobles**:
   `NOTIFY_EMAIL_FROM="Sistema Barbería <no-reply@barberia.local>"`.
3. Booleanos: `true` / `false` en minúsculas.
4. Después de editar `.env` **no hay que reiniciar nada**: PHP lo relee en
   la siguiente petición.
5. Verifica que el archivo sigue siendo válido después de editarlo:

```bash
php -r 'var_dump(parse_ini_file("/var/www/html/barberia/.env", false, INI_SCANNER_RAW) !== false);'
```

Si imprime `bool(true)`, el archivo está bien. Si imprime `bool(false)` o
un warning, deshaz tu último cambio.

---

## 4. ACTIVAR EMAIL

### Requisitos previos

- Acceso `sudo` al servidor.
- Que el barbero tenga **email registrado**. Verifícalo en el panel admin
  (`/panel/barberos` → editar barbero) o por SQL:

```bash
mysql -uroot -p barberia -e "SELECT id, name, email FROM barbers;"
```

Si el email está vacío (`NULL`), el canal lo omite y lo anota en el log —
no es un error, pero ese barbero no recibirá correos.

### Contexto: por qué hace falta "instalar algo"

`EmailChannel` usa la función `mail()` de PHP, que NO envía correos por sí
misma: se los entrega a un programa del sistema llamado **MTA** (Mail
Transfer Agent). Este servidor **no tiene ninguno instalado** (verificado:
`/usr/sbin/sendmail` no existe). Hay dos formas de resolverlo:

### Opción A — msmtp con una cuenta SMTP real (RECOMENDADA)

Postfix "puro" enviando directo a internet suele caer en spam o ser
bloqueado (los proveedores desconfían de IPs residenciales). Lo fiable es
**enviar a través de una cuenta SMTP real** (Gmail, Brevo, Mailgun...).
`msmtp` es el puente más simple: se hace pasar por `sendmail` y entrega por
SMTP autenticado.

**Paso 1.** Instalar:

```bash
sudo apt update && sudo apt install -y msmtp msmtp-mta
```

(`msmtp-mta` crea el enlace `/usr/sbin/sendmail` → msmtp, que es exactamente
lo que `mail()` de PHP busca.)

**Paso 2.** Crear la configuración global `/etc/msmtprc` (ejemplo con Gmail):

```
defaults
auth           on
tls            on
tls_trust_file /etc/ssl/certs/ca-certificates.crt
logfile        /var/log/msmtp.log

account        principal
host           smtp.gmail.com
port           587
from           TU_CORREO@gmail.com
user           TU_CORREO@gmail.com
password       TU_CONTRASENA_DE_APLICACION

account default : principal
```

> **Gmail:** la contraseña NO es la de tu cuenta. Entra a
> https://myaccount.google.com/apppasswords (requiere verificación en 2
> pasos activada) y genera una "contraseña de aplicación" de 16 caracteres.

**Paso 3.** Proteger y probar fuera de PHP:

```bash
sudo chmod 600 /etc/msmtprc && sudo chown root:root /etc/msmtprc
echo -e "Subject: prueba msmtp\n\nHola desde el servidor" | sendmail -t TU_CORREO_PERSONAL@gmail.com
```

Si el correo llega, el MTA está listo. Si no, revisa `/var/log/msmtp.log`.

> Nota: si PHP corre como `www-data` y no puede leer `/etc/msmtprc` por el
> `chmod 600`, usa `chmod 644` (menos seguro) o configura
> `sendmail_path = "/usr/bin/msmtp -C /etc/msmtprc -t"` en php.ini y da
> permiso de lectura al grupo `www-data`.

### Opción B — Postfix local (solo redes/servidores que ya envían correo)

```bash
sudo apt update && sudo apt install -y postfix
```

En el asistente elige **"Internet Site"** y deja el nombre por defecto.
Prueba igual que arriba con `sendmail -t`. Ten presente que muchos
proveedores rechazarán o marcarán como spam el correo de una IP doméstica —
por eso la opción A es la recomendada.

### Paso final (ambas opciones): encender el canal

Edita `/var/www/html/barberia/.env`:

```ini
NOTIFY_EMAIL_ENABLED=true
NOTIFY_EMAIL_FROM="Sistema Barbería <no-reply@barberia.local>"
```

> Si usas Gmail/relay, pon en `NOTIFY_EMAIL_FROM` el MISMO correo de la
> cuenta SMTP (Gmail reescribe el remitente si no coincide):
> `NOTIFY_EMAIL_FROM="Sistema Barbería <TU_CORREO@gmail.com>"`

Listo. No hay que reiniciar nada. Salta a la [sección 6](#6-cómo-verificar-que-funciona)
para probar.

---

## 5. ACTIVAR WHATSAPP

### Antes de empezar: qué es y qué cuesta

El canal usa la **API oficial de Meta (WhatsApp Business Cloud API)**. No es
un bot sobre WhatsApp Web ni una librería pirata (esas terminan con el
número baneado). Implica:

- Una cuenta **Meta Business** (gratis, pero con verificación).
- Un **número de teléfono dedicado** para el sistema (no puede ser un número
  que ya use WhatsApp normal).
- Costo por conversación según tarifas de Meta (los primeros 1,000
  "service conversations" al mes suelen ser gratis; verifica tarifas
  vigentes en https://developers.facebook.com/docs/whatsapp/pricing).

### Paso 1 — Crear la app en Meta

1. Entra a https://business.facebook.com y crea (o usa) tu portafolio de
   Meta Business.
2. Entra a https://developers.facebook.com → **My Apps** → **Create App** →
   tipo **Business**.
3. Dentro de la app, botón **Add product** → **WhatsApp** → **Set up**.
4. Meta te da automáticamente un **número de prueba** gratuito con el que
   puedes probar TODO antes de registrar tu número real.

### Paso 2 — Obtener las 2 credenciales

En el panel de la app: **WhatsApp → API Setup**. Ahí verás:

- **Phone number ID** — un número largo tipo `123456789012345`.
  ⚠️ NO es el número de teléfono; es un identificador interno.
- **Token de acceso**:
  - *Para probar:* el "Temporary access token" de esa misma pantalla
    (caduca en 24 h).
  - *Para producción:* crea un token permanente:
    Meta Business Suite → **Configuración del negocio** → **Usuarios** →
    **Usuarios del sistema** → crear usuario del sistema → **Generar token**
    → selecciona tu app y marca los permisos `whatsapp_business_messaging`
    y `whatsapp_business_management`.

### Paso 3 — Autorizar destinatarios (solo con el número de prueba)

Con el número de prueba, Meta solo entrega mensajes a números que agregues
manualmente: en **API Setup → To** → **Manage phone number list** → agrega
el WhatsApp del barbero y confirma el código que le llega.

### Paso 4 — Encender el canal en .env

```ini
NOTIFY_WHATSAPP_ENABLED=true
WHATSAPP_TOKEN=EAAG...tu_token_completo...
WHATSAPP_PHONE_ID=123456789012345
```

### Paso 5 — El teléfono del barbero DEBE tener código de país

El campo `phone` del barbero en la BD debe incluir el código de país, sin
`+` ni espacios necesariamente (el canal limpia el formato), por ejemplo
México: `5215512345678`. Verifica/corrige:

```bash
mysql -uroot -p barberia -e "SELECT id, name, phone FROM barbers;"
mysql -uroot -p barberia -e "UPDATE barbers SET phone='5215512345678' WHERE id=1;"
```

### ⚠️ La "ventana de 24 horas" de Meta (LEER — es la trampa clásica)

Meta clasifica los mensajes en dos tipos:

| Tipo | Cuándo se entrega | Lo que usa este sistema |
|---|---|---|
| Texto libre (`type=text`) | SOLO si el destinatario escribió al número del sistema en las últimas 24 h | ✅ Esto es lo implementado |
| Plantilla aprobada (`type=template`) | Siempre, pero la plantilla debe registrarse y ser aprobada por Meta | ❌ No implementado (requiere cambio de código) |

**Consecuencia práctica:** para que el barbero reciba los avisos, basta con
que le escriba "hola" al número del sistema una vez al día (cada mensaje
suyo reabre la ventana 24 h). Para un negocio pequeño esto es aceptable.

**Si necesitas entrega garantizada sin ventana:** registra una plantilla en
Meta (WhatsApp Manager → Message templates), y adapta el método `payload`
en `src/Notification/Infrastructure/Channel/WhatsAppChannel.php` para enviar
`type=template` con el nombre de tu plantilla. Ese es el ÚNICO caso que
requiere tocar código.

---

## 6. Cómo verificar que funciona

**Prueba de fuego (cualquier canal):**

1. Asegúrate de que el barbero 1 tenga email/teléfono correctos en la BD.
2. Agenda una cita de prueba: entra a `http://barberia.local/agendar`,
   elige a Carlos Pérez, un horario válido (L-V 9:00-13:00 / 15:00-19:00,
   sáb 9:00-14:00, mínimo 1 h de anticipación) y confirma.
3. Resultado esperado:
   - Badge del panel del barbero: sube en ~2 s (esto confirma que el evento
     se disparó).
   - Email: llega a la bandeja del barbero (revisa spam la primera vez).
   - WhatsApp: llega al teléfono del barbero (si está dentro de la ventana
     de 24 h o usaste el número de prueba con destinatario autorizado).
4. Cancela la cita de prueba desde la página de confirmación para no dejar
   basura.

**Dónde mirar si algo no llegó:** los canales escriben el motivo exacto en
el log de errores de PHP/Apache:

```bash
sudo tail -50 /var/log/apache2/error.log | grep -i "channel\|notifier"
```

Busca líneas `EmailChannel: ...`, `WhatsAppChannel: ...` o
`ExternalNotifier: ...` — cada una dice qué falló y para quién.

---

## 7. Solución de problemas

| Síntoma | Causa probable | Solución |
|---|---|---|
| Toda la web da error tras editar `.env` | Sintaxis INI rota (comentario `#` con paréntesis, comillas sin cerrar) | Valida con el comando de la [sección 3](#3-reglas-del-archivo-env); corrige o deshaz |
| No llega email y el log dice `mail() falló` | No hay MTA o msmtp mal configurado | Prueba `sendmail -t` a mano (sección 4, paso 3); revisa `/var/log/msmtp.log` |
| No llega email, sin errores en el log | El flag sigue en `false`, o el barbero no tiene email | Revisa `.env` y la tabla `barbers` |
| Email llega a spam | Remitente no coincide con la cuenta SMTP, o IP sin reputación | Usa el mismo correo de la cuenta SMTP en `NOTIFY_EMAIL_FROM` |
| WhatsApp: log dice `HTTP 401` | Token caducado (el temporal dura 24 h) o mal copiado | Genera token permanente (sección 5, paso 2) |
| WhatsApp: log dice `HTTP 400` con `#131030` | Destinatario no autorizado (número de prueba) | Agrega el número del barbero a la lista de destinatarios |
| WhatsApp: HTTP 200 pero el mensaje nunca llega | Fuera de la ventana de 24 h | El barbero debe escribir al número del sistema; o migrar a plantillas |
| WhatsApp: log dice `sin teléfono válido` | El campo `phone` del barbero tiene menos de 10 dígitos | Ponlo con código de país (sección 5, paso 5) |
| El badge del panel tampoco se mueve | El problema NO son los canales: el evento no se disparó | Revisa que la cita realmente se creó; mira el log general de errores |

---

## 8. Seguridad: qué NO hacer

- **NUNCA** subas `.env` a git ni lo compartas: contiene el token de
  WhatsApp y (indirectamente) acceso al envío de correo. El proyecto ya lo
  excluye del versionado; mantenlo así.
- **NUNCA** pongas el token de WhatsApp en el código PHP, en un template ni
  en la documentación. Solo en `.env`.
- Si un token se filtra: revócalo inmediatamente en Meta (Usuarios del
  sistema → token → revocar) y genera uno nuevo.
- La contraseña de aplicación de Gmail da acceso al envío desde tu cuenta:
  trátala como una contraseña real (`chmod 600 /etc/msmtprc`).
- Estos canales **envían** datos del negocio (nombre del servicio, fecha,
  código de reserva) a terceros (tu proveedor de correo, Meta). No incluyen
  el teléfono del cliente en los mensajes, y así debe seguir.

---

*Documento vivo — si activas un canal o cambias de proveedor, actualiza la
sección correspondiente en el mismo cambio.*
