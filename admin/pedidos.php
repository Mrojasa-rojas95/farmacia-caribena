<?php
require_once '../includes/funciones.php';
exigirRol(['administrador', 'empleado']);

$mensaje = '';
$estados = ['pendiente', 'listo', 'entregado', 'cancelado'];

// Cambiar el estado de un pedido
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $idPedido = (int) $_POST['id_pedido'];
    $nuevoEstado = $_POST['estado'];

    $consulta = $conexion->prepare("SELECT estado FROM pedidos WHERE id_pedido = ?");
    $consulta->execute([$idPedido]);
    $estadoActual = $consulta->fetchColumn();

    // Un pedido entregado o cancelado ya no se puede cambiar
    if (in_array($nuevoEstado, $estados) && $estadoActual && $estadoActual != 'cancelado' && $estadoActual != 'entregado') {
        if ($nuevoEstado == 'cancelado') {
            // Si se cancela, los productos vuelven al inventario
            cancelarPedido($idPedido);
        } else {
            $consulta = $conexion->prepare("UPDATE pedidos SET estado = ? WHERE id_pedido = ?");
            $consulta->execute([$nuevoEstado, $idPedido]);
            registrarActividad("Cambió el pedido #$idPedido a $nuevoEstado");
        }
        $mensaje = t('estado_actualizado');
    }
}

// Filtro opcional por estado (?estado=pendiente); solo se aceptan los estados de la lista
$estadoFiltro = $_GET['estado'] ?? '';
$filtro = in_array($estadoFiltro, $estados) ? "WHERE pe.estado = '$estadoFiltro'" : '';

$sql = "SELECT pe.id_pedido, pe.fecha, pe.metodo_pago, pe.estado,
               CONCAT(u.nombre, ' ', u.apellido) AS cliente, u.telefono,
               GROUP_CONCAT(CONCAT(d.cantidad, ' x ', p.nombre_$idioma) SEPARATOR ', ') AS productos,
               SUM(d.cantidad * d.precio_unitario) AS total
        FROM pedidos pe
        INNER JOIN usuarios u ON u.id_usuario = pe.id_usuario
        INNER JOIN detalle_pedido d ON d.id_pedido = pe.id_pedido
        INNER JOIN productos p ON p.id_producto = d.id_producto
        $filtro
        GROUP BY pe.id_pedido, pe.fecha, pe.metodo_pago, pe.estado, u.nombre, u.apellido, u.telefono
        ORDER BY pe.fecha DESC";
$pedidos = $conexion->query($sql)->fetchAll();

$titulo = t('nav_pedidos');
$paginaActiva = 'admin-pedidos';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_pedidos') ?></h1>

    <div class="filtros-estado">
        <a href="pedidos.php" class="<?= $estadoFiltro == '' ? 'activo' : '' ?>"><?= t('todos') ?></a>
        <?php foreach ($estados as $estado): ?>
            <a href="?estado=<?= $estado ?>" class="<?= $estadoFiltro == $estado ? 'activo' : '' ?>"><?= t('estado_' . $estado) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($mensaje): ?>
        <p class="alerta alerta-exito"><?= $mensaje ?></p>
    <?php endif; ?>

    <?php if (count($pedidos) == 0): ?>
        <p><?= t('sin_pedidos') ?></p>
    <?php else: ?>
        <table class="tabla">
            <tr>
                <th>#</th>
                <th><?= t('fecha') ?></th>
                <th><?= t('cliente') ?></th>
                <th><?= t('productos') ?></th>
                <th><?= t('metodo_pago') ?></th>
                <th><?= t('total') ?></th>
                <th><?= t('estado') ?></th>
            </tr>
            <?php foreach ($pedidos as $pedido): ?>
                <tr>
                    <td><a href="../comprobante.php?id=<?= $pedido['id_pedido'] ?>">#<?= $pedido['id_pedido'] ?></a></td>
                    <td><?= fecha($pedido['fecha']) ?></td>
                    <td><?= e($pedido['cliente']) ?><br><small><?= e($pedido['telefono']) ?></small></td>
                    <td><?= e($pedido['productos']) ?></td>
                    <td><?= t('pago_' . $pedido['metodo_pago']) ?></td>
                    <td><?= colones($pedido['total']) ?></td>
                    <td>
                        <?php if ($pedido['estado'] == 'cancelado' || $pedido['estado'] == 'entregado'): ?>
                            <span class="estado estado-<?= $pedido['estado'] ?>"><?= t('estado_' . $pedido['estado']) ?></span>
                        <?php else: ?>
                            <form method="post" class="form-linea">
                                <input type="hidden" name="id_pedido" value="<?= $pedido['id_pedido'] ?>">
                                <select name="estado">
                                    <?php foreach ($estados as $estado): ?>
                                        <option value="<?= $estado ?>" <?= $estado == $pedido['estado'] ? 'selected' : '' ?>><?= t('estado_' . $estado) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-borde btn-chico"><?= t('guardar') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</main>
<?php require '../includes/footer.php'; ?>
