<?php
/**
 * Login de STAFF (admin/barbero) — NO se enlaza desde la web pública.
 * Misma estética de marca; sin pestañas ni mención de registro de clientes.
 * Variables: $flash.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso — El Patrón Barbershop</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" href="/assets/img/logo-el-patron.png" type="image/png">
</head>
<body class="pagina-auth">
    <div class="auth-bg">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="/assets/img/logo-el-patron.png" alt="El Patrón Barbershop">
                <h1>El Patrón</h1>
                <p>Acceso interno</p>
            </div>

            <?php if (!empty($flash['error'])): ?>
                <div class="alerta alerta-error"><?= htmlspecialchars((string) $flash['error']) ?></div>
            <?php endif; ?>
            <?php if (!empty($flash['success'])): ?>
                <div class="alerta alerta-exito"><?= htmlspecialchars((string) $flash['success']) ?></div>
            <?php endif; ?>

            <form method="post" action="/panel/login" class="formulario">
                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>

                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required autofocus
                       autocomplete="username">

                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password" required
                       autocomplete="current-password">

                <button type="submit" class="boton boton-primario">Entrar</button>
            </form>
        </div>
    </div>
</body>
</html>
