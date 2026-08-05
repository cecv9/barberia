<?php
/**
 * Vista: dashboard del panel admin.
 * Espera: $barbers (array de Barber), $citasHoy (int).
 */
$primerBarbero = $barbers[0] ?? null;
ob_start();
?>
    <section class="tarjetas">
        <div class="tarjeta">
            <span class="tarjeta-numero"><?= count($barbers) ?></span>
            <span class="tarjeta-etiqueta">Barberos registrados</span>
            <a href="/panel/barberos" class="enlace">Gestionar →</a>
        </div>
        <div class="tarjeta">
            <span class="tarjeta-numero"><?= count(array_filter($barbers, fn ($b) => $b->isActive())) ?></span>
            <span class="tarjeta-etiqueta">Barberos activos</span>
        </div>
        <div class="tarjeta">
            <span class="tarjeta-numero"><?= (int) ($citasHoy ?? 0) ?></span>
            <span class="tarjeta-etiqueta">Citas de hoy</span>
            <a href="/panel/admin/citas?fecha=<?= date('Y-m-d') ?>" class="enlace">Ver →</a>
        </div>
    </section>

    <section>
        <h2>Accesos rápidos</h2>
        <ul class="lista-accesos">
            <li><a href="/panel/barberos">Gestionar barberos (crear, editar, desactivar)</a></li>
            <?php if ($primerBarbero !== null): ?>
                <li><a href="/panel/barberos/<?= (int) $primerBarbero->id() ?>/editar">Servicios, horarios y bloqueos de un barbero</a></li>
            <?php endif; ?>
            <li><a href="/panel/admin/citas">Ver y reasignar citas</a></li>
            <li><a href="/barberos">Vista pública (clientes)</a></li>
        </ul>
    </section>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/layout.php';
