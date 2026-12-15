<?php
require_once '../includes/funciones.php';
exigirRol(['administrador', 'empleado']);

$esAdmin = tieneRol(['administrador']);
$mensaje = '';
$error = '';

// Producto vacío para el formulario de "nuevo"
$producto = [
    'id_producto' => '', 'id_categoria' => '', 'nombre_es' => '', 'nombre_en' => '',
    'descripcion_es' => '', 'descripcion_en' => '', 'precio' => '', 'stock' => '',
    'requiere_receta' => 0, 'activo' => 1, 'imagen' => null
];

// ---------- Empleado y administrador: ajustar existencias ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajustar_stock'])) {
    $stock = (int) $_POST['stock'];
    if ($stock >= 0) {
        $consulta = $conexion->prepare("UPDATE productos SET stock = ? WHERE id_producto = ?");
        $consulta->execute([$stock, (int) $_POST['id_producto']]);
        registrarActividad('Ajustó existencias del producto #' . (int) $_POST['id_producto'] . " a $stock");
        $mensaje = t('producto_guardado');
    }
}

// ---------- Solo administrador: crear y editar ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_producto']) && $esAdmin) {
    foreach ($producto as $campo => $valor) {
        $producto[$campo] = trim($_POST[$campo] ?? '');
    }
    // Los checkbox no se envían cuando están desmarcados
    $producto['requiere_receta'] = isset($_POST['requiere_receta']) ? 1 : 0;
    $producto['activo'] = isset($_POST['activo']) ? 1 : 0;
    $producto['imagen'] = $_POST['imagen_actual'] ?: null;

    try {
        if ($producto['nombre_es'] == '' || $producto['nombre_en'] == '' || $producto['precio'] <= 0 || $producto['stock'] < 0) {
            throw new Exception(t('error_producto'));
        }

        // Foto nueva (opcional)
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] != UPLOAD_ERR_NO_FILE) {
            $producto['imagen'] = subirImagen($_FILES['imagen']);
        }

        $valores = [
            $producto['id_categoria'], $producto['nombre_es'], $producto['nombre_en'],
            $producto['descripcion_es'], $producto['descripcion_en'], $producto['precio'],
            $producto['stock'], $producto['requiere_receta'], $producto['imagen'], $producto['activo']
        ];

        if ($producto['id_producto'] == '') {
            $sql = "INSERT INTO productos (id_categoria, nombre_es, nombre_en, descripcion_es, descripcion_en,
                                           precio, stock, requiere_receta, imagen, activo)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $accion = 'Creó el producto ' . $producto['nombre_es'];
        } else {
            $sql = "UPDATE productos SET id_categoria = ?, nombre_es = ?, nombre_en = ?, descripcion_es = ?,
                           descripcion_en = ?, precio = ?, stock = ?, requiere_receta = ?, imagen = ?, activo = ?
                    WHERE id_producto = ?";
            $valores[] = $producto['id_producto'];
            $accion = 'Editó el producto #' . $producto['id_producto'];
        }
        $consulta = $conexion->prepare($sql);
        $consulta->execute($valores);
        registrarActividad($accion);

        header('Location: productos.php?guardado=1');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// ---------- Solo administrador: eliminar ----------
if (isset($_GET['eliminar']) && $esAdmin) {
    $id = (int) $_GET['eliminar'];
    try {
        $consulta = $conexion->prepare("DELETE FROM productos WHERE id_producto = ?");
        $consulta->execute([$id]);
        registrarActividad("Eliminó el producto #$id");
        $mensaje = t('producto_eliminado');
    } catch (PDOException $e) {
        // Si el producto ya está en pedidos, la clave foránea no deja borrarlo: se desactiva
        $consulta = $conexion->prepare("UPDATE productos SET activo = 0 WHERE id_producto = ?");
        $consulta->execute([$id]);
        registrarActividad("Desactivó el producto #$id (tiene pedidos)");
        $mensaje = t('producto_desactivado');
    }
}

if (isset($_GET['editar']) && $esAdmin) {
    $consulta = $conexion->prepare("SELECT * FROM productos WHERE id_producto = ?");
    $consulta->execute([(int) $_GET['editar']]);
    $producto = $consulta->fetch() ?: $producto;
}

if (isset($_GET['guardado'])) {
    $mensaje = t('producto_guardado');
}

$categorias = $conexion->query("SELECT * FROM categorias")->fetchAll();
$productos = $conexion->query("SELECT p.*, c.codigo, c.nombre_es AS categoria_es, c.nombre_en AS categoria_en
                               FROM productos p INNER JOIN categorias c ON c.id_categoria = p.id_categoria
                               ORDER BY p.nombre_es")->fetchAll();

$titulo = t('nav_admin_productos');
$paginaActiva = 'admin-productos';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_admin_productos') ?></h1>

    <?php if ($mensaje): ?>
        <p class="alerta alerta-exito"><?= $mensaje ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="alerta alerta-error"><?= $error ?></p>
    <?php endif; ?>

    <?php if ($esAdmin): ?>
    <form method="post" enctype="multipart/form-data" class="tarjeta form-producto">
        <h2><?= $producto['id_producto'] ? t('editar_producto') : t('nuevo_producto') ?></h2>
        <input type="hidden" name="id_producto" value="<?= $producto['id_producto'] ?>">
        <input type="hidden" name="imagen_actual" value="<?= e($producto['imagen']) ?>">

        <div class="fila-campos">
            <div>
                <label><?= t('nombre') ?> (ES)</label>
                <input type="text" name="nombre_es" value="<?= e($producto['nombre_es']) ?>" required>
            </div>
            <div>
                <label><?= t('nombre') ?> (EN)</label>
                <input type="text" name="nombre_en" value="<?= e($producto['nombre_en']) ?>" required>
            </div>
        </div>
        <div class="fila-campos">
            <div>
                <label><?= t('descripcion') ?> (ES)</label>
                <input type="text" name="descripcion_es" value="<?= e($producto['descripcion_es']) ?>">
            </div>
            <div>
                <label><?= t('descripcion') ?> (EN)</label>
                <input type="text" name="descripcion_en" value="<?= e($producto['descripcion_en']) ?>">
            </div>
        </div>
        <div class="fila-campos">
            <div>
                <label><?= t('categoria') ?></label>
                <select name="id_categoria">
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= $categoria['id_categoria'] ?>" <?= $categoria['id_categoria'] == $producto['id_categoria'] ? 'selected' : '' ?>>
                            <?= e(campo($categoria, 'nombre')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label><?= t('precio') ?> (₡)</label>
                <input type="number" name="precio" min="1" value="<?= e($producto['precio']) ?>" required>
            </div>
            <div>
                <label><?= t('existencias') ?></label>
                <input type="number" name="stock" min="0" value="<?= e($producto['stock']) ?>" required>
            </div>
        </div>

        <label><?= t('foto') ?> (JPG, PNG, WEBP · máx. 2 MB)</label>
        <div class="campo-imagen">
            <?php if ($producto['imagen']): ?>
                <img src="../img/productos/<?= e($producto['imagen']) ?>" alt="" class="miniatura" id="vistaPrevia">
            <?php else: ?>
                <img src="" alt="" class="miniatura oculto" id="vistaPrevia">
            <?php endif; ?>
            <input type="file" name="imagen" id="imagen" accept="image/jpeg,image/png,image/webp">
        </div>

        <label class="check"><input type="checkbox" name="requiere_receta" <?= $producto['requiere_receta'] ? 'checked' : '' ?>> <?= t('requiere_receta') ?></label>
        <label class="check"><input type="checkbox" name="activo" <?= $producto['activo'] ? 'checked' : '' ?>> <?= t('activo') ?></label>

        <button type="submit" name="guardar_producto" class="btn btn-verde"><?= t('guardar') ?></button>
        <?php if ($producto['id_producto']): ?>
            <a href="productos.php" class="btn btn-borde"><?= t('cancelar') ?></a>
        <?php endif; ?>
    </form>
    <?php else: ?>
        <p class="alerta alerta-aviso"><?= t('empleado_solo_stock') ?></p>
    <?php endif; ?>

    <table class="tabla">
        <tr>
            <th></th>
            <th><?= t('producto') ?></th>
            <th><?= t('categoria') ?></th>
            <th><?= t('precio') ?></th>
            <th><?= t('existencias') ?></th>
            <th><?= t('activo') ?></th>
            <?php if ($esAdmin): ?><th></th><?php endif; ?>
        </tr>
        <?php foreach ($productos as $fila): ?>
            <tr class="<?= $fila['activo'] ? '' : 'inactivo' ?>">
                <td>
                    <?php if ($fila['imagen']): ?>
                        <img src="../img/productos/<?= e($fila['imagen']) ?>" alt="" class="miniatura-tabla">
                    <?php else: ?>
                        <span class="icono-tabla"><?= iconoCategoria($fila['codigo']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= e(campo($fila, 'nombre')) ?></td>
                <td><?= e(campo($fila, 'categoria')) ?></td>
                <td><?= colones($fila['precio']) ?></td>
                <td>
                    <form method="post" class="form-linea">
                        <input type="hidden" name="id_producto" value="<?= $fila['id_producto'] ?>">
                        <input type="number" name="stock" min="0" value="<?= $fila['stock'] ?>" class="input-corto <?= $fila['stock'] <= 5 ? 'campo-error' : '' ?>">
                        <button type="submit" name="ajustar_stock" class="btn btn-borde btn-chico">✓</button>
                    </form>
                </td>
                <td><?= $fila['activo'] ? t('si') : t('no') ?></td>
                <?php if ($esAdmin): ?>
                    <td class="acciones">
                        <a href="?editar=<?= $fila['id_producto'] ?>" class="btn btn-borde btn-chico"><?= t('editar') ?></a>
                        <a href="?eliminar=<?= $fila['id_producto'] ?>" class="btn btn-rojo btn-chico js-confirmar"><?= t('eliminar') ?></a>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<script>const TEXTO_CONFIRMAR = "<?= t('confirmar_eliminar') ?>";</script>
<script src="../js/admin.js"></script>
<?php require '../includes/footer.php'; ?>
