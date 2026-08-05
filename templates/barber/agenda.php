<?php
/**
 * Vista: agenda del día del barbero (panel interno).
 * Espera: $agenda (filas del read model), $fecha, $flash, $usuario,
 *         $barbers (solo para admin: selector de barbero).
 */
$estados = [
    'pending'   => ['Pendiente', 'badge-ok'],
    'completed' => ['Completada', 'badge-off'],
    'cancelled' => ['Cancelada', 'badge-off'],
    'no_show'   => ['No asistió', 'badge-off'],
];
$esBarbero = ($usuario['role'] ?? '') === 'barbero';
$esAdmin   = ($usuario['role'] ?? '') === 'admin';

ob_start();
?>
    <section class="seccion-titulo">
        <h2>Agenda del día — <?= date('d/m/Y', strtotime($fecha)) ?></h2>
        <form method="get" action="/panel/barbero/agenda" class="formulario form-fila">
            <?php if ($esAdmin): ?>
                <div>
                    <label for="barbero">Barbero</label>
                    <select id="barbero" name="barbero" onchange="this.form.submit()">
                        <?php foreach ($barbers ?? [] as $b): ?>
                            <option value="<?= $b->id() ?>" <?= (int) $b->id() === (int) ($_GET['barbero'] ?? 0) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b->name()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div>
                <label for="fecha">Fecha</label>
                <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars($fecha) ?>" onchange="this.form.submit()">
            </div>
        </form>
    </section>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <table class="tabla">
        <thead>
            <tr>
                <th>Hora</th>
                <th>Cliente</th>
                <th>Teléfono</th>
                <th>Servicio</th>
                <th>Estado</th>
                <th class="col-acciones">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($agenda) === 0): ?>
                <tr><td colspan="6" class="vacio">Sin citas para este día.</td></tr>
            <?php endif; ?>

            <?php foreach ($agenda as $cita): ?>
                <?php $est = $estados[$cita['status']] ?? ['?', 'badge-off']; ?>
                <tr>
                    <td><?= date('H:i', strtotime($cita['start_datetime'])) ?> – <?= date('H:i', strtotime($cita['end_datetime'])) ?></td>
                    <td><?= htmlspecialchars((string) $cita['customer_name']) ?></td>
                    <td><?= htmlspecialchars((string) $cita['customer_phone']) ?></td>
                    <td><?= htmlspecialchars((string) $cita['service_name']) ?></td>
                    <td><span class="badge <?= $est[1] ?>"><?= $est[0] ?></span></td>
                    <td class="col-acciones">
                        <?php if ($cita['status'] === 'pending'): ?>
                            <?php if ($esBarbero): ?>
                                <form method="post" action="/panel/barbero/citas/<?= (int) $cita['id'] ?>/completar" class="inline"
                                      onsubmit="return confirm('¿Marcar esta cita como COMPLETADA? Esta acción no se puede deshacer.')">
                                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                    <button type="submit" class="boton boton-secundario">Completada</button>
                                </form>
                                <form method="post" action="/panel/barbero/citas/<?= (int) $cita['id'] ?>/no-show" class="inline"
                                      onsubmit="return confirm('¿Marcar esta cita como NO-SHOW (el cliente no asistió)? Esta acción no se puede deshacer.')">
                                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                    <button type="submit" class="boton boton-peligro">No-show</button>
                                </form>
                            <?php else: ?>
                                <span class="nota">Solo el barbero opera su agenda</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="nota">Código: <?= htmlspecialchars((string) $cita['booking_code']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/../admin/layout.php';
