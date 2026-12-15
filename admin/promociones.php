<?php
require_once '../includes/funciones.php';
exigirRol(['administrador']);

$mensaje = '';
$error = '';
$promocion = ['id_promocion' => '', 'id_producto' => '', 'precio_promocion' => '',
              'fecha_inicio' => date('Y-m-d'), 'fecha_fin' => date('Y-m-t'), 'activo' => 1];

// Crear o editar
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($promocion as $campo => $valor) {
        $promocion[$campo] = trim($_POST[$campo] ?? '');
    }
    $promocion['activo'] = isset($_POST['activo']) ? 1 : 0;

    // El precio de promoción tiene que ser menor al precio normal del producto
    $consulta = $conexion->prepare("SELECT precio FROM productos WHERE id_producto = ?");
    $consulta->execute([$promocion['id_producto']]);
    $precioNormal = $consulta->fetchColumn();

    if (!$precioNormal || $promocion['precio_promocion'] <= 0 || $promocion['precio_promocion'] >= $precioNormal) {
        $error = t('error_promo_precio');
    } elseif ($promocion['fecha_fin'] < $promocion['fecha_inicio']) {
        $error = t('error_promo_fechas');
    } elseif ($promocion['activo'] && promocionCruzada($promocion)) {
        $error = t('error_promo_cruzada');
    } else {
        $valores = [$promocion['id_producto'], $promocion['precio_promocion'],
                    $promocion['fecha_inicio'], $promocion['fecha_fin'], $promocion['activo']];
        if ($promocion['id_promocion'] == '') {
            $sql = "INSERT INTO promociones (id_producto, precio_promocion, fecha_inicio, fecha_fin, activo)
                    VALUES (?, ?, ?, ?, ?)";
        } else {
            $sql = "UPDATE promociones SET id_producto = ?, precio_promocion = ?, fecha_inicio = ?,
                           fecha_fin = ?, activo = ? WHERE id_promocion = ?";
            $valores[] = $promocion['id_promocion'];
        }
        $consulta = $conexion->prepare($sql);
        $consulta->execute($valores);
        registrarActividad('Guardó una promoción del producto #' . $promocion['id_producto']);
        header('Location: promociones.php?guardado=1');
        exit;
    }
}

// Eliminar
if (isset($_GET['eliminar'])) {
    $consulta = $conexion->prepare("DELETE FROM promociones WHERE id_promocion = ?");
    $consulta->execute([(int) $_GET['eliminar']]);
    registrarActividad('Eliminó la promoción #' . (int) $_GET['eliminar']);
    $mensaje = t('registro_eliminado');
}

if (isset($_GET['editar'])) {
    $consulta = $conexion->prepare("SELECT * FROM promociones WHERE id_promocion = ?");
    $consulta->execute([(int) $_GET['editar']]);
    $promocion = $consulta->fetch() ?: $promocion;
}
if (isset($_GET['guardado'])) {
    $mensaje = t('registro_guardado');
}

$productos = $conexion->query("SELECT id_producto, nombre_es, nombre_en, precio FROM productos WHERE activo = 1 ORDER BY nombre_es")->fetchAll();
$promociones = $conexion->query("SELECT pr.*, p.nombre_es, p.nombre_en, p.precio
                                 FROM promociones pr INNER JOIN productos p ON p.id_producto = pr.id_producto
                                 ORDER BY pr.fecha_fin DESC")->fetchAll();

$titulo = t('nav_promociones');
$paginaActiva = 'admin-promociones';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_promociones') ?></h1>

    <?php if ($mensaje): ?><p class="alerta alerta-exito"><?= $mensaje ?></p><?php endif; ?>
    <?php if ($error): ?><p class="alerta alerta-error"><?= $error ?></p><?php endif; ?>

    <form method="post" class="tarjeta form-producto">
        <h2><?= $promocion['id_promocion'] ? t('editar') : t('nueva_promocion') ?></h2>
        <input type="hidden" name="id_promocion" value="<?= $promocion['id_promocion'] ?>">
        <div class="fila-campos">
            <div>
                <label><?= t('producto') ?></label>
                <select name="id_producto">
                    <?php foreach ($productos as $producto): ?>
                        <option value="<?= $producto['id_producto'] ?>" <?= $producto['id_producto'] == $promocion['id_producto'] ? 'selected' : '' ?>>
                            <?= e(campo($producto, 'nombre')) ?> (<?= colones($producto['precio']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label><?= t('precio_promocion') ?> (₡)</label>
                <input type="number" name="precio_promocion" min="1" value="<?= e($promocion['precio_promocion']) ?>" required>
            </div>
        </div>
        <div class="fila-campos">
            <div>
                <label><?= t('fecha_inicio') ?></label>
                <input type="date" name="fecha_inicio" value="<?= e($promocion['fecha_inicio']) ?>" required>
            </div>
            <div>
                <label><?= t('fecha_fin') ?></label>
                <input type="date" name="fecha_fin" value="<?= e($promocion['fecha_fin']) ?>" required>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="activo" <?= $promocion['activo'] ? 'checked' : '' ?>> <?= t('activo') ?></label>
        <button type="submit" class="btn btn-verde"><?= t('guardar') ?></button>
        <?php if ($promocion['id_promocion']): ?>
            <a href="promociones.php" class="btn btn-borde"><?= t('cancelar') ?></a>
        <?php endif; ?>
    </form>

    <table class="tabla">
        <tr>
            <th><?= t('producto') ?></th>
            <th><?= t('precio') ?></th>
            <th><?= t('precio_promocion') ?></th>
            <th><?= t('descuento') ?></th>
            <th><?= t('vigencia') ?></th>
            <th><?= t('estado') ?></th>
            <th></th>
        </tr>
        <?php foreach ($promociones as $fila):
            $vigente = $fila['activo'] && date('Y-m-d') >= $fila['fecha_inicio'] && date('Y-m-d') <= $fila['fecha_fin']; ?>
            <tr>
                <td><?= e(campo($fila, 'nombre')) ?></td>
                <td><?= colones($fila['precio']) ?></td>
                <td><?= colones($fila['precio_promocion']) ?></td>
                <td>-<?= round(100 - $fila['precio_promocion'] * 100 / $fila['precio']) ?>%</td>
                <td><?= date('d/m/Y', strtotime($fila['fecha_inicio'])) ?> – <?= date('d/m/Y', strtotime($fila['fecha_fin'])) ?></td>
                <td><span class="estado <?= $vigente ? 'estado-entregado' : '' ?>"><?= $vigente ? t('vigente') : t('no_vigente') ?></span></td>
                <td class="acciones">
                    <a href="?editar=<?= $fila['id_promocion'] ?>" class="btn btn-borde btn-chico"><?= t('editar') ?></a>
                    <a href="?eliminar=<?= $fila['id_promocion'] ?>" class="btn btn-rojo btn-chico js-confirmar"><?= t('eliminar') ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<script>const TEXTO_CONFIRMAR = "<?= t('confirmar_eliminar') ?>";</script>
<script src="../js/admin.js"></script>
<?php require '../includes/footer.php'; ?>
