<?php
/**
 * Vista: formulario de agendamiento (cliente).
 * Flujo: Barbero → Horario (grilla 30 min) → Servicio (doc §9.2).
 * Espera: $barbers, $services, $selectedBarber, $selectedDate, $flash.
 */
$titulo = 'Agendar cita';
$cliente = \Barberia\Shared\Infrastructure\Auth\CustomerSession::user();

ob_start();
?>
    <section class="hero">
        <h2>Agenda tu cita</h2>
        <p>1. Elige barbero · 2. Elige horario · 3. Elige servicio y tus datos</p>
    </section>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <form method="get" action="/agendar" class="formulario form-fila tarjeta">
        <div>
            <label for="barbero">Barbero</label>
            <select id="barbero" name="barbero" onchange="this.form.submit()">
                <?php foreach ($barbers as $b): ?>
                    <option value="<?= $b->id() ?>" <?= $selectedBarber === (int) $b->id() ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b->name()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha"
                   value="<?= htmlspecialchars($selectedDate) ?>"
                   min="<?= date('Y-m-d') ?>" onchange="this.form.submit()">
        </div>
    </form>

    <div class="tarjeta">
        <h3>Horarios disponibles <span class="nota">(slots de 30 min)</span></h3>
        <div id="grilla" class="grilla"
             data-barber="<?= $selectedBarber ?>"
             data-fecha="<?= htmlspecialchars($selectedDate) ?>"
             data-api="/api/barberos/<?= $selectedBarber ?>/disponibilidad">
            <p class="nota">Cargando horarios…</p>
        </div>
        <p id="mensaje-grilla" class="nota"></p>
    </div>

    <form method="post" action="/citas" class="formulario tarjeta" id="form-cita">
        <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
        <input type="hidden" name="barber_id" value="<?= $selectedBarber ?>">
        <input type="hidden" name="fecha" value="<?= htmlspecialchars($selectedDate) ?>">
        <input type="hidden" name="hora_inicio" id="hora_inicio" value="">

        <h3>Tus datos y servicio</h3>
        <?php if ($cliente !== null): ?>
            <p class="nota">
                Agendarás con tu cuenta:
                <strong><?= htmlspecialchars($cliente['name']) ?></strong>
                (<?= htmlspecialchars($cliente['phone']) ?>)
            </p>
            <div class="form-fila">
                <div>
                    <label for="service_id">Servicio *</label>
                    <select id="service_id" name="service_id" required>
                        <option value="">— Elige servicio —</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= $s->id() ?>" data-duracion="<?= $s->durationMinutes() ?>">
                                <?= htmlspecialchars($s->name()) ?> · <?= $s->durationMinutes() ?> min ·
                                $<?= htmlspecialchars($s->price()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php else: ?>
            <div class="form-fila">
                <div>
                    <label for="nombre">Nombre *</label>
                    <input type="text" id="nombre" name="nombre" required maxlength="100" placeholder="Tu nombre">
                </div>
                <div>
                    <label for="telefono">Teléfono *</label>
                    <input type="tel" id="telefono" name="telefono" required maxlength="20"
                           placeholder="Ej: 3001234567">
                </div>
                <div>
                    <label for="service_id">Servicio *</label>
                    <select id="service_id" name="service_id" required>
                        <option value="">— Elige servicio —</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= $s->id() ?>" data-duracion="<?= $s->durationMinutes() ?>">
                                <?= htmlspecialchars($s->name()) ?> · <?= $s->durationMinutes() ?> min ·
                                $<?= htmlspecialchars($s->price()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endif; ?>

        <p class="nota" id="aviso-duracion"></p>
        <button type="submit" class="boton boton-primario" id="btn-agendar" disabled>Confirmar cita</button>
    </form>

    <script src="/assets/js/booking.js"></script>
<?php
$contenido = (string) ob_get_clean();

include __DIR__ . '/../layout/base.php';
