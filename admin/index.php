<?php
require_once '../includes/funciones.php';
exigirRol(['administrador', 'empleado']);

// Indicadores rápidos para el panel
$pedidosPendientes = $conexion->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'")->fetchColumn();
$consultasPendientes = $conexion->query("SELECT COUNT(*) FROM consultas WHERE estado = 'pendiente'")->fetchColumn();
$bajoInventario = $conexion->query("SELECT COUNT(*) FROM productos WHERE activo = 1 AND stock <= 5")->fetchColumn();
$ventasMes = $conexion->query("SELECT COALESCE(SUM(d.cantidad * d.precio_unitario), 0)
                               FROM pedidos p INNER JOIN detalle_pedido d ON d.id_pedido = p.id_pedido
                               WHERE p.estado = 'entregado'
                                 AND DATE_FORMAT(p.fecha, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();

$titulo = t('nav_panel');
$paginaActiva = 'panel';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('panel_bienvenida') ?>, <?= e(usuarioActual()['nombre']) ?></h1>
    <p><?= t('panel_texto') ?></p>

    <div class="indicadores">
        <a href="pedidos.php" class="indicador">
            <strong><?= $pedidosPendientes ?></strong>
            <span><?= t('pedidos_pendientes') ?></span>
        </a>
        <a href="consultas.php" class="indicador">
            <strong><?= $consultasPendientes ?></strong>
            <span><?= t('consultas_pendientes') ?></span>
        </a>
        <a href="productos.php" class="indicador <?= $bajoInventario > 0 ? 'indicador-alerta' : '' ?>">
            <strong><?= $bajoInventario ?></strong>
            <span><?= t('bajo_inventario') ?></span>
        </a>
        <?php if (tieneRol(['administrador'])): ?>
            <a href="reportes.php" class="indicador">
                <strong><?= colones($ventasMes) ?></strong>
                <span><?= t('ventas_mes') ?></span>
            </a>
        <?php endif; ?>
    </div>
</main>
<?php require '../includes/footer.php'; ?>
