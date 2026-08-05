<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Http;

/**
 * Respuesta HTTP de la aplicación.
 *
 * Permite a los controladores devolver HTML (vista renderizada) o JSON sin
 * mezclar lógica de salida. Se envía al cliente al final del front controller.
 */
final class Response
{
    public function __construct(
        private readonly string $content = '',
        private readonly int $status = 200,
        private readonly array $headers = []
    ) {
    }

    public static function html(string $content, int $status = 200): self
    {
        return new self($content, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    /**
     * Redirección SIEMPRE interna: la aplicación solo redirige a rutas propias.
     * Se neutralizan URLs absolutas ('https://...'), protocolo-relativas
     * ('//evil.com', '/\evil.com') e inyección de cabeceras (CR/LF).
     */
    public static function redirect(string $url, int $status = 302): self
    {
        $url = str_replace(["\r", "\n", "\0"], '', $url);

        if ($url === '' || preg_match('#^/(?![/\\\\])#', $url) !== 1) {
            $url = '/';
        }

        return new self('', $status, ['Location' => $url]);
    }

    public static function notFound(string $message = 'Página no encontrada'): self
    {
        return self::html($message, 404);
    }

    public static function error(string $message, int $status = 500): self
    {
        return self::json(['error' => $message], $status);
    }

    public function send(): void
    {
        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        echo $this->content;
    }
}
