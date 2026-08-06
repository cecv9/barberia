<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(($titulo ?? 'Inicio') . ' — El Patrón Barbershop') ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" href="/assets/img/logo-el-patron.png" type="image/png">
</head>
<body>
    <?php
    $clienteLogueado = \Barberia\Shared\Infrastructure\Auth\CustomerSession::isLoggedIn();
    $clienteNombre   = $clienteLogueado ? (\Barberia\Shared\Infrastructure\Auth\CustomerSession::user()['name'] ?? '') : '';
    $staffLogueado   = \Barberia\Shared\Infrastructure\Auth\StaffSession::isLoggedIn();
    ?>
    <header class="cabecera">
        <a class="cabecera-marca" href="/">
            <img src="/assets/img/logo-el-patron.png" alt="">
            <span class="marca-texto">
                <span class="marca-nombre">El Patrón</span>
                <span class="marca-sub">Barbershop</span>
            </span>
        </a>
        <nav>
            <a href="/">Inicio</a>
            <a href="/barberos">Barberos</a>
            <a href="/agendar">Agendar</a>
            <?php if ($staffLogueado): ?>
                <a href="/panel">Panel</a>
            <?php endif; ?>
            <?php if ($clienteLogueado): ?>
                <a href="/mi-cuenta">Mi cuenta (<?= htmlspecialchars((string) $clienteNombre) ?>)</a>
            <?php else: ?>
                <a href="/login">Entrar</a>
                <a class="nav-cta" href="/registro">Registrarse</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="contenido<?= ($titulo ?? '') === 'Inicio' ? ' contenido-ancho' : '' ?>">
        <?= $contenido ?? '' ?>
    </main>

    <footer class="pie">
        <p>&copy; <?= date('Y') ?> <strong>El Patrón Barbershop</strong> · Agenda con estilo</p>
    </footer>

    <script src="/assets/js/app.js"></script>
</body>
</html>
