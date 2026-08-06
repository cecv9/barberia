# 00 — Visión General

## ¿Qué es?

Sistema de agendamiento de citas para **El Patrón Barbershop**. Los clientes
reservan su corte eligiendo barbero, servicio y horario; los barberos gestionan
su agenda desde un panel interno con notificaciones; el administrador controla
barberos, horarios y bloqueos.

La interfaz pública y el panel usan la marca **El Patrón** (logo, paleta
monochrome y acentos de los postes del logo). Detalle visual: `06-identidad-visual.md`.
Historial del rediseño y de la política de accesos: `10-redisenio-ui-y-seguridad-accesos.md`.

## Los tres actores

| Actor | Qué puede hacer | Cómo entra a su zona |
|---|---|---|
| **Cliente** | Ver barberos y servicios, ver disponibilidad, agendar, cancelar y reagendar. Invitado (teléfono) o registrado (cuenta). | Web pública `/`. Cuenta en `/login` o `/registro`. |
| **Barbero** | Agenda del día, notificaciones internas, marcar completed / no-show. | URL de staff `/panel/login` (**no** enlazada en la web pública). |
| **Administrador** | Gestionar barberos, servicios, horarios, bloqueos; citas manuales; reasignar; ver todas las citas. | Misma URL de staff `/panel/login`. |

## Stack (decisiones cerradas)

- **PHP 8.4 puro** — sin frameworks, sin motor de plantillas (PHP es el template engine).
- **DDD (Domain-Driven Design)** — 4 bounded contexts.
- **MariaDB / MySQL** — base de datos relacional.
- **JavaScript + CSS** — vista interactiva de horarios y paneles.
- **Composer** — solo para autoload PSR-4 (ninguna dependencia externa; en esta máquina se usa autoload manual).

## Alcance del MVP (lo que NO se hace)

- WhatsApp Business API como canal principal al cliente (sí hay enlace `wa.me` manual; canales email/WhatsApp al barbero son opt-in — doc 08).
- Facturación / recibos.
- Múltiples sucursales (una sola barbería).
- Recuperación de contraseña por correo.
- Notificaciones push tipo WebSocket al cliente (el panel del barbero sí tiene SSE/polling del contador).

## Ubicación física

```
Código:     /var/www/html/barberia/
URL local:  http://barberia.local  (vhost Apache)
BD:         barberia  (MariaDB local)
Marca UI:   El Patrón Barbershop
Logo:       public/assets/img/logo-el-patron.png
```

## Documento canónico de requisitos

La planificación completa (reglas, agregados, eventos, modelo relacional,
estructura de carpetas) está en:
`requisitos-diseno/barberia-requisitos-diseno6.md`

Si hay conflicto entre documentos de requisitos, **manda el 6**.  
Si hay conflicto entre un doc antiguo y la UI actual de marca, mandan
`06` y `10` (la implementación de marca es posterior al doc 6).
