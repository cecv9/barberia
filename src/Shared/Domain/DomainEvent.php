<?php

declare(strict_types=1);

namespace Barberia\Shared\Domain;

/**
 * Interfaz base de todos los eventos de dominio.
 *
 * Los eventos son la forma en que los bounded contexts se comunican entre sí
 * sin acoplarse. El agregado Appointment (SchedulingBooking) es el principal
 * emisor; Notification es su principal consumidor.
 *
 * Ver Sistema_documentacion/01-arquitectura.md (sección "Eventos de dominio").
 */
interface DomainEvent
{
    /**
     * Identificador del agregado que originó el evento (ej. appointmentId).
     */
    public function aggregateId(): string|int;

    /**
     * Momento en que ocurrió el evento (formato 'Y-m-d H:i:s').
     */
    public function occurredAt(): string;

    /**
     * Nombre del evento (ej. 'appointment.created').
     * Útil para logging y depuración.
     */
    public function eventName(): string;
}
