<?php

declare(strict_types=1);

namespace Barberia\Identity\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value object: Password (política de contraseña + hash bcrypt).
 *
 * En BD solo se guarda el hash (password_hash de PHP, nunca texto plano).
 * La verificación usa password_verify.
 */
final class Password
{
    private function __construct(private readonly string $hash)
    {
    }

    /** Genera el hash desde una contraseña en texto plano (registro). */
    public static function fromPlain(string $plainPassword): self
    {
        if (strlen($plainPassword) < 6) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 6 caracteres.');
        }
        if (strlen($plainPassword) > 72) {
            throw new InvalidArgumentException('La contraseña no puede superar 72 caracteres.');
        }

        return new self(password_hash($plainPassword, PASSWORD_DEFAULT));
    }

    /** Construye desde un hash ya generado (hidratación desde BD). */
    public static function fromHash(string $hash): self
    {
        if (!str_starts_with($hash, '$2')) {
            throw new InvalidArgumentException('Hash de contraseña inválido.');
        }

        return new self($hash);
    }

    public function hash(): string
    {
        return $this->hash;
    }

    public function verify(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->hash);
    }
}
