<?php
/**
 * Vista: notificaciones del barbero (panel interno — regla #3).
 * Espera: $notifications (array con unread, recent, unreadCount), $flash, $usuario, $titulo.
 */
ob_start();
?>
    <section class="seccion-titulo">
        <h2>Notificaciones</h2>
        <?php if ($notifications['unreadCount'] > 0): ?>
            <form method="post" action="/panel/barbero/notificaciones/leidas-todas" class="inline">
                <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                <button type="submit" class="boton boton-secundario">Marcar todas como leídas</button>
            </form>
        <?php endif; ?>
    </section>

    <?php if (!empty($flash['error'])): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>

    <?php if ($notifications['unreadCount'] > 0): ?>
        <h3 class="notif-titulo">Sin leer (<?= $notifications['unreadCount'] ?>)</h3>
        <ul class="lista-notificaciones">
            <?php foreach ($notifications['unread'] as $n): ?>
                <li class="notif notif-no-leida">
                    <div>
                        <span class="notif-tipo badge badge-ok"><?= htmlspecialchars(str_replace('_', ' ', $n->type())) ?></span>
                        <p><?= htmlspecialchars($n->message()) ?></p>
                        <span class="nota"><?= htmlspecialchars($n->createdAt()) ?></span>
                    </div>
                    <form method="post" action="/panel/barbero/notificaciones/<?= $n->id() ?>/leida" class="inline">
                        <?= \Barberia\Shared\Infrastructure\Auth\Csrf::field() ?>
                        <button type="submit" class="boton boton-secundario">Marcar leída</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h3 class="notif-titulo">Recientes</h3>
    <?php if (count($notifications['recent']) === 0): ?>
        <p class="nota">Aún no tienes notificaciones.</p>
    <?php else: ?>
        <ul class="lista-notificaciones">
            <?php foreach ($notifications['recent'] as $n): ?>
                <li class="notif <?= $n->isUnread() ? 'notif-no-leida' : 'notif-leida' ?>">
                    <div>
                        <span class="notif-tipo badge <?= $n->isUnread() ? 'badge-ok' : 'badge-off' ?>">
                            <?= htmlspecialchars(str_replace('_', ' ', $n->type())) ?>
                        </span>
                        <p><?= htmlspecialchars($n->message()) ?></p>
                        <span class="nota"><?= htmlspecialchars($n->createdAt()) ?>
                            <?= $n->readAt() !== null ? ' · leída ' . htmlspecialchars($n->readAt()) : '' ?>
                        </span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php
$contenido = (string) ob_get_clean();
include __DIR__ . '/../admin/layout.php';
