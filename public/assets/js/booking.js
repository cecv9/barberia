/**
 * Grilla interactiva de horarios (doc §9 — validación en dos fases).
 *
 * Fase 1: pinta los slots de 30 min con estado (disponible | ocupado | bloqueado)
 *         desde el API /api/barberos/{id}/disponibilidad?fecha=.
 * Fase 2: al elegir el servicio, valida que su duración real cabe desde el
 *         horario elegido sin solaparse; si no cabe, sugiere el próximo
 *         horario que sí calce.
 */
'use strict';

(function () {
    const grilla = document.getElementById('grilla');
    if (!grilla) return;

    const API = grilla.dataset.api;
    const FECHA = grilla.dataset.fecha;
    const msgGrilla = document.getElementById('mensaje-grilla');
    const inputHora = document.getElementById('hora_inicio');
    const btnAgendar = document.getElementById('btn-agendar');
    const selectServicio = document.getElementById('service_id');
    const avisoDuracion = document.getElementById('aviso-duracion');

    let slots = [];
    let slotElegido = null; // { inicio, fin }

    // ── Carga de la grilla (fase 1) ─────────────────────────────────────
    async function cargar() {
        grilla.innerHTML = '<p class="nota">Cargando horarios…</p>';
        slotElegido = null;
        inputHora.value = '';
        btnAgendar.disabled = true;

        try {
            const res = await fetch(API + '?fecha=' + FECHA);
            const data = await res.json();

            if (data.error) {
                grilla.innerHTML = '<p class="nota">' + data.error + '</p>';
                return;
            }

            slots = data.slots;
            pintar(slots);
        } catch (e) {
            grilla.innerHTML = '<p class="nota">Error al cargar horarios.</p>';
        }
    }

    function pintar(lista) {
        if (lista.length === 0) {
            grilla.innerHTML = '<p class="nota">El barbero no tiene horarios para esta fecha.</p>';
            return;
        }

        grilla.innerHTML = '';
        lista.forEach(function (slot) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'slot slot-' + slot.estado;
            btn.textContent = formatearHora(slot.inicio);

            if (slot.estado === 'disponible') {
                btn.addEventListener('click', function () {
                    elegir(slot, btn);
                });
            } else {
                btn.title = slot.motivo || slot.estado;
                btn.disabled = true;
            }

            grilla.appendChild(btn);
        });
    }

    function elegir(slot, btn) {
        // Desmarcar el anterior
        grilla.querySelectorAll('.slot-seleccionado').forEach(function (b) {
            b.classList.remove('slot-seleccionado');
        });

        slotElegido = slot;
        inputHora.value = slot.inicio.slice(11, 16); // HH:MM
        btn.classList.add('slot-seleccionado');

        // Fase 2: si ya hay servicio elegido, revalidar
        if (selectServicio.value) {
            validarDuracion();
        } else {
            btnAgendar.disabled = false;
            avisoDuracion.textContent = 'Elige el servicio para confirmar.';
        }
    }

    // ── Fase 2: la duración del servicio debe caber sin solaparse ───────
    function validarDuracion() {
        const opt = selectServicio.selectedOptions[0];
        const duracion = parseInt(opt.dataset.duracion || '0', 10);
        const precio = opt.textContent.trim();

        if (!slotElegido) {
            avisoDuracion.textContent = 'Elige primero un horario disponible.';
            btnAgendar.disabled = true;
            return;
        }

        // ¿Cabe desde el slot elegido?
        if (cabeDesde(slotElegido, duracion)) {
            avisoDuracion.textContent = '✓ ' + precio + ' — el servicio cabe en el horario elegido.';
            btnAgendar.disabled = false;
            return;
        }

        // No cabe: sugerir el próximo inicio que sí calce
        const sugerido = proximoQueCabe(duracion);
        if (sugerido) {
            avisoDuracion.textContent =
                'El servicio (' + duracion + ' min) no cabe desde ' +
                formatearHora(slotElegido.inicio) + '. Sugerencia: ' +
                formatearHora(sugerido.inicio) + '.';
            btnAgendar.disabled = true;
        } else {
            avisoDuracion.textContent = 'No hay horario suficiente para este servicio en la fecha elegida.';
            btnAgendar.disabled = true;
        }
    }

    /** ¿Desde este slot hay N minutos seguidos disponibles? */
    function cabeDesde(slot, minutos) {
        const necesario = Math.ceil(minutos / 30);
        let restante = necesario;
        let i = indiceDe(slot);

        while (restante > 0 && i < slots.length) {
            if (slots[i].estado !== 'disponible') return false;
            restante--;
            i++;
        }

        return restante === 0;
    }

    /** Primer slot desde el cual la duración cabe (sugerencia). */
    function proximoQueCabe(minutos) {
        for (const s of slots) {
            if (s.estado === 'disponible' && cabeDesde(s, minutos)) return s;
        }
        return null;
    }

    function indiceDe(slot) {
        return slots.findIndex((s) => s.inicio === slot.inicio);
    }

    function formatearHora(datetime) {
        return datetime.slice(11, 16);
    }

    // ── Eventos ─────────────────────────────────────────────────────────
    selectServicio.addEventListener('change', validarDuracion);

    cargar();
})();
