<?php
/**
 * Vista: home pública (cliente).
 * Esqueleto inicial — se reemplazará por la landing real del módulo
 * SchedulingBooking/BarberManagement (ver Sistema_documentacion/05-flujo-agendamiento.md).
 */

$titulo = 'Inicio';

ob_start();
?>
    <section class="hero">
        <h2>Bienvenido a tu barbería</h2>
        <p>Agenda tu corte en minutos: elige barbero, horario y servicio.</p>
        <a class="boton" href="/agendar">Agendar cita</a>
        <a class="boton boton-secundario" href="/barberos">Ver barberos</a>
    </section>
<?php
$contenido = (string) ob_get_clean();

include __DIR__ . '/../layout/base.php';
