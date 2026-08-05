-- ============================================================
-- Sistema Barbería — Migración 001: Esquema (10 tablas)
-- Base de datos: barberia  (MariaDB 11.x, InnoDB, utf8mb4)
-- Idempotente: se puede ejecutar varias veces sin romper nada.
--
-- Uso:
--   sudo mariadb -u root -pcecv barberia < migrations/001-schema.sql
--
-- Documentación de referencia: Sistema_documentacion/02-base-de-datos.md
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS appointment_history;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS guest_customers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS schedule_blocks;
DROP TABLE IF EXISTS working_days;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS barbers;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. barbers
-- ------------------------------------------------------------
CREATE TABLE barbers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    phone       VARCHAR(20)  NOT NULL,
    email       VARCHAR(150) NULL,
    active      BOOLEAN      NOT NULL DEFAULT TRUE,
    created_at  DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. services  (catálogo POR barbero)
-- ------------------------------------------------------------
CREATE TABLE services (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barber_id         INT UNSIGNED NOT NULL,
    name              VARCHAR(100) NOT NULL,
    duration_minutes  INT          NOT NULL,
    price             DECIMAL(8,2) NOT NULL,
    active            BOOLEAN      NOT NULL DEFAULT TRUE,
    CONSTRAINT fk_services_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (id) ON DELETE CASCADE,
    INDEX idx_services_barber_active (barber_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. working_days  (días laborales; SIN unicidad por día → horario partido)
-- ------------------------------------------------------------
CREATE TABLE working_days (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barber_id    INT UNSIGNED NOT NULL,
    day_of_week  TINYINT UNSIGNED NOT NULL COMMENT '0=domingo ... 6=sábado',
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    active       BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT fk_working_days_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (id) ON DELETE CASCADE,
    INDEX idx_working_days_barber_day (barber_id, day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. schedule_blocks  (bloqueos manuales: ausencias, imprevistos)
-- ------------------------------------------------------------
CREATE TABLE schedule_blocks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barber_id       INT UNSIGNED NOT NULL,
    start_datetime  DATETIME NOT NULL,
    end_datetime    DATETIME NOT NULL,
    reason          VARCHAR(255) NULL,
    created_at      DATETIME NOT NULL,
    CONSTRAINT fk_schedule_blocks_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (id) ON DELETE CASCADE,
    INDEX idx_schedule_blocks_barber_start_end (barber_id, start_datetime, end_datetime)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. customers  (clientes registrados — login con phone o email)
-- ------------------------------------------------------------
CREATE TABLE customers (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    phone         VARCHAR(20)  NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL,
    UNIQUE KEY uq_customers_phone (phone),
    UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. guest_customers  (invitados — se busca/crea por teléfono)
-- ------------------------------------------------------------
CREATE TABLE guest_customers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    phone       VARCHAR(20)  NOT NULL,
    created_at  DATETIME     NOT NULL,
    UNIQUE KEY uq_guest_customers_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. users  (staff interno: admin / barbero)
-- ------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','barbero') NOT NULL,
    barber_id     INT UNSIGNED NULL COMMENT 'solo si role=barbero',
    active        BOOLEAN NOT NULL DEFAULT TRUE,
    created_at    DATETIME NOT NULL,
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT fk_users_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. appointments  (TABLA CENTRAL — snapshot + FK polimórfica booker)
-- ------------------------------------------------------------
CREATE TABLE appointments (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barber_id         INT UNSIGNED NOT NULL,
    customer_id       INT UNSIGNED NULL COMMENT 'booker registrado (alternativo a guest)',
    guest_customer_id INT UNSIGNED NULL COMMENT 'booker invitado (alternativo a customer)',
    service_id        INT UNSIGNED NOT NULL COMMENT 'trazabilidad al servicio original',
    service_name      VARCHAR(100)   NOT NULL COMMENT 'snapshot congelado',
    service_duration  INT            NOT NULL COMMENT 'snapshot congelado (minutos)',
    service_price     DECIMAL(8,2)   NOT NULL COMMENT 'snapshot congelado',
    start_datetime    DATETIME NOT NULL,
    end_datetime      DATETIME NOT NULL,
    status            ENUM('pending','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
    booking_code      VARCHAR(10) NOT NULL,
    created_by        ENUM('client','admin') NOT NULL,
    created_at        DATETIME NOT NULL,
    cancelled_at      DATETIME NULL,
    completed_at      DATETIME NULL,
    no_show_at        DATETIME NULL,

    CONSTRAINT fk_appointments_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (id) ON DELETE RESTRICT,
    CONSTRAINT fk_appointments_customer FOREIGN KEY (customer_id)
        REFERENCES customers (id) ON DELETE SET NULL,
    CONSTRAINT fk_appointments_guest FOREIGN KEY (guest_customer_id)
        REFERENCES guest_customers (id) ON DELETE SET NULL,
    CONSTRAINT fk_appointments_service FOREIGN KEY (service_id)
        REFERENCES services (id) ON DELETE RESTRICT,

    -- NOTA: la exclusividad del booker (customer_id XOR guest_customer_id)
    -- se valida en la capa de dominio (Value Object Booker) y en el repositorio,
    -- porque MariaDB no permite CHECK sobre columnas FK nullable mixtas.
    CONSTRAINT chk_appointments_range CHECK (end_datetime > start_datetime),

    UNIQUE KEY uq_appointments_booking_code (booking_code),
    INDEX idx_appointments_barber_start_end (barber_id, start_datetime, end_datetime),
    INDEX idx_appointments_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. appointment_history  (auditoría — regla de negocio #19)
-- ------------------------------------------------------------
CREATE TABLE appointment_history (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id    INT UNSIGNED NOT NULL,
    action            ENUM('created','rescheduled','reassigned','cancelled','completed','no_show') NOT NULL,
    previous_data     JSON NULL COMMENT 'snapshot antes del cambio',
    new_data          JSON NULL COMMENT 'snapshot después del cambio',
    performed_by_type ENUM('client','admin','barber') NOT NULL,
    performed_by_id   INT UNSIGNED NOT NULL,
    performed_at      DATETIME NOT NULL,
    CONSTRAINT fk_history_appointment FOREIGN KEY (appointment_id)
        REFERENCES appointments (id) ON DELETE CASCADE,
    INDEX idx_history_appointment (appointment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. notifications  (panel interno del barbero)
-- ------------------------------------------------------------
CREATE TABLE notifications (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barber_id      INT UNSIGNED NOT NULL COMMENT 'destinatario',
    appointment_id INT UNSIGNED NOT NULL,
    type           ENUM('new_appointment','appointment_cancelled','appointment_rescheduled','appointment_reassigned') NOT NULL,
    message        VARCHAR(255) NOT NULL,
    status         ENUM('unread','read') NOT NULL DEFAULT 'unread',
    created_at     DATETIME NOT NULL,
    read_at        DATETIME NULL,
    CONSTRAINT fk_notifications_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_appointment FOREIGN KEY (appointment_id)
        REFERENCES appointments (id) ON DELETE CASCADE,
    INDEX idx_notifications_barber_status (barber_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Fin migración 001
-- ============================================================
