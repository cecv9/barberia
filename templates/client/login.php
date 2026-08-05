<?php /** Vista: login de cliente (Identity — regla #17: teléfono O email). Espera: $flash. */ ?>
<?php $titulo = 'Iniciar sesión'; ob_start(); ?>
    <section class="hero tarjeta">
        <h2>Iniciar sesión</h2>
        <p>Usa tu teléfono o tu email + contraseña.</p>
    </section>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <form method="post" action="/login" class="formulario tarjeta">
        <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>

        <input type="hidden" name="next" value="<?= htmlspecialchars((string) ($_GET['next'] ?? '/mi-cuenta')) ?>">

        <label for="identificador">Teléfono o email *</label>
        <input type="text" id="identificador" name="identificador" required autofocus
               placeholder="3001234567 o cliente@barberia.local">

        <label for="password">Contraseña *</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="boton boton-primario">Entrar</button>
    </form>

    <p class="nota">¿No tienes cuenta? <a class="enlace" href="/registro">Regístrate gratis</a></p>
<?php $contenido = (string) ob_get_clean(); include __DIR__ . '/../layout/base.php'; ?>
