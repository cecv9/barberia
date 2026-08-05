/**
 * Contador de notificaciones del barbero en TIEMPO REAL.
 *
 * Estrategia (de mejor a peor, automática):
 *   1. SSE (EventSource) → GET /panel/barbero/notificaciones/stream
 *      El servidor empuja el contador en cuanto cambia (latencia ~2s).
 *      El navegador reconecta solo si la conexión se corta.
 *   2. Fallback polling → GET /panel/barbero/notificaciones/contador
 *      cada 30s, si el navegador no soporta EventSource o el stream
 *      falla repetidamente (ej. sesión expirada).
 *
 * Solo se carga en templates/admin/layout.php cuando el rol es 'barbero'.
 */
(function () {
    'use strict';

    var badge = document.getElementById('contador-notificaciones');
    if (!badge) {
        return;
    }

    var POLLING_MS = 30000;
    var MAX_ERRORES_SSE = 5;

    function pintar(count) {
        badge.textContent = String(count);
        badge.style.display = count > 0 ? '' : 'none';
    }

    function iniciarPolling() {
        function refrescar() {
            fetch('/panel/barbero/notificaciones/contador', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }
                    return res.json();
                })
                .then(function (data) {
                    pintar(Number(data.count) || 0);
                })
                .catch(function () {
                    /* silencioso: se reintenta en el siguiente intervalo */
                });
        }

        setInterval(refrescar, POLLING_MS);
    }

    if (!window.EventSource) {
        iniciarPolling();
        return;
    }

    var erroresSeguidos = 0;
    var es = new EventSource('/panel/barbero/notificaciones/stream');

    es.onmessage = function (evento) {
        erroresSeguidos = 0;
        try {
            pintar(Number(JSON.parse(evento.data).count) || 0);
        } catch (e) {
            /* dato malformado: ignorar */
        }
    };

    es.onerror = function () {
        // EventSource reintenta solo; si falla muchas veces seguidas
        // (sesión expirada → 403), se abandona SSE y se pasa a polling
        // para no martillar el servidor.
        erroresSeguidos += 1;
        if (erroresSeguidos >= MAX_ERRORES_SSE) {
            es.close();
            iniciarPolling();
        }
    };
})();
