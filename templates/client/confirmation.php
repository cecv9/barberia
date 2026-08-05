<?php
/**
 * Vista: confirmación / gestión de la cita (cliente).
 * Espera: $row (fila enriquecida del read model), $flash.
 */
$titulo = 'Tu cita';
$estados = [
    'pending'   => ['Pendiente', 'badge-ok'],
    'completed' => ['Completada', 'badge-off'],
    'cancelled' => ['Cancelada', 'badge-off'],
    'no_show'   => ['No asistió', 'badge-off'],
];
$estado = $estados[$row['status']] ?? ['Desconocido', 'badge-off'];
$esPendiente = $row['status'] === 'pending';
$clienteSesion = \Barberia\Shared\Infrastructure\Auth\CustomerSession::user();
$esDueñoLogueado = $clienteSesion !== null
    && (int) $row['customer_id'] === (int) $clienteSesion['id'];
$esInvitado = $row['guest_customer_id'] !== null && !$esDueñoLogueado;

// Enlace wa.me (regla #9): guardar/compartir el código sin API de WhatsApp.
$waTexto = urlencode("Hola, mi cita es el " . date('d/m/Y', strtotime($row['start_datetime'])) .
    " a las " . date('H:i', strtotime($row['start_datetime'])) .
    " con " . $row['barber_name'] . ". Mi código es: " . $row['booking_code']);
$waLink = 'https://wa.me/?text=' . $waTexto;

ob_start();
?>
    <section class="hero tarjeta">
        <h2><?= $row['status'] === 'pending' ? '¡Cita agendada!' : 'Detalle de tu cita' ?></h2>
        <p><span class="badge <?= $estado[1] ?>"><?= $estado[0] ?></span></p>

        <dl class="detalle-cita">
            <div><dt>Barbero</dt><dd><?= htmlspecialchars($row['barber_name']) ?></dd></div>
            <div><dt>Servicio</dt><dd>
                <?= htmlspecialchars($row['service_name']) ?> ·
                <?= (int) $row['service_duration'] ?> min ·
                $<?= htmlspecialchars($row['service_price']) ?>
            </dd></div>
            <div><dt>Fecha</dt><dd><?= date('d/m/Y', strtotime($row['start_datetime'])) ?></dd></div>
            <div><dt>Hora</dt><dd><?= date('H:i', strtotime($row['start_datetime'])) ?> – <?= date('H:i', strtotime($row['end_datetime'])) ?></dd></div>
            <div><dt>A nombre de</dt><dd><?= htmlspecialchars((string) $row['customer_name']) ?> (<?= htmlspecialchars((string) $row['customer_phone']) ?>)</dd></div>
        </dl>

        <?php if ($esPendiente): ?>
            <div class="codigo-reserva">
                <p>Tu código de reserva</p>
                <strong><?= htmlspecialchars($row['booking_code']) ?></strong>
            </div>

            <p class="nota">
                Guárdalo para cancelar o reagendar tu cita.
                <a href="<?= $waLink ?>" target="_blank" rel="noopener" class="enlace">Guardar en WhatsApp →</a>
            </p>

            <div class="acciones-cita">
                <a class="boton boton-secundario" href="/citas/<?= htmlspecialchars($row['booking_code']) ?>/reagendar">Reagendar</a>
                <button type="button" class="boton boton-peligro" id="btn-cancelar">Cancelar cita</button>
            </div>

            <?php if ($esInvitado): ?>
                <form method="post" action="/citas/<?= htmlspecialchars($row['booking_code']) ?>/cancelar"
                      class="formulario tarjeta oculto" id="form-cancelar">
                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                    <label for="telefono">Confirma tu teléfono de la reserva *</label>
                    <input type="tel" id="telefono" name="telefono" required maxlength="20"
                           placeholder="El teléfono con el que agendaste">
                    <button type="submit" class="boton boton-peligro">Cancelar mi cita</button>
                </form>
            <?php else: ?>
                <form method="post" action="/citas/<?= htmlspecialchars($row['booking_code']) ?>/cancelar"
                      class="formulario oculto" id="form-cancelar">
                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                    <button type="submit" class="boton boton-peligro">Confirmar cancelación</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($esPendiente): ?>
        <section class="tarjeta">
            <h3>Historial de la cita</h3>
            <ul class="lista-historial">
                <?php foreach ($row['history'] as $h): ?>
                    <li>
                        <span class="badge badge-ok"><?= htmlspecialchars($h['action']) ?></span>
                        <span class="nota"><?= htmlspecialchars((string) $h['performed_at']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <script>
        (function () {
            const btn = document.getElementById('btn-cancelar');
            const form = document.getElementById('form-cancelar');
            if (btn && form) {
                btn.addEventListener('click', function () {
                    form.classList.toggle('oculto');
                });
            }
        })();
    </script>
<?php
$contenido = (string) ob_get_clean();

include __DIR__ . '/../layout/base.php';
