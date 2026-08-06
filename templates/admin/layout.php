<?php
/**
 * Layout del panel de administración.
 * Espera: $titulo, $contenido (HTML), $usuario (array|null), $flash (array).
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? 'Panel') ?> — El Patrón Barbershop</title>
    <link rel="stylesheet" href="/assets/css/panel.css">
    <link rel="icon" href="/assets/img/logo-el-patron.png" type="image/png">
</head>
<body class="panel">
    <aside class="sidebar">
        <a class="sidebar-marca" href="/">
            <img src="/assets/img/logo-el-patron.png" alt="">
            <span>
                <span class="marca-nombre">El Patrón</span><br>
                <span class="marca-sub">Barbershop</span>
            </span>
        </a>
        <p class="rol"><?= $usuario ? htmlspecialchars(ucfirst((string) $usuario['role'])) : '' ?></p>
        <nav>
            <?php if (($usuario['role'] ?? '') === 'admin'): ?>
                <a href="/panel" class="<?= ($rutaActual ?? '') === '/panel' ? 'activo' : '' ?>">Dashboard</a>
            <?php endif; ?>
            <?php if (($usuario['role'] ?? '') === 'barbero'): ?>
                <a href="/panel/barbero/agenda" class="<?= str_starts_with($rutaActual ?? '', '/panel/barbero/agenda') ? 'activo' : '' ?>">Mi agenda</a>
                <?php $noLeidas = \Barberia\Shared\Infrastructure\Http\ViewHelpers::unreadNotificationsCount(
                    isset($usuario['barber_id']) ? (int) $usuario['barber_id'] : null
                ); ?>
                <a href="/panel/barbero/notificaciones" class="<?= str_starts_with($rutaActual ?? '', '/panel/barbero/notificaciones') ? 'activo' : '' ?>">
                    Notificaciones
                    <span id="contador-notificaciones" class="badge-contador"
                          <?= $noLeidas > 0 ? '' : 'style="display:none"' ?>><?= $noLeidas ?></span>
                </a>
            <?php endif; ?>
            <?php if (($usuario['role'] ?? '') === 'admin'): ?>
                <a href="/panel/barberos" class="<?= str_starts_with($rutaActual ?? '', '/panel/barberos') ? 'activo' : '' ?>">Barberos</a>
                <a href="/panel/admin/citas" class="<?= str_starts_with($rutaActual ?? '', '/panel/admin/citas') ? 'activo' : '' ?>">Citas</a>
            <?php endif; ?>
        </nav>
    </aside>

    <main class="panel-contenido">
        <header class="panel-cabecera">
            <h1><?= htmlspecialchars($titulo ?? 'Panel') ?></h1>
            <div class="usuario">
                <span><?= $usuario ? htmlspecialchars((string) $usuario['name']) : '' ?></span>
                <form method="post" action="/panel/logout" class="inline">
                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                    <button type="submit" class="enlace-boton">Salir</button>
                </form>
            </div>
        </header>

        <?php if (!empty($flash['error'])): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($flash['success'])): ?>
            <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
        <?php endif; ?>

        <?= $contenido ?>
    </main>

    <?php if (($usuario['role'] ?? '') === 'barbero'): ?>
        <script src="/assets/js/panel-notifications.js" defer></script>
    <?php endif; ?>
</body>
</html>
