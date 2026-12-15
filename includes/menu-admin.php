<?php
// Submenú del panel: cada opción aparece solo si el rol tiene acceso
$opcionesAdmin = [
    ['index.php', 'panel', 'nav_panel', ['administrador', 'empleado']],
    ['pedidos.php', 'admin-pedidos', 'nav_pedidos', ['administrador', 'empleado']],
    ['consultas.php', 'admin-consultas', 'nav_consultas', ['administrador', 'empleado']],
    ['productos.php', 'admin-productos', 'nav_admin_productos', ['administrador', 'empleado']],
    ['promociones.php', 'admin-promociones', 'nav_promociones', ['administrador']],
    ['servicios.php', 'admin-servicios', 'nav_servicios', ['administrador']],
    ['usuarios.php', 'admin-usuarios', 'nav_usuarios', ['administrador']],
    ['reportes.php', 'admin-reportes', 'nav_reportes', ['administrador']],
    ['bitacora.php', 'admin-bitacora', 'nav_bitacora', ['administrador']],
];
?>
<nav class="menu-admin contenedor">
    <?php foreach ($opcionesAdmin as $opcion): ?>
        <?php if (tieneRol($opcion[3])): ?>
            <a href="<?= $opcion[0] ?>" class="<?= $paginaActiva == $opcion[1] ? 'activo' : '' ?>"><?= t($opcion[2]) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
