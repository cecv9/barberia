<?php
/**
 * Landing de bienvenida — El Patrón Barbershop.
 */
$titulo = 'Inicio';

ob_start();
?>
<div class="landing">
    <section class="landing-hero">
        <div class="landing-hero-inner">
            <img class="landing-logo" src="/assets/img/logo-el-patron.png" alt="El Patrón Barbershop">
            <p class="tagline">Barbershop</p>
            <h1>El Patrón</h1>
            <p class="lead">
                Agenda tu corte en minutos. Elige tu barbero, el horario que te conviene
                y el servicio que buscas — sin llamadas, sin esperas.
            </p>
            <div class="landing-ctas">
                <a class="boton" href="/agendar">Agendar cita</a>
                <a class="boton boton-secundario" href="/barberos">Ver barberos</a>
            </div>
        </div>
    </section>

    <section class="landing-pasos" aria-label="Cómo funciona">
        <article class="paso">
            <span class="paso-num">1</span>
            <h3>Elige barbero</h3>
            <p>Cada profesional tiene su estilo y su catálogo de servicios.</p>
        </article>
        <article class="paso">
            <span class="paso-num">2</span>
            <h3>Elige horario</h3>
            <p>Ve en la grilla qué está libre y reserva con anticipación.</p>
        </article>
        <article class="paso">
            <span class="paso-num">3</span>
            <h3>Elige servicio</h3>
            <p>Confirma el corte, recibe tu código y llega a tu hora.</p>
        </article>
    </section>

    <section class="landing-cierre">
        <h2>¿Ya tienes cuenta?</h2>
        <p>Entra para ver tus citas, o regístrate y agenda más rápido la próxima vez.</p>
        <a class="boton" href="/login">Entrar</a>
        <a class="boton boton-secundario" href="/registro">Crear cuenta</a>
    </section>
</div>
<?php
$contenido = (string) ob_get_clean();

include __DIR__ . '/../layout/base.php';
