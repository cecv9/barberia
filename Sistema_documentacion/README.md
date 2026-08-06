# El Patrón Barbershop — Documentación del Proyecto

Bienvenido a la documentación viva del sistema de agendamiento de citas
**El Patrón Barbershop**. Este directorio es la fuente de verdad para entender
el proyecto: cualquier agente de IA o desarrollador que llegue nuevo debe leer
estos documentos **ANTES** de tocar código.

## ¿Cómo está organizada esta documentación?

```
Sistema_documentacion/
├── README.md                         <- Este archivo (índice maestro)
├── 00-vision-general.md              <- Qué es el sistema, actores, stack, marca
├── 01-arquitectura.md                <- DDD, bounded contexts, capas, eventos
├── 02-base-de-datos.md               <- Modelo relacional MySQL (10 tablas)
├── 03-reglas-de-negocio.md           <- Las 21 reglas de negocio cerradas
├── 04-como-arrancar.md               <- Pasos para levantar el proyecto
├── 05-flujo-agendamiento.md          <- Vista interactiva de horarios
├── 06-identidad-visual.md            <- Marca El Patrón, paleta, landing, UI
├── 07-seguridad-correcciones.md      <- Vulnerabilidades + checklist seguridad
├── 08-activar-canales-externos.md    <- Activar email y WhatsApp al barbero
├── 09-checklist-produccion.md        <- Endurecimiento antes de producción
├── 10-redisenio-ui-y-seguridad-accesos.md  <- Registro completo UI + accesos (ago 2026)
├── requisitos-diseno/                <- Documentos originales de diseño
│   └── barberia-requisitos-diseno6.md  <- CANÓNICO: planificación completa
└── modulos/                          <- Documentación POR MÓDULO / bounded context
```

## ¿Por dónde empiezo?

| Si eres... | Lee primero |
|---|---|
| Agente de IA / desarrollador nuevo | 00 → 01 → 02 → 03 → 04 → **06** → **10** |
| Vas a tocar la base de datos | 02 |
| Vas a crear/modificar una feature | 01 + 03 + el doc del módulo en `modulos/` + **07** |
| Solo quieres levantar el sistema | 04 |
| Vas a cambiar colores, logo o landing | **06** + **10** |
| Vas a tocar login / panel / accesos | **10** + **07** §9.4 + `modulos/04-identity.md` |
| Vas a escribir un command handler o endpoint | **07** (transacciones, eventos, sesión, CSRF) |
| Quieres activar email o WhatsApp | **08** |
| Vas a desplegar a producción | **09** |

## Regla de oro para los agentes de IA

1. **Lee antes de escribir.** Cada módulo tiene su documento en `modulos/`.
   Si no existe el doc del módulo que vas a tocar, créalo.
2. **Documenta lo que programas.** Cada vez que termines un módulo, una
   feature o una decisión de diseño, actualiza la documentación. Un cambio
   sin documentar es un cambio que no existe para el resto del equipo.
3. **El documento canónico de requisitos es `requisitos-diseno/barberia-requisitos-diseno6.md`**.
   Si hay conflicto entre documentos, manda el 6.
4. **Idioma:** toda la documentación se escribe en español.
5. **Formato:** Markdown, tablas para datos estructurados, diagramas de
   texto para flujos.
6. **Marca y UI:** no reintroducir “Sistema Barbería” ni el acento cian
   `#0898C8`. Ver `06` y `10`.
7. **Acceso staff:** no enlazar `/panel/login` desde la web pública. Ver `10` y `07` §9.4.

## Estado del proyecto

- **Fase:** ✅ Planificación completa IMPLEMENTADA — los 4 bounded contexts
  (Scheduling/Booking, Barber Management, Notification, Identity) operativos
  con paneles de cliente, barbero y admin
- **Marca UI:** ✅ El Patrón Barbershop (landing, logo, paleta monochrome + postes)
- **Accesos:** ✅ Login cliente y staff separados; throttle en login staff
- **Stack:** PHP 8.4 (puro, sin frameworks), DDD, MariaDB/MySQL, JS/CSS/HTML
- **Servidor:** Apache con vhost `barberia.local`
- **BD:** `barberia` en MariaDB local (ver `04-como-arrancar.md`)

## Mapa rápido del código

```
/var/www/html/barberia/
├── public/                 <- Document root (index.php + assets)
│   └── assets/
│       ├── css/            <- app.css (público), panel.css (panel)
│       ├── img/            <- logo-el-patron.png
│       └── js/
├── src/                    <- Código por bounded context + Shared
│   └── Shared/Infrastructure/Auth/
│       └── LoginThrottle.php   <- límite intentos login staff
├── templates/
│   ├── client/             <- home (landing), login, registro, agendar...
│   ├── admin/              <- layout panel, login staff, CRUD
│   ├── barber/             <- agenda, notificaciones
│   └── layout/base.php     <- shell público
├── config/
├── migrations/
└── Sistema_documentacion/  <- Estás aquí
```

## URLs de acceso rápido (desarrollo)

| URL | Quién | Nota |
|---|---|---|
| `http://barberia.local/` | Público | Landing El Patrón |
| `http://barberia.local/login` | Cliente | Visible en la web |
| `http://barberia.local/panel/login` | Admin / barbero | **No enlazado** públicamente — favoritos / se entrega al personal |
| `http://barberia.local/agendar` | Público | Flujo de reserva |

Credenciales seed: ver `04-como-arrancar.md` (cambiar antes de producción — doc 09).

---

*Documento vivo — se actualiza conforme avanza la implementación.*
