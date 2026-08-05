<?php

declare(strict_types=1);

namespace Barberia\Notification\Domain;

/**
 * Entidad: Notification — mensaje dirigido a un barbero sobre un evento
 * de su agenda (nueva cita, cancelación, reagendamiento, reasignación).
 *
 * Regla #3: las notificaciones son SOLO dentro del sistema (panel interno).
 */
final class Notification
{
    public const TYPE_NEW_APPOINTMENT   = 'new_appointment';
    public const TYPE_CANCELLED         = 'appointment_cancelled';
    public const TYPE_RESCHEDULED       = 'appointment_rescheduled';
    public const TYPE_REASSIGNED        = 'appointment_reassigned';

    private const VALID_TYPES = [
        self::TYPE_NEW_APPOINTMENT,
        self::TYPE_CANCELLED,
        self::TYPE_RESCHEDULED,
        self::TYPE_REASSIGNED,
    ];

    private const VALID_STATUSES = ['unread', 'read'];

    private function __construct(
        private readonly ?int $id,
        private readonly int $barberId,
        private readonly int $appointmentId,
        private readonly string $type,
        private readonly string $message,
        private string $status, // 'unread' | 'read'
        private readonly string $createdAt,
        private ?string $readAt = null
    ) {
        if (!in_array($type, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Tipo de notificación inválido: {$type}");
        }
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Estado de notificación inválido: {$status}");
        }
        if (trim($message) === '') {
            throw new \InvalidArgumentException('El mensaje de la notificación no puede estar vacío.');
        }
    }

    public static function create(
        int $barberId,
        int $appointmentId,
        string $type,
        string $message
    ): self {
        return new self(
            null,
            $barberId,
            $appointmentId,
            $type,
            $message,
            'unread',
            date('Y-m-d H:i:s')
        );
    }

    /** Hidrata desde el estado persistido (repositorio). */
    public static function fromState(
        int $id,
        int $barberId,
        int $appointmentId,
        string $type,
        string $message,
        string $status,
        string $createdAt,
        ?string $readAt = null
    ): self {
        return new self($id, $barberId, $appointmentId, $type, $message, $status, $createdAt, $readAt);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function barberId(): int
    {
        return $this->barberId;
    }

    public function appointmentId(): int
    {
        return $this->appointmentId;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function isUnread(): bool
    {
        return $this->status === 'unread';
    }

    /** Marca la notificación como leída (panel del barbero). */
    public function markAsRead(?string $now = null): void
    {
        if ($this->status !== 'read') {
            $this->status = 'read';
            $this->readAt = $now ?? date('Y-m-d H:i:s');
        }
    }

    public function readAt(): ?string
    {
        return $this->readAt;
    }
}
