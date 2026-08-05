# Sistema Barbería — Documentación del Proyecto

Bienvenido a la documentación viva del sistema de agendamiento de citas para
barbería. Este directorio es la fuente de verdad para entender el proyecto:
cualquier agente de IA o desarrollador que llegue nuevo debe leer estos
documentos ANTES de tocar código.

## ¿Cómo está organizada esta documentación?

```
Sistema_documentacion/
├── README.md                      <- Este archivo (índice maestro)
├── 00-vision-general.md           <- Qué es el sistema, actores, stack
├── 01-arquitectura.md             <- DDD, bounded contexts, capas, eventos
├── 02-base-de-datos.md            <- Modelo relacional MySQL (10 tablas)
├── 03-reglas-de-negocio.md        <- Las 21 reglas de negocio cerradas
├── 04-como-arrancar.md            <- Pasos para levantar el proyecto
├── 05-flujo-agendamiento.md       <- Vista interactiva de horarios
├── 06-identidad-visual.md         <- Paleta de colores (tema oscuro) y reglas de UI
├── 07-seguridad-correcciones.md   <- Vulnerabilidades corregidas + checklist de seguridad
├── 08-activar-canales-externos.md <- Guía paso a paso: activar email y WhatsApp
├── 09-checklist-produccion.md     <- Endurecimiento antes de salir en vivo (HTTPS, secretos, contraseñas)
├── requisitos-diseno/             <- Los 6 documentos originales de diseño
│   └── barberia-requisitos-diseno6.md  <- CANÓNICO: planificación completa
└── modulos/                       <- Documentación POR MÓDULO (se crea a medida
                                      que se programa cada bounded context)
```

## ¿Por dónde empiezo?

| Si eres... | Lee primero |
|---|---|
| Agente de IA / desarrollador nuevo | 00 → 01 → 02 → 03 → 04 |
| Vas a tocar la base de datos | 02 |
| Vas a crear/modificar una feature | 01 + 03 + el doc del módulo en modulos/ + **07 (checklist de seguridad)** |
| Solo quieres levantar el sistema | 04 |
| Vas a escribir un command handler o endpoint | **07** (transacciones, eventos, sesión, CSRF) |
| Quieres activar los avisos por email o WhatsApp | **08** (guía completa de activación) |
| Vas a desplegar a producción | **09** (checklist de endurecimiento paso a paso) |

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

## Estado del proyecto

- **Fase:** ✅ Planificación completa IMPLEMENTADA — los 4 bounded contexts
  (Scheduling/Booking, Barber Management, Notification, Identity) están
  operativos con paneles de cliente, barbero y admin
- **Stack:** PHP 8.4 (puro, sin frameworks), DDD, MariaDB/MySQL, JS/CSS/HTML
- **Servidor:** Apache con vhost `barberia.local`
- **BD:** `barberia` en MariaDB local (ver `04-como-arrancar.md` para credenciales)

## Mapa rápido del código

```
/var/www/html/barberia/
├── public/            <- Document root (front controller index.php + assets)
├── src/               <- Código por bounded context (Domain/Application/Infrastructure)
├── templates/         <- Vistas PHP puras (client/, barber/, admin/, layout/)
├── config/            <- database.php, routes.php
├── migrations/        <- Scripts SQL de creación de tablas
└── Sistema_documentacion/  <- Estás aquí
```

---

*Documento vivo — se actualiza conforme avanza la implementación.*
