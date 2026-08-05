<?php
/**
 * Vista: reasignar cita a otro barbero (panel admin — reglas #15/#16).
 * Espera: $row (cita del read model), $barbers (candidatos activos), $flash.
 */
ob_start();
?>
    <p><a href="/panel/admin/citas" class="enlace">← Volver a citas</a></p>

    <section class="tarjeta-form">
        <h2>Reasignar cita <?= htmlspecialchars((string) $row['booking_code']) ?></h2>
        <dl class="detalle-cita">
            <div><dt>Actual</dt><dd><?= htmlspecialchars((string) $row['barber_name']) ?></dd></div>
            <div><dt>Cliente</dt><dd><?= htmlspecialchars((string) $row['customer_name']) ?> (<?= htmlspecialchars((string) $row['customer_phone']) ?>)</dd></div>
            <div><dt>Servicio</dt><dd><?= htmlspecialchars((string) $row['service_name']) ?> · <?= (int) $row['service_duration'] ?> min</dd></div>
            <div><dt>Horario actual</dt><dd><?= date('d/m/Y H:i', strtotime($row['start_datetime'])) ?></dd></div>
        </dl>

        <form method="post" action="/panel/admin/citas/<?= (int) $row['id'] ?>/reasignar" class="formulario">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>

            <label for="nuevo_barbero">Barbero de destino *</label>
            <select id="nuevo_barbero" name="nuevo_barbero" required onchange="recargarGrilla()">
                <option value="">— Elegir barbero —</option>
                <?php foreach ($barbers as $b): ?>
                    <option value="<?= $b->id() ?>"><?= htmlspecialchars($b->name()) ?></option>
                <?php endforeach; ?>
            </select>

            <p class="nota">El horario se mantiene salvo que elijas uno nuevo abajo (se valida contra la agenda del barbero de destino).</p>

            <label for="fecha">Nueva fecha <span class="nota">(opcional)</span></label>
            <input type="date" id="fecha" name="fecha" value="<?= date('Y-m-d', strtotime($row['start_datetime'])) ?>" min="<?= date('Y-m-d') ?>" onchange="recargarGrilla()">

            <div id="zona-grilla">
                <p class="nota">Elige el barbero de destino para ver su disponibilidad.</p>
            </div>

            <input type="hidden" name="hora_inicio" id="hora_inicio" value="">
            <p class="nota" id="aviso"></p>

            <button type="submit" class="boton boton-primario" id="btn-reasignar" disabled>Reasignar cita</button>
        </form>
    </section>

    <script>
        'use strict';
        const DURACION = <?= (int) $row['service_duration'] ?>;
        let slots = [];
        let elegido = null;

        const selBarbero = document.getElementById('nuevo_barbero');
        const inputFecha = document.getElementById('fecha');
        const inputHora = document.getElementById('hora_inicio');
        const zona = document.getElementById('zona-grilla');
        const aviso = document.getElementById('aviso');
        const btn = document.getElementById('btn-reasignar');

        async function recargarGrilla() {
            elegido = null; inputHora.value = ''; btn.disabled = true;
            if (!selBarbero.value) {
                zona.innerHTML = '<p class="nota">Elige el barbero de destino para ver su disponibilidad.</p>';
                return;
            }
            zona.innerHTML = '<p class="nota">Cargando horarios…</p>';
            aviso.textContent = '';

            const res = await fetch('/api/barberos/' + selBarbero.value + '/disponibilidad?fecha=' + inputFecha.value);
            const data = await res.json();
            if (data.error) { zona.innerHTML = '<p class="nota">' + data.error + '</p>'; return; }

            slots = data.slots;
            if (slots.length === 0) {
                zona.innerHTML = '<p class="nota">Sin horarios para esa fecha.</p>';
                return;
            }

            zona.innerHTML = '';
            const grilla = document.createElement('div');
            grilla.className = 'grilla';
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
            zona.innerHTML = '';
            zona.appendChild(grilla);
        }

        function elegir(slot, btnEl) {
            zona.querySelectorAll('.slot-seleccionado').forEach(function (b) { b.classList.remove('slot-seleccionado'); });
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
                aviso.textContent = '✓ La cita (' + DURACION + ' min) cabe en el nuevo horario.';
                btn.disabled = false;
            } else {
                aviso.textContent = 'El servicio (' + DURACION + ' min) no cabe desde ese horario en el barbero de destino.';
                btn.disabled = true;
            }
        }

        window.recargarGrilla = recargarGrilla;
    </script>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/../layout.php';
