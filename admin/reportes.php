<?php
require_once '../includes/funciones.php';
exigirRol(['administrador']);

// Solo se cuentan como ventas los pedidos entregados
$sqlMeses = "SELECT DATE_FORMAT(p.fecha, '%Y-%m') AS mes,
                    COUNT(DISTINCT p.id_pedido) AS pedidos,
                    SUM(d.cantidad * d.precio_unitario) AS total
             FROM pedidos p INNER JOIN detalle_pedido d ON d.id_pedido = p.id_pedido
             WHERE p.estado = 'entregado'
             GROUP BY mes ORDER BY mes DESC LIMIT 6";
$ventasPorMes = $conexion->query($sqlMeses)->fetchAll();

$sqlTop = "SELECT pr.nombre_es, pr.nombre_en, SUM(d.cantidad) AS unidades,
                  SUM(d.cantidad * d.precio_unitario) AS total
           FROM detalle_pedido d
           INNER JOIN pedidos p ON p.id_pedido = d.id_pedido
           INNER JOIN productos pr ON pr.id_producto = d.id_producto
           WHERE p.estado <> 'cancelado'
           GROUP BY pr.id_producto, pr.nombre_es, pr.nombre_en
           ORDER BY unidades DESC LIMIT 5";
$masReservados = $conexion->query($sqlTop)->fetchAll();

$sqlPago = "SELECT p.metodo_pago, COUNT(*) AS cantidad FROM pedidos p
            WHERE p.estado <> 'cancelado' GROUP BY p.metodo_pago";
$porMetodo = $conexion->query($sqlPago)->fetchAll();

$bajoInventario = $conexion->query("SELECT nombre_es, nombre_en, stock FROM productos
                                    WHERE activo = 1 AND stock <= 5 ORDER BY stock")->fetchAll();

// Totales calculados con funciones de arreglos
$totalVendido = array_reduce($ventasPorMes, function ($suma, $fila) {
    return $suma + $fila['total'];
}, 0);
$totalPedidos = array_sum(array_column($ventasPorMes, 'pedidos'));
$ticketPromedio = $totalPedidos > 0 ? $totalVendido / $totalPedidos : 0;
$mayorMes = count($ventasPorMes) > 0 ? max(array_column($ventasPorMes, 'total')) : 1;
$totalMetodos = array_sum(array_column($porMetodo, 'cantidad'));

// Descargar el detalle de ventas en CSV (se abre en Excel)
if (isset($_GET['exportar'])) {
    $sql = "SELECT p.id_pedido, p.fecha, CONCAT(u.nombre, ' ', u.apellido) AS cliente, p.metodo_pago, p.estado,
                   SUM(d.cantidad * d.precio_unitario) AS total
            FROM pedidos p
            INNER JOIN usuarios u ON u.id_usuario = p.id_usuario
            INNER JOIN detalle_pedido d ON d.id_pedido = p.id_pedido
            GROUP BY p.id_pedido, p.fecha, u.nombre, u.apellido, p.metodo_pago, p.estado
            ORDER BY p.fecha";
    $filas = $conexion->query($sql)->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reservas_farmacia_caribena_' . date('Y-m-d') . '.csv"');
    $salida = fopen('php://output', 'w');
    fwrite($salida, "\xEF\xBB\xBF"); // para que Excel lea bien las tildes
    fputcsv($salida, ['Pedido', 'Fecha', 'Cliente', 'Metodo de pago', 'Estado', 'Total CRC'], ';');
    foreach ($filas as $fila) {
        fputcsv($salida, $fila, ';');
    }
    fclose($salida);
    registrarActividad('Exportó el reporte de reservas');
    exit;
}

$titulo = t('nav_reportes');
$paginaActiva = 'admin-reportes';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <div class="cabecera-flex">
        <h1><?= t('nav_reportes') ?></h1>
        <a href="?exportar=csv" class="btn btn-verde">⬇ <?= t('exportar_csv') ?></a>
    </div>

    <div class="indicadores">
        <div class="indicador"><strong><?= colones($totalVendido) ?></strong><span><?= t('total_vendido') ?></span></div>
        <div class="indicador"><strong><?= $totalPedidos ?></strong><span><?= t('pedidos_entregados') ?></span></div>
        <div class="indicador"><strong><?= colones($ticketPromedio) ?></strong><span><?= t('ticket_promedio') ?></span></div>
    </div>

    <div class="reportes">
        <section class="tarjeta">
            <h2><?= t('ventas_por_mes') ?></h2>
            <?php if (count($ventasPorMes) == 0): ?><p><?= t('sin_datos') ?></p><?php endif; ?>
            <?php foreach ($ventasPorMes as $fila): ?>
                <div class="barra-reporte">
                    <span class="barra-etiqueta"><?= date('m/Y', strtotime($fila['mes'] . '-01')) ?></span>
                    <div class="barra-fondo">
                        <div class="barra-valor" style="width: <?= round($fila['total'] * 100 / $mayorMes) ?>%"></div>
                    </div>
                    <span class="barra-monto"><?= colones($fila['total']) ?></span>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="tarjeta">
            <h2><?= t('mas_reservados') ?></h2>
            <table class="tabla">
                <tr><th><?= t('producto') ?></th><th><?= t('unidades') ?></th><th><?= t('total') ?></th></tr>
                <?php foreach ($masReservados as $fila): ?>
                    <tr><td><?= e(campo($fila, 'nombre')) ?></td><td><?= $fila['unidades'] ?></td><td><?= colones($fila['total']) ?></td></tr>
                <?php endforeach; ?>
            </table>
        </section>

        <section class="tarjeta">
            <h2><?= t('metodo_pago') ?></h2>
            <?php foreach ($porMetodo as $fila):
                $porcentaje = round($fila['cantidad'] * 100 / $totalMetodos); ?>
                <div class="barra-reporte">
                    <span class="barra-etiqueta"><?= t('pago_' . $fila['metodo_pago']) ?></span>
                    <div class="barra-fondo"><div class="barra-valor azul" style="width: <?= $porcentaje ?>%"></div></div>
                    <span class="barra-monto"><?= $porcentaje ?>%</span>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="tarjeta">
            <h2>⚠️ <?= t('bajo_inventario') ?></h2>
            <?php if (count($bajoInventario) == 0): ?>
                <p><?= t('inventario_ok') ?></p>
            <?php else: ?>
                <table class="tabla">
                    <tr><th><?= t('producto') ?></th><th><?= t('existencias') ?></th></tr>
                    <?php foreach ($bajoInventario as $fila): ?>
                        <tr><td><?= e(campo($fila, 'nombre')) ?></td><td class="rojo"><?= $fila['stock'] ?></td></tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </section>
    </div>
    <p class="nota"><?= t('nota_reportes') ?></p>
</main>
<?php require '../includes/footer.php'; ?>
