<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?? 'Sistema Barbería' ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php
    $clienteLogueado = \Barberia\Shared\Infrastructure\Auth\CustomerSession::isLoggedIn();
    $clienteNombre   = $clienteLogueado ? (\Barberia\Shared\Infrastructure\Auth\CustomerSession::user()['name'] ?? '') : '';
    $staffLogueado   = \Barberia\Shared\Infrastructure\Auth\StaffSession::isLoggedIn();
    ?>
    <header class="cabecera">
        <h1>Sistema Barbería</h1>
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
                <a href="/registro">Registrarse</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="contenido">
        <?= $contenido ?? '' ?>
    </main>

    <footer class="pie">
        <p>&copy; <?= date('Y') ?> Sistema Barbería</p>
    </footer>

    <script src="/assets/js/app.js"></script>
</body>
</html>
