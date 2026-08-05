# 02 — Base de Datos

Base de datos **`barberia`** en MariaDB local. Charset: **utf8mb4** (recomendado
para texto en español). Motor: InnoDB (FKs y transacciones).

Los scripts de creación están en `migrations/` y son idempotentes
(`DROP TABLE IF EXISTS` + `CREATE TABLE`).

## Diagrama de tablas

```
barbers ─┬─< services          (un barbero ofrece muchos servicios)
         ├─< working_days      (días laborales, horario partido permitido)
         ├─< schedule_blocks   (bloqueos manuales: ausencias, imprevistos)
         ├─< appointments      (citas: la tabla central)
         └─< users             (staff: admin/barbero; barber_id nullable)

customers ─┬─< appointments (customer_id nullable)
           └─ (registrados con cuenta)

guest_customers ─< appointments (guest_customer_id nullable)
                   (invitados, identificados por teléfono)

appointments ─< appointment_history (auditoría de cada cambio)
appointments ─< notifications (notificaciones al barbero por cita)
```

## Las 10 tablas

### 1. `barbers`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(20) | NOT NULL |
| email | VARCHAR(150) | NULL |
| active | BOOLEAN | NOT NULL, default TRUE |
| created_at | DATETIME | NOT NULL |

### 2. `services`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| name | VARCHAR(100) | NOT NULL |
| duration_minutes | INT | NOT NULL |
| price | DECIMAL(8,2) | NOT NULL |
| active | BOOLEAN | NOT NULL, default TRUE |

Índice: `(barber_id, active)`.

### 3. `working_days`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| day_of_week | TINYINT | NOT NULL (0=domingo … 6=sábado) |
| start_time | TIME | NOT NULL |
| end_time | TIME | NOT NULL |
| active | BOOLEAN | NOT NULL, default TRUE |

> SIN unicidad por día → permite horario partido (ej. mañana y tarde).
> Índice: `(barber_id, day_of_week)`.

### 4. `schedule_blocks`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| start_datetime | DATETIME | NOT NULL |
| end_datetime | DATETIME | NOT NULL |
| reason | VARCHAR(255) | NULL |
| created_at | DATETIME | NOT NULL |

Índice: `(barber_id, start_datetime, end_datetime)`.

### 5. `customers` (registrados)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(20) | UNIQUE, NOT NULL |
| email | VARCHAR(150) | UNIQUE, NOT NULL |
| password_hash | VARCHAR(255) | NOT NULL |
| created_at | DATETIME | NOT NULL |

### 6. `guest_customers` (invitados)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(20) | UNIQUE, NOT NULL |
| created_at | DATETIME | NOT NULL |

### 7. `users` (staff: admin/barbero)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(150) | UNIQUE, NOT NULL |
| password_hash | VARCHAR(255) | NOT NULL |
| role | ENUM(admin, barbero) | NOT NULL |
| barber_id | INT | FK → barbers.id, NULL (solo si role=barbero) |
| active | BOOLEAN | NOT NULL, default TRUE |
| created_at | DATETIME | NOT NULL |

### 8. `appointments` (TABLA CENTRAL)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id |
| customer_id | INT | FK → customers.id, NULL |
| guest_customer_id | INT | FK → guest_customers.id, NULL |
| service_id | INT | FK → services.id |
| service_name | VARCHAR(100) | NOT NULL (snapshot congelado) |
| service_duration | INT | NOT NULL (snapshot congelado) |
| service_price | DECIMAL(8,2) | NOT NULL (snapshot congelado) |
| start_datetime | DATETIME | NOT NULL |
| end_datetime | DATETIME | NOT NULL |
| status | ENUM(pending, completed, cancelled, no_show) | NOT NULL, default pending |
| booking_code | VARCHAR(10) | UNIQUE, NOT NULL |
| created_by | ENUM(client, admin) | NOT NULL |
| created_at | DATETIME | NOT NULL |
| cancelled_at | DATETIME | NULL |
| completed_at | DATETIME | NULL |
| no_show_at | DATETIME | NULL |

> **FK polimórfica:** MySQL no soporta una FK que apunte a dos tablas. Se usan
> dos columnas FK nullable (`customer_id` / `guest_customer_id`); solo una lleva
> valor según el tipo de booker. Mantiene integridad referencial real.
>
> **Snapshot de servicio:** `service_name`, `service_duration`, `service_price`
> son una COPIA congelada al agendar. Cambios futuros en `services` NO afectan
> citas ya creadas (regla de negocio #10).
>
> Índice clave: `(barber_id, start_datetime, end_datetime)` — para disponibilidad
> y detección de solapamientos. Índice único: `booking_code`.

### 9. `appointment_history` (auditoría)
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| appointment_id | INT | FK → appointments.id |
| action | ENUM(created, rescheduled, reassigned, cancelled, completed, no_show) | NOT NULL |
| previous_data | JSON | NULL |
| new_data | JSON | NULL |
| performed_by_type | ENUM(client, admin, barber) | NOT NULL |
| performed_by_id | INT | NOT NULL |
| performed_at | DATETIME | NOT NULL |

Índice: `(appointment_id)`.

### 10. `notifications`
| Columna | Tipo | Restricciones |
|---|---|---|
| id | INT | PK, AUTO_INCREMENT |
| barber_id | INT | FK → barbers.id (destinatario) |
| appointment_id | INT | FK → appointments.id |
| type | ENUM(new_appointment, appointment_cancelled, appointment_rescheduled, appointment_reassigned) | NOT NULL |
| message | VARCHAR(255) | NOT NULL |
| status | ENUM(unread, read) | NOT NULL, default unread |
| created_at | DATETIME | NOT NULL |
| read_at | DATETIME | NULL |

Índice: `(barber_id, status)` — alimenta el panel de notificaciones del barbero.

## Consultas clave que soporta el modelo

1. **Disponibilidad de un barbero en una fecha:** `working_days` del día +
   restar `schedule_blocks` y `appointments` (status pending/completed) que se
   crucen → slots libres de 30 min.
2. **Solapamiento al crear cita:** `WHERE barber_id=? AND status IN ('pending','completed')
   AND start_datetime < ?nuevoEnd AND end_datetime > ?nuevoStart`.
3. **Agenda del barbero:** `appointments WHERE barber_id=? AND status='pending'
   ORDER BY start_datetime`.
4. **Cita por bookingCode:** `appointments WHERE booking_code=?`.
