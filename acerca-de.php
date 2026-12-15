<?php
require_once 'includes/funciones.php';

$titulo = t('nav_acerca');
$paginaActiva = 'acerca';
require 'includes/header.php';
?>
<main>
    <section class="hero">
        <div class="contenedor hero-contenido">
            <div class="hero-texto texto-historia">
                <span class="etiqueta"><?= t('historia_etiqueta') ?></span>
                <h1><?= t('historia_titulo') ?> <span class="verde">Limón</span></h1>
                <p><?= t('historia_p1') ?></p>
                <p><?= t('historia_p2') ?></p>
            </div>
            <div class="datos-empresa">
                <div><strong>10</strong><span><?= t('colaboradores') ?></span></div>
                <div><strong>6</strong><span><?= t('dias_semana') ?></span></div>
                <div><strong>Fu Cheng Liu</strong><span><?= t('propietario') ?></span></div>
            </div>
        </div>
    </section>

    <section class="seccion contenedor">
        <p class="subtitulo"><?= t('mision_subtitulo') ?></p>
        <h2><?= t('mision_vision') ?></h2>
        <div class="mision-vision">
            <article class="tarjeta">
                <h3>🎯 <?= t('mision') ?></h3>
                <p><?= t('mision_texto') ?></p>
            </article>
            <article class="tarjeta">
                <h3>👁️ <?= t('vision') ?></h3>
                <p><?= t('vision_texto') ?></p>
            </article>
        </div>
    </section>

    <section class="seccion fondo-claro">
        <div class="contenedor">
            <h2><?= t('valores_titulo') ?></h2>
            <div class="valores">
                <article class="tarjeta"><span class="icono">🤝</span><h3><?= t('valor1') ?></h3><p><?= t('valor1_texto') ?></p></article>
                <article class="tarjeta"><span class="icono">🏡</span><h3><?= t('valor2') ?></h3><p><?= t('valor2_texto') ?></p></article>
                <article class="tarjeta"><span class="icono">🛡️</span><h3><?= t('valor3') ?></h3><p><?= t('valor3_texto') ?></p></article>
                <article class="tarjeta"><span class="icono">💚</span><h3><?= t('valor4') ?></h3><p><?= t('valor4_texto') ?></p></article>
            </div>
        </div>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
