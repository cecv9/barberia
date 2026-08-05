<?php

declare(strict_types=1);

namespace Barberia\Notification\Infrastructure\Channel;

use Barberia\Notification\Domain\Channel\NotificationChannelInterface;
use Barberia\Notification\Domain\Channel\Recipient;

/**
 * Canal de email basado en mail() de PHP.
 *
 * Requiere un MTA configurado en el servidor (postfix/sendmail o el
 * sendmail_path de php.ini). Si el barbero no tiene email registrado o el
 * envío falla, se registra en error_log y se devuelve false — nunca rompe
 * el flujo principal.
 *
 * Configuración (.env):
 *   NOTIFY_EMAIL_ENABLED=true
 *   NOTIFY_EMAIL_FROM="Sistema Barbería <no-reply@barberia.local>"
 */
final class EmailChannel implements NotificationChannelInterface
{
    public function __construct(private readonly string $from)
    {
    }

    public function name(): string
    {
        return 'email';
    }

    public function send(Recipient $recipient, string $subject, string $body): bool
    {
        $email = $recipient->email();

        if ($email === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            error_log("EmailChannel: destinatario '{$recipient->name()}' sin email válido; se omite.");

            return false;
        }

        $headers = [
            'From'                      => $this->from,
            'Content-Type'              => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => '8bit',
            'X-Mailer'                  => 'SistemaBarberia',
        ];

        // Codificar el asunto para soportar acentos/ñ (RFC 2047).
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        $sent = @mail(
            $email,
            $encodedSubject,
            $body,
            implode("\r\n", array_map(
                static fn (string $k, string $v): string => "{$k}: {$v}",
                array_keys($headers),
                $headers
            ))
        );

        if (!$sent) {
            error_log("EmailChannel: mail() falló para {$email} (¿hay MTA configurado en el servidor?).");
        }

        return $sent;
    }
}
