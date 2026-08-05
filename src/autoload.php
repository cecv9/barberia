<?php

declare(strict_types=1);

/**
 * Autoloader PSR-4 manual del proyecto.
 *
 * Composer NO está instalado en esta máquina, por eso se usa este autoloader
 * propio. Si algún día se instala Composer, este archivo deja de ser necesario
 * (composer.json ya tiene la misma configuración PSR-4: "Barberia\" => "src/").
 *
 * Uso: require __DIR__ . '/autoload.php';
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Barberia\\';
    $baseDir = __DIR__ . '/';

    // ¿La clase usa nuestro prefijo?
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    // Quitar el prefijo y convertir separadores de namespace en directorios.
    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
