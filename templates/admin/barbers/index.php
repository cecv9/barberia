<?php
/**
 * Vista: lista de barberos (panel admin).
 * Espera: $barbers (array de Barber), $usuario, $flash, $titulo.
 */
ob_start();
?>
    <section class="seccion-titulo">
        <h2>Barberos</h2>
        <a href="#nuevo" class="boton boton-primario">+ Nuevo barbero</a>
    </section>

    <table class="tabla">
        <thead>
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Estado</th>
                <th class="col-acciones">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($barbers) === 0): ?>
                <tr><td colspan="6" class="vacio">No hay barberos registrados.</td></tr>
            <?php endif; ?>

            <?php foreach ($barbers as $b): ?>
                <tr>
                    <td><?= $b->id() ?></td>
                    <td><?= htmlspecialchars($b->name()) ?></td>
                    <td><?= htmlspecialchars($b->phone()) ?></td>
                    <td><?= htmlspecialchars((string) $b->email()) ?></td>
                    <td>
                        <span class="badge <?= $b->isActive() ? 'badge-ok' : 'badge-off' ?>">
                            <?= $b->isActive() ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td class="col-acciones">
                        <a class="boton boton-secundario" href="/panel/barberos/<?= $b->id() ?>/editar">Editar</a>

                        <?php if ($b->isActive()): ?>
                            <form method="post" action="/panel/barberos/<?= $b->id() ?>/desactivar"
                                  class="inline" onsubmit="return confirm('¿Desactivar a <?= htmlspecialchars($b->name(), ENT_QUOTES) ?>? No se permitirá si tiene citas futuras (regla #16).');">
                                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                <button type="submit" class="boton boton-peligro">Desactivar</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="/panel/barberos/<?= $b->id() ?>/activar" class="inline">
                                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                                <button type="submit" class="boton boton-secundario">Activar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <section id="nuevo" class="tarjeta-form">
        <h3>Nuevo barbero</h3>
        <form method="post" action="/panel/barberos" class="formulario form-fila">
            <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
            <div>
                <label for="name">Nombre *</label>
                <input type="text" id="name" name="name" required maxlength="100">
            </div>
            <div>
                <label for="phone">Teléfono *</label>
                <input type="text" id="phone" name="phone" required maxlength="20">
            </div>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="150">
            </div>
            <button type="submit" class="boton boton-primario">Crear</button>
        </form>
    </section>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/../layout.php';
