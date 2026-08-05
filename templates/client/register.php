<?php /** Vista: registro de cliente (Identity — historia #9). Espera: $flash. */ ?>
<?php $titulo = 'Crear cuenta'; ob_start(); ?>
    <section class="hero tarjeta">
        <h2>Crear cuenta</h2>
        <p>Agenda más rápido y gestiona tus citas desde "Mi cuenta".</p>
    </section>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>

    <form method="post" action="/registro" class="formulario tarjeta">
        <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>

        <label for="nombre">Nombre *</label>
        <input type="text" id="nombre" name="nombre" required maxlength="100">

        <label for="telefono">Teléfono *</label>
        <input type="tel" id="telefono" name="telefono" required maxlength="20"
               placeholder="Ej: 3001234567">

        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required maxlength="150">

        <label for="password">Contraseña * <span class="nota">(mínimo 6 caracteres)</span></label>
        <input type="password" id="password" name="password" required minlength="6">

        <button type="submit" class="boton boton-primario">Crear cuenta</button>
    </form>

    <p class="nota">¿Ya tienes cuenta? <a class="enlace" href="/login">Inicia sesión</a></p>
<?php $contenido = (string) ob_get_clean(); include __DIR__ . '/../layout/base.php'; ?>
