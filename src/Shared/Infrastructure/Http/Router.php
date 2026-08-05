<?php

declare(strict_types=1);

namespace Barberia\Shared\Infrastructure\Http;

/**
 * Router simple (sin frameworks).
 *
 * Las rutas se definen en config/routes.php como:
 *   [MÉTODO, '/ruta', Handler]
 *
 * Handler puede ser:
 *   - un callable: function (Request $req): Response
 *   - un string "Controller@metodo" — el controlador se resuelve por PSR-4
 *     (namespace Barberia\...\Http\Controller\).
 *
 * Soporta parámetros de ruta con {nombre} (ej. /citas/{id}).
 */
final class Router
{
    /** @var array<int, array{0: string, 1: string, 2: mixed}> */
    private array $routes = [];

    /**
     * Registra una ruta.
     *
     * @param string $method  GET|POST|PUT|PATCH|DELETE
     * @param string $pattern /ruta, con {param} opcionales
     * @param mixed  $handler callable o "Clase@metodo"
     */
    public function add(string $method, string $pattern, mixed $handler): void
    {
        $this->routes[] = [strtoupper($method), $pattern, $handler];
    }

    public function get(string $pattern, mixed $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, mixed $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /**
     * Intenta hacer match de la petición contra las rutas registradas.
     * Devuelve [handler, params] o null si no hay coincidencia.
     */
    public function match(Request $request): ?array
    {
        $method = $request->method();
        $path   = $request->path();

        foreach ($this->routes as [$routeMethod, $pattern, $handler]) {
            if ($routeMethod !== $method) {
                continue;
            }

            // Convertir {param} en regex: ([^/]+)
            $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
            $regex = '#^' . $regex . '$#';

            if (preg_match($regex, $path, $matches) === 1) {
                $params = array_filter(
                    $matches,
                    fn ($key) => !is_int($key),
                    ARRAY_FILTER_USE_KEY
                );

                return [$handler, $params];
            }
        }

        return null;
    }

    /**
     * Invoca el handler de una ruta con la petición y devuelve la Response.
     */
    public function dispatch(Request $request): Response
    {
        $matched = $this->match($request);

        if ($matched === null) {
            return Response::notFound();
        }

        [$handler, $params] = $matched;

        // Parámetros de ruta numéricos ({id}, {serviceId}...) llegan como string;
        // se convierten a int para que los controladores reciban el tipo correcto.
        $params = array_map(static function (mixed $value): mixed {
            return is_string($value) && preg_match('/^\d+$/', $value) === 1
                ? (int) $value
                : $value;
        }, $params);

        if (is_callable($handler)) {
            return $handler($request, ...array_values($params));
        }

        if (is_string($handler) && str_contains($handler, '@')) {
            [$controllerClass, $method] = explode('@', $handler, 2);
            $fqcn = 'Barberia\\' . ltrim($controllerClass, '\\');

            if (!class_exists($fqcn)) {
                error_log("Router: controlador no encontrado: {$fqcn}");
                return Response::error('Error de configuración de la ruta', 500);
            }

            $controller = new $fqcn();

            if (!method_exists($controller, $method)) {
                error_log("Router: método no encontrado: {$controllerClass}@{$method}");
                return Response::error('Error de configuración de la ruta', 500);
            }

            return $controller->{$method}($request, ...array_values($params));
        }

        return Response::error('Handler inválido para la ruta', 500);
    }
}
