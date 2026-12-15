<?php
$base = rutaBase();
$usuario = usuarioActual();
$cantidadCarrito = isset($_SESSION['carrito']) ? array_sum($_SESSION['carrito']) : 0;
?>
<!DOCTYPE html>
<html lang="<?= $idioma ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e(t('meta_descripcion')) ?>">
    <meta name="theme-color" content="#22607F">
    <title><?= e($titulo) ?> | Farmacia Caribeña</title>
    <link rel="icon" href="<?= $base ?>img/logo.png">
    <link rel="stylesheet" href="<?= $base ?>css/estilos.css">
</head>
<body>

<div class="barra-superior">
    <div class="contenedor">
        <span class="ocultar-movil">📍 <?= t('direccion_corta') ?> &nbsp; 🕗 <?= t('horario') ?></span>
        <div class="barra-derecha">
            <span class="ocultar-movil">📞 2758-1991</span>
            <?php if ($usuario): ?>
                <a href="<?= $base ?>perfil.php">👤 <?= e($usuario['nombre']) ?> (<?= t('rol_' . $usuario['rol']) ?>)</a>
                <a href="<?= $base ?>logout.php"><?= t('nav_salir') ?></a>
            <?php else: ?>
                <a href="<?= $base ?>login.php"><?= t('nav_ingresar') ?></a>
            <?php endif; ?>
            <a href="<?= enlaceIdioma($idioma == 'es' ? 'en' : 'es') ?>" class="btn-idioma"><?= $idioma == 'es' ? 'English' : 'Español' ?></a>
        </div>
    </div>
</div>

<header class="encabezado">
    <div class="contenedor nav">
        <a href="<?= $base ?>index.php" class="logo">
            <img src="<?= $base ?>img/logo.png" alt="Logo Farmacia Caribeña">
            <span><small>FARMACIA</small>CARIBEÑA</span>
        </a>

        <button class="btn-menu" id="btnMenu" aria-label="Menú">☰</button>

        <nav class="menu" id="menu">
            <a href="<?= $base ?>index.php" class="<?= $paginaActiva == 'inicio' ? 'activo' : '' ?>"><?= t('nav_inicio') ?></a>
            <a href="<?= $base ?>productos.php" class="<?= $paginaActiva == 'productos' ? 'activo' : '' ?>"><?= t('nav_productos') ?></a>
            <a href="<?= $base ?>acerca-de.php" class="<?= $paginaActiva == 'acerca' ? 'activo' : '' ?>"><?= t('nav_acerca') ?></a>
            <a href="<?= $base ?>contacto.php" class="<?= $paginaActiva == 'contacto' ? 'activo' : '' ?>"><?= t('nav_contacto') ?></a>

            <?php if (tieneRol(['cliente'])): ?>
                <a href="<?= $base ?>carrito.php" class="<?= $paginaActiva == 'carrito' ? 'activo' : '' ?>">🛒 <?= t('nav_carrito') ?> (<?= $cantidadCarrito ?>)</a>
                <a href="<?= $base ?>mis-pedidos.php" class="<?= $paginaActiva == 'mis-pedidos' ? 'activo' : '' ?>"><?= t('nav_mis_pedidos') ?></a>
            <?php endif; ?>

            <?php if (tieneRol(['administrador', 'empleado'])): ?>
                <a href="<?= $base ?>admin/index.php" class="<?= ($paginaActiva == 'panel' || str_starts_with($paginaActiva, 'admin')) ? 'activo' : '' ?>">⚙️ <?= t('nav_panel') ?></a>
            <?php endif; ?>

            <a href="#" class="btn btn-verde js-whatsapp" data-producto=""><?= t('pedir_whatsapp') ?></a>
        </nav>
    </div>
</header>

<?php if (isset($_SESSION['sesion_expirada'])): ?>
    <p class="contenedor alerta alerta-aviso aviso-sesion"><?= t('sesion_expirada') ?></p>
    <?php unset($_SESSION['sesion_expirada']); ?>
<?php endif; ?>
