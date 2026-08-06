# 10 — Rediseño UI (El Patrón) y seguridad de accesos

> **Fecha de implementación:** agosto 2026  
> **Alcance:** solo UI, assets, plantillas y endurecimiento del login de staff.  
> **No se modificó** la lógica de dominio (citas, reglas 1–21, repositorios, handlers de negocio).  
> **Audiencia:** agentes de IA y desarrolladores que continúen el proyecto.

Este documento es el **registro completo** de lo implementado en la pasada de
marca visual + landing + accesos separados + throttle. La guía de colores
viva está en `06-identidad-visual.md`; el detalle de seguridad en `07` §9.4.

---

## Índice

1. [Resumen ejecutivo](#1-resumen-ejecutivo)
2. [Origen de la marca y la paleta](#2-origen-de-la-marca-y-la-paleta)
3. [Qué se cambió (inventario de archivos)](#3-qué-se-cambió)
4. [Landing de bienvenida](#4-landing-de-bienvenida)
5. [Layout público (cabecera y pie)](#5-layout-público)
6. [Accesos: cliente vs personal](#6-accesos-cliente-vs-personal)
7. [Registro de cliente](#7-registro-de-cliente)
8. [Panel admin/barbero (toque de marca)](#8-panel-adminbarbero)
9. [Throttle de login de staff](#9-throttle-de-login-de-staff)
10. [Evolución de la decisión de diseño](#10-evolución-de-la-decisión-de-diseño)
11. [Qué NO se tocó (regresión)](#11-qué-no-se-tocó)
12. [Verificación realizada](#12-verificación-realizada)
13. [Reglas para el próximo agente](#13-reglas-para-el-próximo-agente)

---

## 1. Resumen ejecutivo

| Tema | Decisión / resultado |
|---|---|
| Marca en UI | **El Patrón Barbershop** (sustituye “Sistema Barbería” en textos visibles) |
| Logo | `public/assets/img/logo-el-patron.png` (copia del logo oficial) |
| Tema | Oscuro monochrome + acentos rojo/azul de los postes del logo |
| `/` | Landing de bienvenida (hero, 3 pasos, CTAs) |
| `/login` | Solo clientes — diseño de marca, **sin** enlace al panel |
| `/panel/login` | Solo staff — misma estética, **no enlazado** desde la web pública |
| `/registro` | Misma estética de tarjeta/logo |
| Seguridad staff | Throttle 5 fallos / 15 min por IP+email (`LoginThrottle`) |
| Lógica de negocio | Intacta |

---

## 2. Origen de la marca y la paleta

### Fuentes entregadas por el dueño del producto

| Archivo de origen (máquina local) | Uso |
|---|---|
| `/home/enoc/Imágenes/barberia.png` | Logo oficial: silueta B/N, texto “BARBERSHOP” / “El Patrón”, postes rojo-blanco-azul |
| `/home/enoc/Imágenes/paletacolores.png` | Tarjeta “Modern Monochrome”: `#F7F7F7` `#E0E0E0` `#BDBDBD` `#424242` `#000000` |

### Copia en el proyecto (servible por Apache)

```
public/assets/img/logo-el-patron.png
```

> Si se actualiza el logo, reemplazar ese archivo y mantener el nombre (o
> actualizar todas las referencias en templates/CSS).

### Paleta de trabajo (implementada)

No se usó el acento cian antiguo (`#0898C8`). Se adoptó monochrome + postes:

| Rol | Hex | Notas |
|---|---|---|
| Fondo | `#000000` | |
| Superficies | `#121212` / `#1a1a1a` / `#242424` | |
| Borde | `#424242` | de la paleta monochrome |
| Texto | `#F7F7F7` / `#BDBDBD` / `#8a8a8a` | |
| CTA primario | fondo `#F7F7F7`, texto `#000` | look barbería B/N |
| Azul poste | `#2B6CB0` | enlaces, foco, detalles |
| Rojo poste | `#C41E3A` | peligro, contadores |

Detalle obligatorio: **`06-identidad-visual.md`**.

---

## 3. Qué se cambió

### Archivos nuevos

| Archivo | Responsabilidad |
|---|---|
| `public/assets/img/logo-el-patron.png` | Logo de marca |
| `src/Shared/Infrastructure/Auth/LoginThrottle.php` | Límite de intentos de login staff |
| `Sistema_documentacion/10-redisenio-ui-y-seguridad-accesos.md` | Este documento |

### Archivos reescritos / actualizados con fuerza

| Archivo | Cambio |
|---|---|
| `public/assets/css/app.css` | Paleta CSS variables, landing, auth, componentes públicos |
| `public/assets/css/panel.css` | Misma paleta, sidebar con logo, botones CTA blancos |
| `templates/client/home.php` | Landing completa El Patrón |
| `templates/layout/base.php` | Cabecera con logo + marca, pie, favicon |
| `templates/client/login.php` | Login **solo cliente** |
| `templates/admin/login.php` | Login **solo staff** (sin pestañas, sin enlaces públicos) |
| `templates/client/register.php` | Shell auth de marca |
| `templates/admin/layout.php` | Sidebar con logo + “El Patrón”, título de marca |
| `CustomerAuthController.php` | Renderiza `client/login` (sin portal unificado) |
| `StaffAuthController.php` | Renderiza `admin/login` + integración `LoginThrottle` |
| `Sistema_documentacion/06-identidad-visual.md` | Paleta y reglas actualizadas |
| `Sistema_documentacion/07-seguridad-correcciones.md` | §9.4 acceso staff + throttle |
| `Sistema_documentacion/modulos/04-identity.md` | Rutas y seguridad de accesos |
| `Sistema_documentacion/README.md` | Índice con doc 10 |

### Archivos eliminados

| Archivo | Motivo |
|---|---|
| `templates/client/auth-portal.php` | Portal unificado con pestañas Cliente\|Personal: se descartó por seguridad (descubribilidad del panel). Sustituido por login cliente y login staff separados. |

---

## 4. Landing de bienvenida

**Ruta:** `GET /`  
**Template:** `templates/client/home.php`  
**Layout:** `templates/layout/base.php` (clase `contenido-ancho` en el main)

### Estructura visual

```
┌─────────────────────────────────────────┐
│  Header: logo + El Patrón | nav         │
├─────────────────────────────────────────┤
│  HERO                                   │
│   · logo grande                         │
│   · tagline BARBERSHOP                  │
│   · título “El Patrón”                  │
│   · lead (agenda en minutos)            │
│   · CTA: Agendar cita | Ver barberos    │
│   · marca de agua sutil del logo (CSS)  │
├─────────────────────────────────────────┤
│  3 PASOS (grid)                         │
│   1 Elige barbero                       │
│   2 Elige horario                       │
│   3 Elige servicio                      │
│   (alineados al flujo real doc 05)      │
├─────────────────────────────────────────┤
│  CIERRE: ¿Ya tienes cuenta?             │
│   Entrar | Crear cuenta                 │
├─────────────────────────────────────────┤
│  Footer: © El Patrón Barbershop         │
└─────────────────────────────────────────┘
```

### Clases CSS principales (app.css)

| Clase | Uso |
|---|---|
| `.landing` | Contenedor de la home |
| `.landing-hero` / `.landing-hero-inner` | Hero con gradientes sutiles y watermark |
| `.landing-logo` | Logo grande del hero |
| `.landing-pasos` / `.paso` / `.paso-num` | Tres pasos del flujo |
| `.landing-cierre` | Bloque final con CTAs de cuenta |
| `.landing-ctas` | Grupo de botones del hero |

---

## 5. Layout público

**Template:** `templates/layout/base.php`

### Cabecera

- Enlace de marca a `/` con logo circular + textos “El Patrón” / “Barbershop”.
- Nav:
  - Inicio, Barberos, Agendar
  - Si staff logueado → “Panel” (`/panel` o agenda según middleware)
  - Si cliente logueado → “Mi cuenta (nombre)”
  - Si no → “Entrar” (`/login`) + “Registrarse” (botón CTA blanco)
- **No hay** enlace a `/panel/login` en la cabecera pública.

### Pie

- `© {año} El Patrón Barbershop · Agenda con estilo`

### Favicon

- `/assets/img/logo-el-patron.png`

---

## 6. Accesos: cliente vs personal

### Principio de seguridad

**No anunciar la puerta del panel en la web pública.**  
Ocultar el enlace no sustituye contraseñas fuertes ni HTTPS, pero reduce
descubribilidad casual y fuerza bruta oportunista. Complementado con throttle
(§9).

### Tabla de accesos

| URL | Actor | Template | Enlazado desde la web pública |
|---|---|---|---|
| `GET/POST /login` | Cliente registrado | `templates/client/login.php` | Sí (“Entrar”) |
| `GET/POST /registro` | Cliente nuevo | `templates/client/register.php` | Sí |
| `GET/POST /panel/login` | Admin / barbero | `templates/admin/login.php` | **No** |
| `POST /panel/logout` | Staff | — | Solo desde el panel (logueado) |
| `POST /logout` | Cliente | — | Desde “Mi cuenta” |

### Cómo entra el personal

1. El dueño del negocio les da la URL: `http://barberia.local/panel/login`  
   (en producción: `https://tudominio.com/panel/login`).
2. La guardan en favoritos.
3. Tras login correcto:
   - `admin` → `/panel`
   - `barbero` → `/panel/barbero/agenda`

El middleware en `public/index.php` sigue protegiendo todo `/panel/*` excepto
`/panel/login` (exige `StaffSession`).

### Aspecto compartido (sin unificar endpoints)

Ambos logins usan:

- `body.pagina-auth`
- `.auth-bg` (fondo negro + watermark del logo al 9 % de opacidad)
- `.auth-card` (tarjeta centrada)
- `.auth-brand` (logo + título)

Diferencias:

| | Cliente | Staff |
|---|---|---|
| Subtítulo | “Acceso de clientes” | “Acceso interno” |
| Campos | Teléfono o email + password | Solo email + password |
| POST | `/login` | `/panel/login` |
| Extra | Enlace a registro, volver a inicio | Sin enlace a registro ni a la web |
| Throttle | No (MVP) | Sí (`LoginThrottle`) |

### Controladores

```
CustomerAuthController::showLogin  → ViewRenderer::render('client/login', ['next' => ...])
StaffAuthController::showLogin     → ViewRenderer::render('admin/login')
StaffAuthController::login         → LoginThrottle + LoginStaffHandler + redirect por rol
```

---

## 7. Registro de cliente

**Ruta:** `GET/POST /registro`  
**Template:** `templates/client/register.php`

- Misma cáscara visual que el login de cliente (auth card + logo).
- Campos: nombre, teléfono, email, contraseña (≥6).
- CSRF + `RegisterCustomerHandler` (sin cambios de lógica).
- Enlace a `/login` si ya tiene cuenta; “Volver al inicio”.

---

## 8. Panel admin/barbero

**Layout:** `templates/admin/layout.php`  
**CSS:** `public/assets/css/panel.css`

### Cambios de marca (sin rehacer funcionalidad)

- Sidebar: logo + “El Patrón” / “Barbershop” (enlace a `/` para volver al sitio público).
- Rol del usuario en azul de poste.
- Ítem de menú activo: CTA blanco sobre negro (no cian).
- Contador de notificaciones: rojo de poste.
- Tablas, formularios, agenda, reasignación, SSE de notificaciones: **misma estructura y rutas**.

### Rutas del panel (sin cambios de contrato)

| Ruta | Quién |
|---|---|
| `/panel` | Admin dashboard |
| `/panel/barberos...` | Admin CRUD barberos |
| `/panel/admin/citas...` | Admin citas / reasignar |
| `/panel/barbero/agenda` | Barbero |
| `/panel/barbero/notificaciones` (+ stream / contador) | Barbero |

---

## 9. Throttle de login de staff

**Clase:** `Barberia\Shared\Infrastructure\Auth\LoginThrottle`  
**Archivo:** `src/Shared/Infrastructure/Auth/LoginThrottle.php`  
**Usado en:** `StaffAuthController::login`

### Parámetros

| Constante | Valor | Significado |
|---|---|---|
| `MAX_ATTEMPTS` | 5 | Fallos permitidos en la ventana |
| `WINDOW_SECONDS` | 900 | 15 minutos |

### Clave del contador

```
key = sha256( REMOTE_ADDR + '|' + email_normalizado )
```

- No se usa `X-Forwarded-For` (spoofable sin proxy confiable configurado).
- El contador **no** va en la cookie del cliente (un atacante la borraría):
  se guarda en archivos bajo `sys_get_temp_dir()/barberia-login-throttle/`
  con permisos `0600`.

### Flujo

```
POST /panel/login
  → CSRF OK?
  → ¿LoginThrottle::isBlocked(key)?  → flash “Demasiados intentos…” + redirect
  → validar credenciales
      fallo → LoginThrottle::hit(key) + “Credenciales incorrectas.”
      ok    → LoginThrottle::clear(key) + StaffSession::login + redirect por rol
```

### Mensajes

- Fallo de password o email inexistente: siempre **“Credenciales incorrectas.”**  
  (no enumerar usuarios).
- Bloqueo: **“Demasiados intentos fallidos. Espera N minuto(s)…”**

### Limpieza

- Al acertar el login se borra el archivo del key.
- Si pasa la ventana de 15 min, el siguiente `read` considera el estado expirado.

---

## 10. Evolución de la decisión de diseño

Orden cronológico de la pasada (para no reintroducir errores):

| Paso | Qué se hizo | Por qué |
|---|---|---|
| 1 | Rediseño visual monochrome + logo + landing | Marca El Patrón y paleta del dueño |
| 2 | Portal unificado con pestañas Cliente \| Personal | Unificar “Entrar” en una sola experiencia bonita |
| 3 | **Revertir unificación de pestañas** | Seguridad: la pestaña Personal anunciaba el panel a cualquier visitante |
| 4 | Login cliente y staff en plantillas separadas | Misma estética, endpoints y descubribilidad separados |
| 5 | `LoginThrottle` en staff | Cerradura ante fuerza bruta |

**No volver al paso 2** sin acuerdo explícito del dueño del producto y
sin endurecimiento adicional (URL secreta, 2FA, etc.).

---

## 11. Qué NO se tocó

- Bounded contexts Domain / Application de citas, barberos, notificaciones (salvo vistas de layout).
- Handlers de crear/cancelar/reagendar/reasignar citas.
- Migraciones SQL y esquema de 10 tablas.
- `AvailabilityCalculator`, grilla de 30 min, `booking.js` (lógica).
- SSE de notificaciones del barbero.
- Reglas de negocio 1–21.
- Contratos de rutas POST de negocio (solo cambió *aspecto* y el render del showLogin).

---

## 12. Verificación realizada

```text
GET /                 → 200, contiene landing-hero, El Patrón, logo
GET /login            → 200, SIN “Personal”, SIN “panel/login”
GET /panel/login      → 200, “Acceso interno”, form POST /panel/login
GET /registro         → 200
GET /barberos, /agendar → 200
POST /login (seed cliente)     → redirect /mi-cuenta
POST /panel/login (admin seed) → redirect /panel
POST /panel/login (barbero)    → redirect /panel/barbero/agenda
5 fallos staff + 1 más         → mensaje de bloqueo
grep 0898C8 en CSS             → 0 coincidencias
```

Credenciales seed (solo desarrollo): ver `04-como-arrancar.md`.

---

## 13. Reglas para el próximo agente

1. **UI:** seguir `06-identidad-visual.md`. No reintroducir `#0898C8` ni “Sistema Barbería” en textos de usuario.
2. **Accesos:** no poner enlaces a `/panel/login` en plantillas públicas (`base.php`, `home.php`, `login.php`, `register.php`).
3. **Staff:** cualquier cambio en `StaffAuthController::login` debe respetar el throttle (o mejorarlo, no quitarlo).
4. **Documentar** en este archivo o en 06/07 si se cambia marca, landing o política de accesos.
5. **Mejoras futuras opcionales** (no hechas):
   - URL de staff configurable en `.env` (`STAFF_LOGIN_PATH`).
   - Throttle también en login de cliente.
   - 2FA para admin.
   - Optimizar peso del PNG del logo (hoy ~550 KB, 4134×4134).

---

## Referencias cruzadas

| Documento | Relación |
|---|---|
| `06-identidad-visual.md` | Paleta y reglas de UI (fuente de verdad de colores) |
| `07-seguridad-correcciones.md` §9.4 | Hallazgo y corrección de descubribilidad + throttle |
| `04-como-arrancar.md` | URL local, seed, cómo entrar como staff |
| `modulos/04-identity.md` | Rutas Identity y sesiones |
| `modulos/00-esqueleto-shared-kernel.md` | Shared Kernel (incluye `LoginThrottle`) |
| `05-flujo-agendamiento.md` | Orden barbero → horario → servicio (pasos de la landing) |
| `09-checklist-produccion.md` | HTTPS, rotar seed, APP_DEBUG |

---

*Documento vivo — actualizar en el mismo cambio si se modifica marca, landing o accesos.*
