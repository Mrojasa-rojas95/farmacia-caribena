<?php
require_once 'includes/funciones.php';

$mensaje = '';

// Agregar un producto al carrito (solo clientes)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && tieneRol(['cliente'])) {
    $idProducto = (int) $_POST['id_producto'];
    if (!isset($_SESSION['carrito'][$idProducto])) {
        $_SESSION['carrito'][$idProducto] = 0;
    }
    $_SESSION['carrito'][$idProducto]++;
    $mensaje = t('agregado_carrito');
}

$categorias = $conexion->query("SELECT * FROM categorias ORDER BY id_categoria")->fetchAll();

// Productos activos con su categoría y, si tiene, el precio de promoción vigente
$sql = "SELECT p.*, c.codigo AS categoria, c.nombre_es AS categoria_es, c.nombre_en AS categoria_en,
               pr.precio_promocion
        FROM productos p
        INNER JOIN categorias c ON c.id_categoria = p.id_categoria
        LEFT JOIN promociones pr ON pr.id_producto = p.id_producto
             AND pr.activo = 1 AND CURDATE() BETWEEN pr.fecha_inicio AND pr.fecha_fin
        WHERE p.activo = 1
        ORDER BY p.nombre_es";
$productos = $conexion->query($sql)->fetchAll();

$titulo = t('nav_productos');
$paginaActiva = 'productos';
require 'includes/header.php';
?>
<main>
    <section class="cabecera-pagina">
        <div class="contenedor cabecera-flex">
            <div>
                <h1><?= t('catalogo_titulo') ?></h1>
                <p><?= t('catalogo_texto') ?></p>
            </div>
            <input type="text" id="buscador" class="buscador" placeholder="🔍 <?= t('buscar_placeholder') ?>">
        </div>
    </section>

    <section class="contenedor catalogo">
        <aside class="filtros">
            <h3><?= t('categorias') ?></h3>
            <button class="filtro activo" data-categoria="todas"><?= t('todas') ?> (<?= count($productos) ?>)</button>
            <?php foreach ($categorias as $categoria): ?>
                <button class="filtro" data-categoria="<?= $categoria['codigo'] ?>"><?= e(campo($categoria, 'nombre')) ?></button>
            <?php endforeach; ?>

            <div class="caja-ayuda">
                <strong><?= t('no_encuentra') ?></strong>
                <p><?= t('no_encuentra_texto') ?></p>
            </div>
        </aside>

        <div>
            <?php if ($mensaje): ?>
                <p class="alerta alerta-exito"><?= $mensaje ?> <a href="carrito.php"><?= t('ver_carrito') ?></a></p>
            <?php endif; ?>
            <p class="alerta alerta-aviso">⚠️ <?= t('aviso_receta') ?></p>
            <p id="sinResultados" class="oculto"><?= t('sin_resultados') ?></p>

            <div class="grid-productos">
                <?php foreach ($productos as $producto): ?>
                    <article class="tarjeta-producto" data-categoria="<?= $producto['categoria'] ?>"
                             data-nombre="<?= e(campo($producto, 'nombre')) ?>">
                        <div class="tarjeta-top">
                            <?php if ($producto['precio_promocion']): ?>
                                <span class="badge-promo"><?= t('promocion') ?></span>
                            <?php endif; ?>
                            <?php if ($producto['stock'] > 0): ?>
                                <span class="badge-disponible">● <?= t('disponible') ?></span>
                            <?php else: ?>
                                <span class="badge-agotado">● <?= t('agotado') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="tarjeta-imagen">
                            <?php if ($producto['imagen']): ?>
                                <img src="img/productos/<?= e($producto['imagen']) ?>" alt="<?= e(campo($producto, 'nombre')) ?>" loading="lazy">
                            <?php else: ?>
                                <span><?= iconoCategoria($producto['categoria']) ?></span>
                            <?php endif; ?>
                        </div>
                        <small class="categoria"><?= e(campo($producto, 'categoria')) ?></small>
                        <h3><?= e(campo($producto, 'nombre')) ?></h3>
                        <p><?= e(campo($producto, 'descripcion')) ?></p>
                        <?php if ($producto['requiere_receta']): ?>
                            <p class="receta">📄 <?= t('requiere_receta') ?></p>
                        <?php endif; ?>

                        <?php if ($producto['precio_promocion']): ?>
                            <p class="precio rojo"><?= colones($producto['precio_promocion']) ?> <del><?= colones($producto['precio']) ?></del></p>
                        <?php else: ?>
                            <p class="precio"><?= colones($producto['precio']) ?></p>
                        <?php endif; ?>

                        <a href="#" class="btn btn-borde-verde js-whatsapp" data-producto="<?= e(campo($producto, 'nombre')) ?>"><?= t('consultar_whatsapp') ?></a>

                        <?php if (tieneRol(['cliente']) && $producto['stock'] > 0): ?>
                            <form method="post">
                                <input type="hidden" name="id_producto" value="<?= $producto['id_producto'] ?>">
                                <button type="submit" class="btn btn-verde ancho"><?= t('reservar') ?></button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (!usuarioActual()): ?>
                <p class="nota"><a href="login.php"><?= t('nav_ingresar') ?></a> <?= t('ingresar_para_reservar') ?></p>
            <?php endif; ?>
        </div>
    </section>
</main>
<script src="js/catalogo.js"></script>
<?php require 'includes/footer.php'; ?>
