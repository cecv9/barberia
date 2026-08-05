<?php
/**
 * Vista: Mi cuenta (cliente registrado — historia #10).
 * Espera: $customer (array sesión), $appointments (read model), $flash.
 */
$titulo = 'Mi cuenta';
$estados = [
    'pending'   => ['Pendiente', 'badge-ok'],
    'completed' => ['Completada', 'badge-off'],
    'cancelled' => ['Cancelada', 'badge-off'],
    'no_show'   => ['No asistió', 'badge-off'],
];

$ahora = date('Y-m-d H:i:s');
$futuras = array_filter($appointments, fn ($a) => $a['status'] === 'pending' && $a['start_datetime'] > $ahora);
$pasadas = array_filter($appointments, fn ($a) => $a['status'] !== 'pending' || $a['start_datetime'] <= $ahora);

ob_start();
?>
    <section class="hero tarjeta">
        <h2>Hola, <?= htmlspecialchars((string) $customer['name']) ?> 👋</h2>
        <p class="nota"><?= htmlspecialchars((string) $customer['phone']) ?> · <?= htmlspecialchars((string) $customer['email']) ?></p>
        <a class="boton boton-secundario" href="/agendar">Agendar nueva cita</a>
    </section>

    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <section class="tarjeta">
        <h3>Próximas citas</h3>
        <?php if (count($futuras) === 0): ?>
            <p class="nota">No tienes citas próximas.</p>
        <?php else: ?>
            <?php foreach ($futuras as $cita): ?>
                <?php $est = $estados[$cita['status']] ?? ['?', 'badge-off']; ?>
                <div class="cita-lista">
                    <div>
                        <strong><?= htmlspecialchars((string) $cita['service_name']) ?></strong>
                        <span class="nota"> con <?= htmlspecialchars((string) $cita['barber_name']) ?> ·
                        <?= date('d/m/Y H:i', strtotime($cita['start_datetime'])) ?></span>
                    </div>
                    <div class="cita-acciones">
                        <span class="badge <?= $est[1] ?>"><?= $est[0] ?></span>
                        <a class="enlace" href="/citas/<?= htmlspecialchars((string) $cita['booking_code']) ?>">Gestionar</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="tarjeta">
        <h3>Historial de citas</h3>
        <?php if (count($pasadas) === 0): ?>
            <p class="nota">Aún no tienes citas pasadas.</p>
        <?php else: ?>
            <?php foreach ($pasadas as $cita): ?>
                <?php $est = $estados[$cita['status']] ?? ['?', 'badge-off']; ?>
                <div class="cita-lista">
                    <div>
                        <strong><?= htmlspecialchars((string) $cita['service_name']) ?></strong>
                        <span class="nota"> con <?= htmlspecialchars((string) $cita['barber_name']) ?> ·
                        <?= date('d/m/Y H:i', strtotime($cita['start_datetime'])) ?></span>
                    </div>
                    <span class="badge <?= $est[1] ?>"><?= $est[0] ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <form method="post" action="/logout" class="tarjeta">
        <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
        <button type="submit" class="boton boton-peligro">Cerrar sesión</button>
    </form>
<?php $contenido = (string) ob_get_clean(); include __DIR__ . '/../layout/base.php'; ?>
