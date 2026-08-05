# 00 — Visión General

## ¿Qué es?

Sistema de agendamiento de citas para una barbería. Los clientes reservan su
corte eligiendo barbero, servicio y horario; los barberos gestionan su agenda
desde un panel interno con notificaciones; el administrador controla barberos,
horarios y bloqueos.

## Los tres actores

| Actor | Qué puede hacer |
|---|---|
| **Cliente** | Ver barberos y servicios, ver disponibilidad, agendar, cancelar y reagendar su cita. Puede ser invitado (solo teléfono) o registrado (cuenta). |
| **Barbero** | Ver su agenda del día/semana, recibir notificaciones internas de nuevas citas/cancelaciones/reagendamientos, marcar citas como completadas o no-show. |
| **Administrador** | Gestionar barberos, servicios, horarios, bloqueos; crear citas manualmente (ej. por teléfono); reasignar citas a otros barberos; ver todas las citas. |

## Stack (decisiones cerradas)

- **PHP 8.4 puro** — sin frameworks, sin motor de plantillas (PHP es el template engine).
- **DDD (Domain-Driven Design)** — 4 bounded contexts.
- **MariaDB / MySQL** — base de datos relacional.
- **JavaScript + CSS** — vista interactiva de horarios y paneles.
- **Composer** — solo para autoload PSR-4 (ninguna dependencia externa).

## Alcance del MVP (lo que NO se hace)

- WhatsApp Business API (solo enlace `wa.me` manual).
- Facturación / recibos.
- Múltiples sucursales (una sola barbería).
- Recuperación de contraseña por correo.
- Notificaciones push en tiempo real (el panel se actualiza con recarga/polling simple).

## Ubicación física

```
Código:     /var/www/html/barberia/
URL local:  http://barberia.local  (vhost Apache)
BD:         barberia  (MariaDB local)
```

## Documento canónico

La planificación completa (reglas, agregados, eventos, modelo relacional,
estructura de carpetas) está en:
`requisitos-diseno/barberia-requisitos-diseno6.md`
