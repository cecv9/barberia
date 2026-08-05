-- ============================================================
-- Sistema Barbería — Migración 002: Datos de ejemplo (seed)
-- Base de datos: barberia
--
-- Uso:
--   sudo mariadb -u root -pcecv barberia < migrations/002-seed.sql
--
-- Credenciales iniciales:
--   Admin    admin@barberia.local    / admin123
--   Barbero  barbero1@barberia.local / barbero123
--   Cliente  cliente@barberia.local  / cliente123
--
-- Los hashes se generaron con password_hash() de PHP (bcrypt, cost 12).
-- ============================================================

SET NAMES utf8mb4;

-- ── Barberos ──────────────────────────────────────────────────────────
INSERT INTO barbers (id, name, phone, email, active, created_at) VALUES
(1, 'Carlos Pérez',   '3001112233', 'carlos@barberia.local', TRUE,  NOW()),
(2, 'Andrés Gómez',   '3004445566', 'andres@barberia.local',  TRUE,  NOW()),
(3, 'Luis Martínez',  '3007778899', 'luis@barberia.local',    TRUE,  NOW());

-- ── Servicios por barbero (catálogo individual — regla #8) ─────────────
INSERT INTO services (barber_id, name, duration_minutes, price, active) VALUES
(1, 'Corte clásico',    30, 20000, TRUE),
(1, 'Corte + barba',    45, 30000, TRUE),
(1, 'Corte infantil',   30, 15000, TRUE),
(2, 'Corte clásico',    30, 20000, TRUE),
(2, 'Corte + barba',    45, 30000, TRUE),
(2, 'Barba y perfilado',20, 12000, TRUE),
(3, 'Corte clásico',    30, 20000, TRUE),
(3, 'Corte + barba',    45, 30000, TRUE),
(3, 'Tinte / color',    60, 50000, TRUE);

-- ── Horarios laborales (día: 1=lunes ... 6=sábado) ─────────────────────
-- Horario partido (regla #20): Carlos trabaja mañana y tarde con descanso.
INSERT INTO working_days (barber_id, day_of_week, start_time, end_time, active) VALUES
(1, 1, '09:00:00', '13:00:00', TRUE),
(1, 1, '15:00:00', '19:00:00', TRUE),
(1, 2, '09:00:00', '13:00:00', TRUE),
(1, 2, '15:00:00', '19:00:00', TRUE),
(1, 3, '09:00:00', '13:00:00', TRUE),
(1, 3, '15:00:00', '19:00:00', TRUE),
(1, 4, '09:00:00', '13:00:00', TRUE),
(1, 4, '15:00:00', '19:00:00', TRUE),
(1, 5, '09:00:00', '13:00:00', TRUE),
(1, 5, '15:00:00', '19:00:00', TRUE),
(1, 6, '09:00:00', '14:00:00', TRUE),
(2, 1, '10:00:00', '18:00:00', TRUE),
(2, 2, '10:00:00', '18:00:00', TRUE),
(2, 3, '10:00:00', '18:00:00', TRUE),
(2, 4, '10:00:00', '18:00:00', TRUE),
(2, 5, '10:00:00', '18:00:00', TRUE),
(2, 6, '10:00:00', '16:00:00', TRUE),
(3, 1, '11:00:00', '20:00:00', TRUE),
(3, 2, '11:00:00', '20:00:00', TRUE),
(3, 3, '11:00:00', '20:00:00', TRUE),
(3, 4, '11:00:00', '20:00:00', TRUE),
(3, 5, '11:00:00', '20:00:00', TRUE),
(3, 6, '11:00:00', '17:00:00', TRUE);

-- ── Clientes ───────────────────────────────────────────────────────────
INSERT INTO customers (name, phone, email, password_hash, created_at) VALUES
('Juan Rodríguez', '3105556677', 'cliente@barberia.local',
 '$2y$12$3uBxoQvfew714/1vk7Rn5.K4YAwyPMhcmA/yAq0.xu3/Npa7gr/PO', NOW());

INSERT INTO guest_customers (name, phone, created_at) VALUES
('Pedro Silva', '3209998877', NOW());

-- ── Staff (users) ──────────────────────────────────────────────────────
INSERT INTO users (name, email, password_hash, role, barber_id, active, created_at) VALUES
('Administrador', 'admin@barberia.local',
 '$2y$12$9U1dJ87vUob2tYz.xL.f1uSThQqAuYSkdjHNop3vVM9DDfCgu.fgC', 'admin', NULL, TRUE, NOW()),
('Carlos Pérez', 'barbero1@barberia.local',
 '$2y$12$M.xzo0bG1QvncRa9Kvpfv.HYxkp/ELl0dOsp8QYpfIr2IVN.wDx0C', 'barbero', 1, TRUE, NOW());

-- ============================================================
-- Fin migración 002
-- ============================================================
