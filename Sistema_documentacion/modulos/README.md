# Documentación por Módulo

Cada bounded context (y cada fase de implementación) tiene su documento aquí.
**Regla de oro: si tocas código de un módulo y este documento no existe, créalo.
Si existe, actualízalo.** Así cualquier agente de IA o desarrollador puede
continuar el trabajo sin contexto previo.

## Índice

| Doc | Módulo / Fase | Estado |
|---|---|---|
| `00-esqueleto-shared-kernel.md` | Esqueleto del proyecto + Shared Kernel | ✅ Implementado |
| `01-scheduling-booking.md` | Scheduling / Booking (core) | ✅ Implementado (flujo completo + eventos + reasignación) |
| `02-barber-management.md` | Barber Management | ✅ Implementado |
| `03-notification.md` | Notification | ✅ Implementado (parte reactiva + panel del barbero) |
| `04-identity.md` | Identity / Customer + Staff | ✅ Implementado (registro/login clientes, staff consolidado, invitados, throttle staff, accesos separados) |
| `05-vista-horarios.md` | Vista interactiva de horarios (JS) | ✅ Implementado dentro del módulo 01 (grilla 30 min, 2 fases) |

Documentación transversal de UI/marca (no es un bounded context):  
`../06-identidad-visual.md` + `../10-redisenio-ui-y-seguridad-accesos.md`.

## Orden de implementación — ESTADO FINAL

1. ✅ **Barber Management** — hecho.
2. ✅ **Scheduling / Booking (core)** — hecho: flujo completo del cliente,
   disponibilidad, bookingCode, historial, eventos y reasignación admin.
3. ✅ **Notification** — hecho: parte reactiva + panel del barbero.
4. ✅ **Identity** — hecho: registro/login de clientes, staff consolidado,
   GuestCustomerService reemplazado.
5. ✅ **Vista de horarios** — hecha dentro del módulo 01.

**Los 6 módulos de la planificación están implementados.** Quedan mejoras
menores opcionales (detalles de UI, pulido) documentadas en cada módulo.

## Plantilla para un documento de módulo

```markdown
# <Nombre del Módulo>

## Responsabilidad
<qué hace este bounded context>

## Archivos
| Archivo | Qué contiene |
|---|---|
| src/<Contexto>/Domain/... | ... |

## Reglas de negocio aplicadas
<qué reglas de las 21 implementa y cómo>

## Eventos publicados / consumidos
<qué eventos emite o escucha>

## Endpoints / rutas
| Método | Ruta | Descripción |

## Comandos / Queries
<casos de uso implementados>

## Notas de implementación
<decisiones tomadas durante el desarrollo>
```

---

*Este índice se actualiza conforme se implementa cada módulo.*
