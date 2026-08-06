# 05 — Flujo de Agendamiento (Vista Interactiva de Horarios)

## Granularidad

Los horarios de inicio posibles se muestran cada **30 minutos**, sin importar
la duración del servicio.

## Orden del flujo (cliente)

```
1. Elegir BARBERO      (el servicio NO filtra la grilla de entrada)
2. Elegir HORARIO      (grilla de slots de 30 min)
3. Elegir SERVICIO     (al final; se valida que su duración quepa)
```

> La **landing** de bienvenida (`/`, marca El Patrón) resume estos 3 pasos
> visualmente. Ver `06-identidad-visual.md` y `10-redisenio-ui-y-seguridad-accesos.md`.

## Validación en dos fases

- **Fase 1 (grilla):** un slot de 30 min está `disponible` si no lo cubre
  ninguna cita (`pending`/`completed`) ni un `ScheduleBlock`.
- **Fase 2 (confirmación):** al elegir el servicio, se valida que su duración
  real quepa desde el horario elegido sin solaparse (misma invariante del
  agregado `Appointment`). Si no cabe → avisar y sugerir el próximo horario
  que sí calce.

No requiere tablas nuevas: se apoya en `working_days`, `schedule_blocks`
y `appointments`.

## Contrato de datos (salida para la vista)

Para un `barberId` + fecha, el servidor entrega una lista de slots:

```
{ inicio, fin, estado: disponible | ocupado | bloqueado, appointmentId?, motivo? }
```

Los slots contiguos que pertenecen a la misma cita se fusionan visualmente
en un solo bloque.

## Reutilización por actor

| Vista | Modo | Detalle |
|---|---|---|
| Cliente | Interactivo — click en slot disponible inicia la reserva | Un barbero a la vez |
| Barbero | Solo lectura — ve el detalle de sus propias citas | Su agenda personal |
| Admin | Interactivo — crea cita manual sobre slot libre de cualquier barbero | Reutiliza el flujo + selección de cliente/invitado |

## Cálculo de disponibilidad (resumen)

```
slots_del_día = expandir working_days[day_of_week] en bloques de 30 min
   (varias filas por día = horario partido, regla #20)
restar schedule_blocks que crucen
restar appointments (pending/completed) que crucen
resultado: slots con estado disponible | ocupado | bloqueado
```

La disponibilidad NO se persiste: se calcula al vuelo cada vez
(`AvailabilityCalculator` en `src/SchedulingBooking/Domain/Service/`).
