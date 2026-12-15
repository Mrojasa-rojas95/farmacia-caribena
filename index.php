<?php
require_once 'includes/funciones.php';

// Promociones vigentes con los datos del producto
$sql = "SELECT p.nombre_es, p.nombre_en, p.descripcion_es, p.descripcion_en, p.precio, p.imagen, c.codigo,
               pr.precio_promocion, c.nombre_es AS categoria_es, c.nombre_en AS categoria_en
        FROM promociones pr
        INNER JOIN productos p ON p.id_producto = pr.id_producto
        INNER JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE pr.activo = 1 AND CURDATE() BETWEEN pr.fecha_inicio AND pr.fecha_fin";
$promociones = $conexion->query($sql)->fetchAll();

$servicios = $conexion->query("SELECT * FROM servicios")->fetchAll();

$titulo = t('nav_inicio');
$paginaActiva = 'inicio';
require 'includes/header.php';
?>
<main>
    <section class="hero">
        <div class="contenedor hero-contenido">
            <div class="hero-texto">
                <span class="etiqueta">💚 <?= t('hero_etiqueta') ?></span>
                <h1><?= t('hero_titulo') ?> <span class="verde">Limón</span></h1>
                <p><?= t('hero_texto') ?></p>
                <div class="botones">
                    <a href="productos.php" class="btn btn-borde"><?= t('ver_productos') ?></a>
                    <a href="#" class="btn btn-verde js-whatsapp" data-producto=""><?= t('pedir_whatsapp') ?></a>
                </div>
                <p class="horario-hero">🕗 <?= t('horario') ?></p>
            </div>
            <div class="hero-imagen">
                <img src="img/logo.png" alt="Farmacia Caribeña">
            </div>
        </div>
    </section>

    <section class="seccion contenedor">
        <p class="subtitulo"><?= t('promo_subtitulo') ?></p>
        <h2><?= t('promo_titulo') ?></h2>
        <div class="promociones">
            <?php foreach ($promociones as $promo):
                $ahorro = round(100 - ($promo['precio_promocion'] * 100 / $promo['precio'])); ?>
                <article class="tarjeta-promo">
                    <span class="badge-descuento">-<?= $ahorro ?>%</span>
                    <div class="tarjeta-imagen">
                        <?php if ($promo['imagen']): ?>
                            <img src="img/productos/<?= e($promo['imagen']) ?>" alt="<?= e(campo($promo, 'nombre')) ?>" loading="lazy">
                        <?php else: ?>
                            <span><?= iconoCategoria($promo['codigo']) ?></span>
                        <?php endif; ?>
                    </div>
                    <small class="categoria"><?= e(campo($promo, 'categoria')) ?></small>
                    <h3><?= e(campo($promo, 'nombre')) ?></h3>
                    <p><?= e(campo($promo, 'descripcion')) ?></p>
                    <p class="precio">
                        <?= colones($promo['precio_promocion']) ?>
                        <del><?= colones($promo['precio']) ?></del>
                    </p>
                    <a href="#" class="btn btn-borde-verde js-whatsapp" data-producto="<?= e(campo($promo, 'nombre')) ?>"><?= t('consultar_whatsapp') ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="seccion fondo-claro">
        <div class="contenedor">
            <p class="subtitulo"><?= t('servicios_subtitulo') ?></p>
            <h2><?= t('servicios_titulo') ?></h2>
            <div class="servicios">
                <?php foreach ($servicios as $servicio): ?>
                    <article class="tarjeta-servicio">
                        <span class="icono"><?= $servicio['icono'] ?></span>
                        <h3><?= e(campo($servicio, 'nombre')) ?></h3>
                        <p><?= e(campo($servicio, 'descripcion')) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
