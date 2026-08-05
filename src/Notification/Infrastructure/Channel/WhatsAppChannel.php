<?php

declare(strict_types=1);

namespace Barberia\Notification\Infrastructure\Channel;

use Barberia\Notification\Domain\Channel\NotificationChannelInterface;
use Barberia\Notification\Domain\Channel\Recipient;

/**
 * Canal de WhatsApp vía la API oficial de Meta (WhatsApp Business Cloud API).
 *
 * REQUISITOS PREVIOS (sin esto el canal no puede activarse):
 *  1. Cuenta de Meta Business verificada (business.facebook.com).
 *  2. App en developers.facebook.com con el producto "WhatsApp" agregado.
 *  3. Un número de teléfono registrado en la app → su PHONE_NUMBER_ID.
 *  4. Un token de acceso permanente (System User token con permiso
 *     whatsapp_business_messaging).
 *
 * Configuración (.env):
 *   NOTIFY_WHATSAPP_ENABLED=true
 *   WHATSAPP_TOKEN=EAAG...            (token de acceso)
 *   WHATSAPP_PHONE_ID=123456789012345 (id del número emisor, NO el número)
 *
 * LIMITACIÓN IMPORTANTE (política de Meta): un mensaje de texto libre solo
 * se entrega si el destinatario escribió al número en las últimas 24 horas
 * ("ventana de servicio"). Fuera de esa ventana Meta exige PLANTILLAS
 * aprobadas. Para avisos de citas a los barberos del propio negocio, lo
 * práctico es que cada barbero envíe un "hola" inicial al número del
 * sistema — o registrar una plantilla y adaptar payload() a
 * type=template.
 *
 * El teléfono del destinatario debe incluir código de país (ej. 52155...).
 */
final class WhatsAppChannel implements NotificationChannelInterface
{
    private const API_URL = 'https://graph.facebook.com/v20.0/%s/messages';
    private const TIMEOUT_SECONDS = 5;

    public function __construct(
        private readonly string $token,
        private readonly string $phoneNumberId
    ) {
    }

    public function name(): string
    {
        return 'whatsapp';
    }

    public function send(Recipient $recipient, string $subject, string $body): bool
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $recipient->phone()) ?? '';

        if (strlen($phone) < 10) {
            error_log("WhatsAppChannel: destinatario '{$recipient->name()}' sin teléfono válido; se omite.");

            return false;
        }

        $payload = json_encode([
            'messaging_product' => 'whatsapp',
            'to'                => $phone,
            'type'              => 'text',
            'text'              => ['body' => $subject . "\n\n" . $body],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init(sprintf(self::API_URL, $this->phoneNumberId));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->token,
                'Content-Type: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        $status   = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false || $status >= 400) {
            error_log(sprintf(
                'WhatsAppChannel: envío falló (HTTP %d) para %s: %s',
                $status,
                $phone,
                $error !== '' ? $error : (string) $response
            ));

            return false;
        }

        return true;
    }
}
