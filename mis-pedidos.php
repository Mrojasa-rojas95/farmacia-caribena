<?php
require_once 'includes/funciones.php';
exigirRol(['cliente']);

$idUsuario = usuarioActual()['id'];
$mensaje = '';

// El cliente solo puede cancelar sus propios pedidos pendientes
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancelar'])) {
    $idPedido = (int) $_POST['id_pedido'];
    $consulta = $conexion->prepare("SELECT estado FROM pedidos WHERE id_pedido = ? AND id_usuario = ?");
    $consulta->execute([$idPedido, $idUsuario]);

    if ($consulta->fetchColumn() == 'pendiente' && cancelarPedido($idPedido)) {
        $mensaje = t('pedido_cancelado');
    }
}

// Pedidos del cliente con su total calculado desde el detalle
$sql = "SELECT pe.id_pedido, pe.fecha, pe.metodo_pago, pe.estado,
               SUM(d.cantidad * d.precio_unitario) AS total,
               SUM(d.cantidad) AS articulos
        FROM pedidos pe
        INNER JOIN detalle_pedido d ON d.id_pedido = pe.id_pedido
        WHERE pe.id_usuario = ?
        GROUP BY pe.id_pedido, pe.fecha, pe.metodo_pago, pe.estado
        ORDER BY pe.fecha DESC";
$consulta = $conexion->prepare($sql);
$consulta->execute([$idUsuario]);
$pedidos = $consulta->fetchAll();

$titulo = t('nav_mis_pedidos');
$paginaActiva = 'mis-pedidos';
require 'includes/header.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_mis_pedidos') ?></h1>

    <?php if ($mensaje): ?><p class="alerta alerta-exito"><?= $mensaje ?></p><?php endif; ?>

    <?php if (count($pedidos) == 0): ?>
        <p><?= t('sin_pedidos') ?></p>
    <?php else: ?>
        <table class="tabla">
            <tr>
                <th>#</th>
                <th><?= t('fecha') ?></th>
                <th><?= t('articulos') ?></th>
                <th><?= t('metodo_pago') ?></th>
                <th><?= t('total') ?></th>
                <th><?= t('estado') ?></th>
                <th></th>
            </tr>
            <?php foreach ($pedidos as $pedido): ?>
                <tr>
                    <td><?= $pedido['id_pedido'] ?></td>
                    <td><?= fecha($pedido['fecha']) ?></td>
                    <td><?= $pedido['articulos'] ?></td>
                    <td><?= t('pago_' . $pedido['metodo_pago']) ?></td>
                    <td><?= colones($pedido['total']) ?></td>
                    <td><span class="estado estado-<?= $pedido['estado'] ?>"><?= t('estado_' . $pedido['estado']) ?></span></td>
                    <td class="acciones">
                        <a href="comprobante.php?id=<?= $pedido['id_pedido'] ?>" class="btn btn-borde btn-chico"><?= t('comprobante') ?></a>
                        <?php if ($pedido['estado'] == 'pendiente'): ?>
                            <form method="post" class="js-confirmar-form">
                                <input type="hidden" name="id_pedido" value="<?= $pedido['id_pedido'] ?>">
                                <button type="submit" name="cancelar" class="btn btn-rojo btn-chico"><?= t('cancelar') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</main>
<script>
    // Confirmación antes de cancelar una reserva
    document.querySelectorAll('.js-confirmar-form').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (!confirm("<?= t('confirmar_cancelar') ?>")) {
                evento.preventDefault();
            }
        });
    });
</script>
<?php require 'includes/footer.php'; ?>
