#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Generador de hash de contraseña (bcrypt) para el sistema de barbería.
 *
 * Uso:
 *   php bin/generar-hash-password.php 'MiContraseñaFuerte'
 *
 * Produce el hash que va en la columna password_hash de las tablas `users`
 * (staff: admin/barbero) y `customers` (clientes). El sistema verifica con
 * password_verify(), así que el algoritmo debe ser el mismo (PASSWORD_BCRYPT,
 * cost 12 — igual que el seed original).
 *
 * FLUJO recomendado para rotar credenciales en producción:
 *   1. php bin/generar-hash-password.php 'NuevaClaveAdmin'   → copia el hash
 *   2. mysql -u USUARIO -p barberia -e "UPDATE users SET password_hash='<hash>' WHERE email='admin@barberia.local';"
 *
 * NUNCA pongas la contraseña en texto plano en la BD, en git ni en la doc.
 */

if ($argc < 2 || $argv[1] === '') {
    fwrite(STDERR, "Uso: php bin/generar-hash-password.php 'ContraseñaEnTextoPlano'\n");
    exit(1);
}

$plano = $argv[1];

if (mb_strlen($plano) < 8) {
    fwrite(STDERR, "ADVERTENCIA: usa al menos 8 caracteres para una contraseña segura.\n");
}

$hash = password_hash($plano, PASSWORD_BCRYPT, ['cost' => 12]);

echo $hash . PHP_EOL;

// Verificación de sanidad: el hash generado debe validar contra el original.
if (!password_verify($plano, $hash)) {
    fwrite(STDERR, "ERROR: el hash generado no verifica (no debería ocurrir).\n");
    exit(1);
}
