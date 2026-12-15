<?php
require_once 'includes/funciones.php';
exigirRol(['cliente', 'empleado', 'administrador']);

$idPedido = (int) ($_GET['id'] ?? 0);

$sql = "SELECT p.*, CONCAT(u.nombre, ' ', u.apellido) AS cliente, u.correo, u.telefono
        FROM pedidos p INNER JOIN usuarios u ON u.id_usuario = p.id_usuario
        WHERE p.id_pedido = ?";
$consulta = $conexion->prepare($sql);
$consulta->execute([$idPedido]);
$pedido = $consulta->fetch();

// Un cliente no puede ver el comprobante de otra persona
if (!$pedido || (tieneRol(['cliente']) && $pedido['id_usuario'] != usuarioActual()['id'])) {
    http_response_code(404);
    die(t('no_encontrado'));
}

$consulta = $conexion->prepare("SELECT d.cantidad, d.precio_unitario, p.nombre_es, p.nombre_en, p.requiere_receta
                                FROM detalle_pedido d INNER JOIN productos p ON p.id_producto = d.id_producto
                                WHERE d.id_pedido = ?");
$consulta->execute([$idPedido]);
$lineas = $consulta->fetchAll();

$total = array_reduce($lineas, function ($suma, $linea) {
    return $suma + $linea['cantidad'] * $linea['precio_unitario'];
}, 0);
$conReceta = array_filter($lineas, function ($linea) {
    return $linea['requiere_receta'] == 1;
});
$llevaReceta = count($conReceta) > 0;

$titulo = t('comprobante') . ' #' . $idPedido;
$paginaActiva = '';
require 'includes/header.php';
?>
<main class="contenedor seccion">
    <div class="tarjeta comprobante">
        <div class="comprobante-encabezado">
            <img src="img/logo.png" alt="Farmacia Caribeña">
            <div>
                <h1><?= t('comprobante_reserva') ?> #<?= $idPedido ?></h1>
                <p><?= t('direccion') ?> · 2758-1991</p>
            </div>
        </div>

        <div class="fila-campos">
            <p><strong><?= t('cliente') ?>:</strong> <?= e($pedido['cliente']) ?><br><?= e($pedido['correo']) ?> · <?= e($pedido['telefono']) ?></p>
            <p><strong><?= t('fecha') ?>:</strong> <?= fecha($pedido['fecha']) ?><br>
               <strong><?= t('metodo_pago') ?>:</strong> <?= t('pago_' . $pedido['metodo_pago']) ?><br>
               <strong><?= t('estado') ?>:</strong> <?= t('estado_' . $pedido['estado']) ?></p>
        </div>

        <table class="tabla">
            <tr><th><?= t('producto') ?></th><th><?= t('cantidad') ?></th><th><?= t('precio') ?></th><th><?= t('subtotal') ?></th></tr>
            <?php foreach ($lineas as $linea): ?>
                <tr>
                    <td><?= e(campo($linea, 'nombre')) ?><?= $linea['requiere_receta'] ? ' 📄' : '' ?></td>
                    <td><?= $linea['cantidad'] ?></td>
                    <td><?= colones($linea['precio_unitario']) ?></td>
                    <td><?= colones($linea['cantidad'] * $linea['precio_unitario']) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total"><td colspan="3"><?= t('total') ?></td><td><?= colones($total) ?></td></tr>
        </table>

        <?php if ($llevaReceta): ?>
            <p class="alerta alerta-aviso">📄 <?= t('aviso_receta') ?></p>
        <?php endif; ?>
        <p class="nota"><?= t('nota_reserva') ?></p>

        <button onclick="window.print()" class="btn btn-verde no-imprimir">🖨 <?= t('imprimir') ?></button>
    </div>
</main>
<?php require 'includes/footer.php'; ?>
