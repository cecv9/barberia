<?php /** Vista: login del panel de staff (admin/barbero). */ ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso — Sistema Barbería</title>
    <link rel="stylesheet" href="/assets/css/panel.css">
</head>
<body class="pagina-login">
    <div class="tarjeta-login">
        <h1>Sistema Barbería</h1>
        <p class="sub">Panel de administración</p>

        <?php if (!empty($flash['error'])): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($flash['success'])): ?>
            <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
        <?php endif; ?>

        <form method="post" action="/panel/login" class="formulario">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autofocus autocomplete="username">

            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit" class="boton boton-primario">Entrar</button>
        </form>
    </div>
</body>
</html>
