<?php
/**
 * Registro de cliente — mismo look del portal de acceso.
 * Espera: $flash (ViewRenderer).
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta — El Patrón Barbershop</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" href="/assets/img/logo-el-patron.png" type="image/png">
</head>
<body class="pagina-auth">
    <div class="auth-bg">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="/assets/img/logo-el-patron.png" alt="El Patrón Barbershop">
                <h1>Crear cuenta</h1>
                <p>Agenda más rápido y gestiona tus citas</p>
            </div>

            <?php if (!empty($flash['error'])): ?>
                <div class="alerta alerta-error"><?= htmlspecialchars((string) $flash['error']) ?></div>
            <?php endif; ?>
            <?php if (!empty($flash['success'])): ?>
                <div class="alerta alerta-exito"><?= htmlspecialchars((string) $flash['success']) ?></div>
            <?php endif; ?>

            <form method="post" action="/registro" class="formulario">
                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>

                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required maxlength="100" autofocus>

                <label for="telefono">Teléfono *</label>
                <input type="tel" id="telefono" name="telefono" required maxlength="20"
                       placeholder="Ej: 3001234567" autocomplete="tel">

                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required maxlength="150" autocomplete="email">

                <label for="password">Contraseña * <span class="nota">(mínimo 6 caracteres)</span></label>
                <input type="password" id="password" name="password" required minlength="6"
                       autocomplete="new-password">

                <button type="submit" class="boton boton-primario">Crear cuenta</button>
            </form>

            <p class="auth-footer">
                ¿Ya tienes cuenta?
                <a class="enlace" href="/login">Inicia sesión</a>
            </p>
            <a class="auth-back" href="/">← Volver al inicio</a>
        </div>
    </div>
</body>
</html>
