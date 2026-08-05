<?php
/**
 * Vista: editar barbero (panel admin) — datos + servicios + horarios + bloqueos.
 * Espera: $barber (Barber), $services, $workingDays, $scheduleBlocks,
 *         $usuario, $flash, $titulo.
 */
$dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
ob_start();
?>
    <p><a href="/panel/barberos" class="enlace">← Volver a barberos</a></p>

    <!-- ── Datos del barbero ─────────────────────────────────────── -->
    <section class="tarjeta-form">
        <h2>Datos del barbero</h2>
        <form method="post" action="/panel/barberos/<?= $barber->id() ?>/editar" class="formulario form-fila">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
            <div>
                <label for="name">Nombre *</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($barber->name()) ?>" required maxlength="100">
            </div>
            <div>
                <label for="phone">Teléfono *</label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($barber->phone()) ?>" required maxlength="20">
            </div>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars((string) $barber->email()) ?>" maxlength="150">
            </div>
            <button type="submit" class="boton boton-primario">Guardar datos</button>
        </form>
        <p class="nota">Estado: <span class="badge <?= $barber->isActive() ? 'badge-ok' : 'badge-off' ?>"><?= $barber->isActive() ? 'Activo' : 'Inactivo' ?></span></p>
    </section>

    <!-- ── Servicios (regla #8: catálogo por barbero) ────────────── -->
    <section class="tarjeta-form">
        <h3>Servicios del catálogo</h3>
        <table class="tabla">
            <thead>
                <tr><th>Servicio</th><th>Duración</th><th>Precio</th><th>Estado</th><th class="col-acciones">Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($services as $s): ?>
                    <tr>
                        <form method="post" action="/panel/barberos/<?= $barber->id() ?>/servicios/<?= $s->id() ?>/actualizar" class="inline">
                            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                            <td><input type="text" name="name" value="<?= htmlspecialchars($s->name()) ?>" required maxlength="100" class="input-tabla"></td>
                            <td><input type="number" name="duration_minutes" value="<?= $s->durationMinutes() ?>" min="1" max="600" required class="input-tabla input-num"></td>
                            <td><input type="number" step="0.01" min="0" name="price" value="<?= htmlspecialchars($s->price()) ?>" required class="input-tabla input-num"></td>
                            <td><span class="badge <?= $s->isActive() ? 'badge-ok' : 'badge-off' ?>"><?= $s->isActive() ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="col-acciones">
                                <button type="submit" class="boton boton-secundario">Guardar</button>
                        </form>
                                <form method="post" action="/panel/barberos/<?= $barber->id() ?>/servicios/<?= $s->id() ?>/toggle" class="inline">
                                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                    <button type="submit" class="boton boton-secundario"><?= $s->isActive() ? 'Desactivar' : 'Activar' ?></button>
                                </form>
                            </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($services) === 0): ?>
                    <tr><td colspan="5" class="vacio">Sin servicios. Agrega el primero abajo.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h4>Agregar servicio</h4>
        <form method="post" action="/panel/barberos/<?= $barber->id() ?>/servicios" class="formulario form-fila">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
            <div>
                <label for="s_name">Nombre *</label>
                <input type="text" id="s_name" name="name" required maxlength="100">
            </div>
            <div>
                <label for="s_dur">Duración (min) *</label>
                <input type="number" id="s_dur" name="duration_minutes" min="1" max="600" required>
            </div>
            <div>
                <label for="s_price">Precio *</label>
                <input type="number" id="s_price" name="price" step="0.01" min="0" required>
            </div>
            <button type="submit" class="boton boton-primario">Agregar</button>
        </form>
    </section>

    <!-- ── Horarios (regla #20: horario partido permitido) ────────── -->
    <section class="tarjeta-form">
        <h3>Horario laboral</h3>
        <table class="tabla">
            <thead>
                <tr><th>Día</th><th>Inicio</th><th>Fin</th><th>Estado</th><th class="col-acciones">Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($workingDays as $wd): ?>
                    <tr>
                        <td><?= $dias[$wd->dayOfWeek()->value()] ?></td>
                        <form method="post" action="/panel/barberos/<?= $barber->id() ?>/horarios/<?= $wd->id() ?>/actualizar" class="inline">
                            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                            <td><input type="time" name="start_time" value="<?= $wd->startTime()->value() ?>" required class="input-tabla"></td>
                            <td><input type="time" name="end_time" value="<?= $wd->endTime()->value() ?>" required class="input-tabla"></td>
                            <td><span class="badge <?= $wd->isActive() ? 'badge-ok' : 'badge-off' ?>"><?= $wd->isActive() ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="col-acciones">
                                <button type="submit" class="boton boton-secundario">Guardar</button>
                        </form>
                                <form method="post" action="/panel/barberos/<?= $barber->id() ?>/horarios/<?= $wd->id() ?>/eliminar"
                                      class="inline" onsubmit="return confirm('¿Eliminar este horario?');">
                                    <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                    <button type="submit" class="boton boton-peligro">Eliminar</button>
                                </form>
                            </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($workingDays) === 0): ?>
                    <tr><td colspan="5" class="vacio">Sin horarios definidos.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h4>Agregar horario</h4>
        <form method="post" action="/panel/barberos/<?= $barber->id() ?>/horarios" class="formulario form-fila">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
            <div>
                <label for="wd_day">Día</label>
                <select id="wd_day" name="day_of_week">
                    <?php foreach ($dias as $i => $nombre): ?>
                        <option value="<?= $i ?>"><?= $nombre ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="wd_start">Inicio</label>
                <input type="time" id="wd_start" name="start_time" required>
            </div>
            <div>
                <label for="wd_end">Fin</label>
                <input type="time" id="wd_end" name="end_time" required>
            </div>
            <button type="submit" class="boton boton-primario">Agregar</button>
        </form>
        <p class="nota">Puedes tener varios bloques el mismo día (horario partido, regla #20), pero no pueden solaparse.</p>
    </section>

    <!-- ── Bloqueos (reglas #11 y #15) ────────────────────────────── -->
    <section class="tarjeta-form">
        <h3>Bloqueos de horario</h3>
        <table class="tabla">
            <thead>
                <tr><th>Inicio</th><th>Fin</th><th>Motivo</th><th class="col-acciones">Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($scheduleBlocks as $sb): ?>
                    <tr>
                        <td><?= htmlspecialchars($sb->startDateTime()) ?></td>
                        <td><?= htmlspecialchars($sb->endDateTime()) ?></td>
                        <td><?= htmlspecialchars((string) $sb->reason()) ?></td>
                        <td class="col-acciones">
                            <form method="post" action="/panel/barberos/<?= $barber->id() ?>/bloqueos/<?= $sb->id() ?>/eliminar"
                                  class="inline" onsubmit="return confirm('¿Eliminar este bloqueo?');">
                                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                <button type="submit" class="boton boton-peligro">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($scheduleBlocks) === 0): ?>
                    <tr><td colspan="4" class="vacio">Sin bloqueos.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h4>Crear bloqueo</h4>
        <form method="post" action="/panel/barberos/<?= $barber->id() ?>/bloqueos" class="formulario form-fila">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
            <div>
                <label for="sb_start">Inicio *</label>
                <input type="datetime-local" id="sb_start" name="start_datetime" required>
            </div>
            <div>
                <label for="sb_end">Fin *</label>
                <input type="datetime-local" id="sb_end" name="end_datetime" required>
            </div>
            <div>
                <label for="sb_reason">Motivo</label>
                <input type="text" id="sb_reason" name="reason" maxlength="255">
            </div>
            <button type="submit" class="boton boton-primario">Crear bloqueo</button>
        </form>
        <p class="nota">No se permite crear un bloqueo que cruce citas confirmadas (regla #15).</p>
    </section>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/../layout.php';
