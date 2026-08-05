<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Http;

use Barberia\Shared\Infrastructure\Auth\StaffSession;

/**
 * Renderizador de vistas compartido.
 *
 * UNIFICA el patrón de renderizado de TODOS los controladores y elimina la
 * clase de bugs de "variable indefinida en la vista": siempre inyecta:
 *   - $usuario    (sesión de staff, o null)   → lo usa templates/admin/layout.php
 *   - $flash      (mensajes de una petición)  → lo usan todas las vistas
 *   - $rutaActual (URI actual)                → lo usa la sidebar del panel
 *
 * Uso:
 *   return ViewRenderer::render('admin/appointments/index', [
 *       'appointments' => $rows,
 *       'barbers'      => $barbers,
 *   ]);
 */
final class ViewRenderer
{
    private function __construct()
    {
    }

    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], int $status = 200): Response
    {
        // Solo nombres de vista conocidos (letras, números, guiones y '/');
        // bloquea '..', null bytes y rutas absolutas antes del include.
        if (preg_match('#^[a-zA-Z0-9_-]+(/[a-zA-Z0-9_-]+)*$#', $view) !== 1) {
            throw new \InvalidArgumentException('Nombre de vista inválido.');
        }

        $templatesDir = dirname(__DIR__, 4) . '/templates/';
        $file = realpath($templatesDir . $view . '.php');

        if ($file === false || !str_starts_with($file, realpath($templatesDir) . DIRECTORY_SEPARATOR)) {
            throw new \InvalidArgumentException("Vista no encontrada: {$view}");
        }

        $data['usuario']    ??= StaffSession::user();
        $data['flash']      ??= Flash::pull();
        $data['rutaActual'] ??= $_SERVER['REQUEST_URI'] ?? '/';

        ob_start();
        extract($data, EXTR_SKIP);
        include $file;
        $content = (string) ob_get_clean();

        return Response::html($content, $status);
    }
}
