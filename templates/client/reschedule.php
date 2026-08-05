<?php
/**
 * Vista: reagendar cita (cliente — regla #7).
 * Espera: $row (fila del read model), $flash.
 */
$titulo = 'Reagendar cita';
$clienteSesion = \Barberia\Shared\Infrastructure\Auth\CustomerSession::user();
$esDueñoLogueado = $clienteSesion !== null
    && (int) $row['customer_id'] === (int) $clienteSesion['id'];
$esInvitado = $row['guest_customer_id'] !== null && !$esDueñoLogueado;

ob_start();
?>
    <section class="hero tarjeta">
        <h2>Reagendar cita</h2>
        <p>
            Cita actual:
            <strong><?= htmlspecialchars($row['service_name']) ?></strong> con
            <?= htmlspecialchars($row['barber_name']) ?> el
            <?= date('d/m/Y', strtotime($row['start_datetime'])) ?> a las
            <?= date('H:i', strtotime($row['start_datetime'])) ?>
            (código <?= htmlspecialchars($row['booking_code']) ?>)
        </p>
    </section>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <div class="tarjeta">
        <h3>Elige el nuevo horario <span class="nota">(slots de 30 min)</span></h3>
        <form method="get" class="formulario form-fila tarjeta">
            <div>
                <label for="fecha">Nueva fecha</label>
                <input type="date" id="fecha" name="fecha"
                       value="<?= date('Y-m-d', strtotime($row['start_datetime'])) ?>"
                       min="<?= date('Y-m-d') ?>" onchange="recargar()">
            </div>
        </form>

        <div id="grilla" class="grilla"
             data-barber="<?= (int) $row['barber_id'] ?>"
             data-api="/api/barberos/<?= (int) $row['barber_id'] ?>/disponibilidad">
            <p class="nota">Cargando horarios…</p>
        </div>
        <p id="mensaje-grilla" class="nota"></p>
    </div>

    <form method="post" action="/citas/<?= htmlspecialchars($row['booking_code']) ?>/reagendar"
          class="formulario tarjeta" id="form-reagendar">
        <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
        <input type="hidden" name="fecha" id="fecha_hidden"
               value="<?= date('Y-m-d', strtotime($row['start_datetime'])) ?>">
        <input type="hidden" name="hora_inicio" id="hora_inicio" value="">

        <?php if ($esInvitado): ?>
            <label for="telefono">Tu teléfono de la reserva *</label>
            <input type="tel" id="telefono" name="telefono" required maxlength="20"
                   placeholder="El teléfono con el que agendaste">
        <?php endif; ?>

        <p class="nota" id="aviso-duracion">
            El servicio dura <?= (int) $row['service_duration'] ?> minutos.
        </p>
        <button type="submit" class="boton boton-primario" id="btn-reagendar" disabled>Confirmar nuevo horario</button>
    </form>

    <script>
        'use strict';
        const DURACION = <?= (int) $row['service_duration'] ?>;
        const FECHA_INICIAL = document.getElementById('fecha').value;
        let slots = [];
        let elegido = null;

        const grilla = document.getElementById('grilla');
        const inputHora = document.getElementById('hora_inicio');
        const inputFecha = document.getElementById('fecha_hidden');
        const btn = document.getElementById('btn-reagendar');
        const aviso = document.getElementById('aviso-duracion');

        function fechaActual() {
            const el = document.getElementById('fecha');
            inputFecha.value = el.value;
            return el.value;
        }

        async function cargar() {
            grilla.innerHTML = '<p class="nota">Cargando horarios…</p>';
            elegido = null; inputHora.value = ''; btn.disabled = true;

            const res = await fetch(grilla.dataset.api + '?fecha=' + fechaActual());
            const data = await res.json();
            if (data.error) { grilla.innerHTML = '<p class="nota">' + data.error + '</p>'; return; }

            slots = data.slots;
            pintar();
        }

        function pintar() {
            if (slots.length === 0) {
                grilla.innerHTML = '<p class="nota">Sin horarios para esa fecha.</p>';
                return;
            }
            grilla.innerHTML = '';
            slots.forEach(function (slot) {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'slot slot-' + slot.estado;
                b.textContent = slot.inicio.slice(11, 16);
                if (slot.estado === 'disponible') {
                    b.addEventListener('click', function () { elegir(slot, b); });
                } else {
                    b.disabled = true;
                    b.title = slot.motivo || slot.estado;
                }
                grilla.appendChild(b);
            });
        }

        function elegir(slot, btnEl) {
            grilla.querySelectorAll('.slot-seleccionado').forEach(function (b) { b.classList.remove('slot-seleccionado'); });
            elegido = slot;
            inputHora.value = slot.inicio.slice(11, 16);
            btnEl.classList.add('slot-seleccionado');

            const necesario = Math.ceil(DURACION / 30);
            let ok = true;
            let i = slots.findIndex(s => s.inicio === slot.inicio);
            let restante = necesario;
            while (restante > 0 && i < slots.length) {
                if (slots[i].estado !== 'disponible') { ok = false; break; }
                restante--; i++;
            }
            if (restante > 0) ok = false;

            if (ok) {
                aviso.textContent = '✓ El nuevo horario (' + DURACION + ' min) es válido.';
                btn.disabled = false;
            } else {
                aviso.textContent = 'El servicio (' + DURACION + ' min) no cabe desde ese horario. Elige otro.';
                btn.disabled = true;
            }
        }

        window.recargar = cargar;
        cargar();
    </script>
<?php
$contenido = (string) ob_get_clean();

include __DIR__ . '/../layout/base.php';
