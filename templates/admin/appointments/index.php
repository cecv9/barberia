<?php
/**
 * Vista: todas las citas (panel admin).
 * Espera: $appointments (filas read model), $barbers, $flash, $usuario, $titulo.
 */
$estados = [
    'pending'   => ['Pendiente', 'badge-ok'],
    'completed' => ['Completada', 'badge-off'],
    'cancelled' => ['Cancelada', 'badge-off'],
    'no_show'   => ['No asistió', 'badge-off'],
];

ob_start();
?>
    <section class="seccion-titulo">
        <h2>Citas (todas)</h2>
    </section>

    <form method="get" action="/panel/admin/citas" class="formulario form-fila tarjeta">
        <div>
            <label for="estado">Estado</label>
            <select id="estado" name="estado" onchange="this.form.submit()">
                <option value="">Todos</option>
                <?php foreach ($estados as $k => [$label]): ?>
                    <option value="<?= $k ?>" <?= ($_GET['estado'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars((string) ($_GET['fecha'] ?? '')) ?>" onchange="this.form.submit()">
        </div>
        <button type="submit" class="boton boton-secundario">Filtrar</button>
    </form>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <table class="tabla">
        <thead>
            <tr>
                <th>#</th>
                <th>Fecha / Hora</th>
                <th>Barbero</th>
                <th>Cliente</th>
                <th>Servicio</th>
                <th>Estado</th>
                <th>Código</th>
                <th class="col-acciones">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($appointments) === 0): ?>
                <tr><td colspan="8" class="vacio">Sin citas para los filtros elegidos.</td></tr>
            <?php endif; ?>

            <?php foreach ($appointments as $cita): ?>
                <?php $est = $estados[$cita['status']] ?? ['?', 'badge-off']; ?>
                <tr>
                    <td><?= (int) $cita['id'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($cita['start_datetime'])) ?></td>
                    <td><?= htmlspecialchars((string) $cita['barber_name']) ?></td>
                    <td><?= htmlspecialchars((string) $cita['customer_name']) ?><br>
                        <span class="nota"><?= htmlspecialchars((string) $cita['customer_phone']) ?></span>
                    </td>
                    <td><?= htmlspecialchars((string) $cita['service_name']) ?></td>
                    <td><span class="badge <?= $est[1] ?>"><?= $est[0] ?></span></td>
                    <td><?= htmlspecialchars((string) $cita['booking_code']) ?></td>
                    <td class="col-acciones">
                        <?php if ($cita['status'] === 'pending'): ?>
                            <a class="boton boton-secundario" href="/panel/admin/citas/<?= (int) $cita['id'] ?>/reasignar">Reasignar</a>
                        <?php endif; ?>
                        <a class="boton boton-secundario" href="/citas/<?= htmlspecialchars((string) $cita['booking_code']) ?>" target="_blank">Ver</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/../layout.php';
