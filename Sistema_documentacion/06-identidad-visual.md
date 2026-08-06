# 06 — Identidad Visual (UI) — El Patrón Barbershop

> **Fuente de verdad de la marca visual.**  
> Registro histórico completo del rediseño: `10-redisenio-ui-y-seguridad-accesos.md`.  
> Seguridad de accesos (staff no anunciado): `07-seguridad-correcciones.md` §9.4.

**Marca en UI:** El Patrón / El Patrón Barbershop  
**Logo en el proyecto:** `public/assets/img/logo-el-patron.png`  
**Origen del logo:** archivo oficial del negocio (silueta B/N, “BARBERSHOP”, “El Patrón”, postes de barbero rojo-blanco-azul).  
**Paleta base:** Modern Monochrome + acentos de los postes.

Esta guía es **OBLIGATORIA** para cualquier cambio de UI: no introducir colores
ni nombres de marca fuera de este documento sin actualizarlo.

---

## 1. Paleta

| Rol | Hex | Uso |
|---|---|---|
| Fondo base | `#000000` | body de todas las páginas |
| Superficie | `#121212` | tarjetas, tablas, formularios, sidebar |
| Superficie 2 | `#1a1a1a` | headers de tabla, hover, slots |
| Superficie 3 | `#242424` | botones secundarios, fondos de tab |
| Borde | `#424242` | bordes de inputs y tarjetas destacadas |
| Borde suave | `#333333` | divisores, bordes secundarios |
| Texto principal | `#F7F7F7` | títulos y cuerpo |
| Texto secundario | `#BDBDBD` | notas, etiquetas, nav |
| Texto tenue | `#8a8a8a` | placeholders / pie |
| **CTA primario** | fondo `#F7F7F7`, texto `#000000` | botones principales, ítem activo del menú panel |
| **Acento azul (poste)** | `#2B6CB0` | enlaces, foco de inputs, notif. no leída |
| Acento azul suave | `#3b7fc4` | hover de enlaces, texto de rol en sidebar |
| **Peligro rojo (poste)** | `#C41E3A` | cancelar, desactivar, contador no leídas |
| Peligro hover | `#e02848` | hover del rojo |
| Éxito texto | `#7BE8A9` | badges/slots disponibles (sobre `#0e2418`) |
| Éxito fondo | `#0e2418` | slots ok, alertas de éxito |
| Error texto | `#FF8A90` | badges/slots ocupados (sobre `#2b0d0d`) |
| Error fondo | `#2b0d0d` | ocupado, alertas de error |

### Variables CSS

Definidas en `:root` de `app.css` y `panel.css` (`--bg`, `--surface`, `--cta`, `--blue`, `--red`, etc.). Preferir variables al hardcodear hex en CSS nuevo.

### Colores PROHIBIDOS (tema anterior)

No reintroducir:

- Acento cian: `#0898C8`, `#0AB0E8`
- Rojo antiguo de marca: `#F81828` (usar `#C41E3A`)
- Fondos claros de página: `#f5f5f5`, `#f0f2f5`, blanco como body
- Nombre “Sistema Barbería” en textos visibles al usuario

---

## 2. Reglas de uso

1. **Fondo siempre negro (`#000000`)**.
2. **CTA = blanco sobre negro** (look monochrome de barbería).
3. **Azul del poste** solo como acento (enlaces, foco), no como botón primario.
4. **Rojo del poste** solo para peligro/errores/contadores.
5. **Estados de slots:** verde = disponible; rojo = ocupado; gris = bloqueado.
6. **Inputs oscuros:** fondo casi negro, borde `#424242`, texto claro.
7. **Logo** en: cabecera pública, login cliente, login staff, registro, sidebar del panel, favicon.
8. **Nombre de marca en UI:** “El Patrón” / “El Patrón Barbershop”.

---

## 3. Landing (`/`)

**Template:** `templates/client/home.php`

| Bloque | Contenido |
|---|---|
| Hero | Logo grande, “El Patrón”, lead, CTA Agendar + Ver barberos, watermark del logo |
| 3 pasos | 1 Barbero → 2 Horario → 3 Servicio (flujo real del doc 05) |
| Cierre | Entrar / Crear cuenta |

Clases: `.landing`, `.landing-hero`, `.landing-pasos`, `.paso`, `.landing-cierre` (ver `app.css`).

---

## 4. Accesos (UI separada por seguridad)

| URL | Quién | Template | ¿Enlazado en web pública? |
|---|---|---|---|
| `/login` | Cliente | `templates/client/login.php` | Sí |
| `/registro` | Cliente | `templates/client/register.php` | Sí |
| `/panel/login` | Staff | `templates/admin/login.php` | **No** |

- Misma estética (`.pagina-auth`, `.auth-card`, logo).
- **Prohibido** volver a poner pestaña “Personal” o enlace a `/panel/login` en páginas públicas.
- Detalle de seguridad y throttle: `10-...md` §6 y §9, `07` §9.4.

---

## 5. Layout público

**Template:** `templates/layout/base.php`

- Cabecera sticky con logo + marca + nav.
- Pie con copyright de la marca.
- Favicon del logo.

---

## 6. Panel interno

**Layout:** `templates/admin/layout.php`  
**CSS:** `panel.css`

- Sidebar con logo + marca + rol.
- Menú activo en estilo CTA (blanco).
- Resto de pantallas (tablas, agenda, notificaciones) sin rediseño estructural.

---

## 7. Archivos de assets y plantillas de marca

| Archivo | Ámbito |
|---|---|
| `public/assets/css/app.css` | Sitio público + pantallas auth |
| `public/assets/css/panel.css` | Panel admin/barbero |
| `public/assets/img/logo-el-patron.png` | Logo |
| `templates/layout/base.php` | Shell público |
| `templates/client/home.php` | Landing |
| `templates/client/login.php` | Login cliente |
| `templates/client/register.php` | Registro |
| `templates/admin/login.php` | Login staff |
| `templates/admin/layout.php` | Shell panel |

---

## 8. Verificación de coherencia

```bash
# No debe quedar el acento cian del tema anterior:
grep -ciE "0898C8|0AB0E8" public/assets/css/*.css   # → 0

# Logo servible:
curl -s -o /dev/null -w "%{http_code}\n" http://barberia.local/assets/img/logo-el-patron.png

# Login cliente sin anunciar staff:
curl -s http://barberia.local/login | grep -iE 'Personal|panel/login' || echo OK
```

---

*Documento vivo — si cambias colores, logo o copy de marca, actualiza este archivo y el 10 en el mismo cambio.*
