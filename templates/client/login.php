<?php
/**
 * Login de CLIENTE — no enlaza ni menciona el acceso del personal.
 * Variables: $flash, $next (opcional).
 */
$next = (string) ($next ?? '/mi-cuenta');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — El Patrón Barbershop</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" href="/assets/img/logo-el-patron.png" type="image/png">
</head>
<body class="pagina-auth">
    <div class="auth-bg">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="/assets/img/logo-el-patron.png" alt="El Patrón Barbershop">
                <h1>El Patrón</h1>
                <p>Barbershop · Acceso de clientes</p>
            </div>

            <?php if (!empty($flash['error'])): ?>
                <div class="alerta alerta-error"><?= htmlspecialchars((string) $flash['error']) ?></div>
            <?php endif; ?>
            <?php if (!empty($flash['success'])): ?>
                <div class="alerta alerta-exito"><?= htmlspecialchars((string) $flash['success']) ?></div>
            <?php endif; ?>

            <form method="post" action="/login" class="formulario">
                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">

                <label for="identificador">Teléfono o email *</label>
                <input type="text" id="identificador" name="identificador" required autofocus
                       placeholder="3001234567 o tu@email.com"
                       autocomplete="username">

                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password" required
                       autocomplete="current-password">

                <button type="submit" class="boton boton-primario">Entrar</button>
            </form>

            <p class="auth-footer">
                ¿No tienes cuenta?
                <a class="enlace" href="/registro">Regístrate gratis</a>
            </p>
            <a class="auth-back" href="/">← Volver al inicio</a>
        </div>
    </div>
</body>
</html>
