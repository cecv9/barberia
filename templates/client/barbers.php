<?php
/**
 * Vista pública: lista de barberos activos con su catálogo de servicios.
 * Espera: $barbers (array de Barber), $catalog (array id_barbero => array de Service).
 * Flujo de agendamiento: Barbero → Horario → Servicio (doc §9.2).
 */
$titulo = 'Barberos';

ob_start();
?>
    <section class="hero">
        <h2>Elige tu barbero</h2>
        <p>Selecciona un barbero para ver sus servicios y disponibilidad.</p>
    </section>

    <section class="grilla-barberos">
        <?php foreach ($barbers as $barber): ?>
            <article class="tarjeta-barbero">
                <h3><?= htmlspecialchars($barber->name()) ?></h3>
                <p class="nota"><?= htmlspecialchars($barber->phone()) ?></p>

                <h4>Servicios</h4>
                <?php $servicios = $catalog[$barber->id()] ?? []; ?>
                <?php if (count($servicios) === 0): ?>
                    <p class="nota">Próximamente.</p>
                <?php else: ?>
                    <ul class="lista-servicios">
                        <?php foreach ($servicios as $s): ?>
                            <li>
                                <span><?= htmlspecialchars($s->name()) ?></span>
                                <span class="detalle"><?= $s->durationMinutes() ?> min · $<?= htmlspecialchars($s->price()) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <a class="boton" href="/agendar?barbero=<?= (int) $barber->id() ?>">Agendar</a>
            </article>
        <?php endforeach; ?>

        <?php if (count($barbers) === 0): ?>
            <p class="nota">No hay barberos disponibles por el momento.</p>
        <?php endif; ?>
    </section>
<?php
$contenido = (string) ob_get_clean();

include __DIR__ . '/../layout/base.php';
