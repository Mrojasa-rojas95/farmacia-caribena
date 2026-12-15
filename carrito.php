<?php
require_once 'includes/funciones.php';
exigirRol(['cliente']);

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'];

    if ($accion == 'actualizar') {
        $idProducto = (int) $_POST['id_producto'];
        $cantidad = (int) $_POST['cantidad'];
        if ($cantidad > 0) {
            $_SESSION['carrito'][$idProducto] = $cantidad;
        } else {
            unset($_SESSION['carrito'][$idProducto]);
        }
    }

    if ($accion == 'quitar') {
        unset($_SESSION['carrito'][(int) $_POST['id_producto']]);
    }

    if ($accion == 'confirmar' && count($_SESSION['carrito']) > 0) {
        $metodoPago = $_POST['metodo_pago'];
        if (!in_array($metodoPago, ['efectivo', 'tarjeta', 'sinpe'])) {
            $error = t('error_pago');
        } else {
            // Transacción: si algo falla no se guarda nada
            try {
                $conexion->beginTransaction();

                $consulta = $conexion->prepare("INSERT INTO pedidos (id_usuario, metodo_pago) VALUES (?, ?)");
                $consulta->execute([usuarioActual()['id'], $metodoPago]);
                $idPedido = $conexion->lastInsertId();

                foreach ($_SESSION['carrito'] as $idProducto => $cantidad) {
                    // Precio actual (con promoción si está vigente)
                    $sql = "SELECT p.precio, p.stock, pr.precio_promocion
                            FROM productos p
                            LEFT JOIN promociones pr ON pr.id_producto = p.id_producto
                                 AND pr.activo = 1 AND CURDATE() BETWEEN pr.fecha_inicio AND pr.fecha_fin
                            WHERE p.id_producto = ? AND p.activo = 1";
                    $consulta = $conexion->prepare($sql);
                    $consulta->execute([$idProducto]);
                    $producto = $consulta->fetch();

                    if (!$producto || $producto['stock'] < $cantidad) {
                        throw new Exception(t('error_stock'));
                    }
                    $precio = $producto['precio_promocion'] ?? $producto['precio'];

                    $consulta = $conexion->prepare("INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
                    $consulta->execute([$idPedido, $idProducto, $cantidad, $precio]);

                    $consulta = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id_producto = ?");
                    $consulta->execute([$cantidad, $idProducto]);
                }

                $conexion->commit();
                registrarActividad("Hizo la reserva #$idPedido");
                $_SESSION['carrito'] = [];
                $mensaje = t('pedido_creado') . ' #' . $idPedido;
            } catch (Exception $e) {
                // Si algo falla, se deshace todo lo que se guardó en esta transacción
                $conexion->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}

// Datos de los productos que están en el carrito
$items = [];
$total = 0;
if (count($_SESSION['carrito']) > 0) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['carrito'])));
    $sql = "SELECT p.id_producto, p.nombre_es, p.nombre_en, p.precio, p.stock, pr.precio_promocion
            FROM productos p
            LEFT JOIN promociones pr ON pr.id_producto = p.id_producto
                 AND pr.activo = 1 AND CURDATE() BETWEEN pr.fecha_inicio AND pr.fecha_fin
            WHERE p.id_producto IN ($ids)";
    foreach ($conexion->query($sql)->fetchAll() as $producto) {
        $producto['cantidad'] = $_SESSION['carrito'][$producto['id_producto']];
        $producto['precio_final'] = $producto['precio_promocion'] ?? $producto['precio'];
        $producto['subtotal'] = $producto['precio_final'] * $producto['cantidad'];
        $total += $producto['subtotal'];
        $items[] = $producto;
    }
}

$titulo = t('nav_carrito');
$paginaActiva = 'carrito';
require 'includes/header.php';
?>
<main class="contenedor seccion">
    <h1>🛒 <?= t('nav_carrito') ?></h1>

    <?php if ($mensaje): ?>
        <p class="alerta alerta-exito"><?= $mensaje ?>. <a href="mis-pedidos.php"><?= t('nav_mis_pedidos') ?></a></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="alerta alerta-error"><?= $error ?></p>
    <?php endif; ?>

    <?php if (count($items) == 0): ?>
        <p><?= t('carrito_vacio') ?> <a href="productos.php"><?= t('ver_productos') ?></a></p>
    <?php else: ?>
        <table class="tabla">
            <tr>
                <th><?= t('producto') ?></th>
                <th><?= t('precio') ?></th>
                <th><?= t('cantidad') ?></th>
                <th><?= t('subtotal') ?></th>
                <th></th>
            </tr>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e(campo($item, 'nombre')) ?></td>
                    <td><?= colones($item['precio_final']) ?></td>
                    <td>
                        <form method="post" class="form-linea">
                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="id_producto" value="<?= $item['id_producto'] ?>">
                            <input type="number" name="cantidad" value="<?= $item['cantidad'] ?>" min="0" max="<?= $item['stock'] ?>" class="input-corto">
                            <button type="submit" class="btn btn-borde btn-chico"><?= t('actualizar') ?></button>
                        </form>
                    </td>
                    <td><?= colones($item['subtotal']) ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="accion" value="quitar">
                            <input type="hidden" name="id_producto" value="<?= $item['id_producto'] ?>">
                            <button type="submit" class="btn btn-rojo btn-chico"><?= t('quitar') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total">
                <td colspan="3"><?= t('total') ?></td>
                <td colspan="2"><?= colones($total) ?></td>
            </tr>
        </table>

        <form method="post" class="tarjeta confirmar-pedido">
            <input type="hidden" name="accion" value="confirmar">
            <label for="metodo_pago"><?= t('metodo_pago') ?></label>
            <select name="metodo_pago" id="metodo_pago">
                <option value="efectivo"><?= t('pago_efectivo') ?></option>
                <option value="tarjeta"><?= t('pago_tarjeta') ?></option>
                <option value="sinpe">SINPE Móvil</option>
            </select>
            <p class="nota"><?= t('nota_reserva') ?></p>
            <button type="submit" class="btn btn-verde"><?= t('confirmar_reserva') ?></button>
        </form>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
