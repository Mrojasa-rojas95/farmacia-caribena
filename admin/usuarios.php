<?php
require_once '../includes/funciones.php';
exigirRol(['administrador']);

$mensaje = '';
$error = '';
$idPropio = usuarioActual()['id'];
$cuenta = ['id_usuario' => '', 'id_rol' => 2, 'nombre' => '', 'apellido' => '',
            'correo' => '', 'telefono' => '', 'activo' => 1];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($cuenta as $campo => $valor) {
        $cuenta[$campo] = trim($_POST[$campo] ?? '');
    }
    $cuenta['activo'] = isset($_POST['activo']) ? 1 : 0;
    $contrasena = $_POST['contrasena'] ?? '';
    $esNuevo = $cuenta['id_usuario'] == '';

    // El correo no puede estar repetido en otra cuenta
    $consulta = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = ? AND id_usuario <> ?");
    $consulta->execute([$cuenta['correo'], (int) $cuenta['id_usuario']]);

    if ($cuenta['nombre'] == '' || $cuenta['apellido'] == '' || !filter_var($cuenta['correo'], FILTER_VALIDATE_EMAIL)) {
        $error = t('error_campos');
    } elseif ($consulta->fetchColumn() > 0) {
        $error = t('error_correo_existe');
    } elseif (($esNuevo || $contrasena != '') && strlen($contrasena) < 8) {
        $error = t('error_contrasena');
    } elseif ($cuenta['id_usuario'] == $idPropio && ($cuenta['activo'] == 0 || $cuenta['id_rol'] != 1)) {
        // Evita que el administrador se quite el acceso a sí mismo
        $error = t('error_propio_usuario');
    } else {
        if ($esNuevo) {
            $sql = "INSERT INTO usuarios (id_rol, nombre, apellido, correo, telefono, contrasena, activo)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $valores = [$cuenta['id_rol'], $cuenta['nombre'], $cuenta['apellido'], $cuenta['correo'],
                        $cuenta['telefono'], password_hash($contrasena, PASSWORD_DEFAULT), $cuenta['activo']];
        } else {
            $sql = "UPDATE usuarios SET id_rol = ?, nombre = ?, apellido = ?, correo = ?, telefono = ?, activo = ?
                    WHERE id_usuario = ?";
            $valores = [$cuenta['id_rol'], $cuenta['nombre'], $cuenta['apellido'], $cuenta['correo'],
                        $cuenta['telefono'], $cuenta['activo'], $cuenta['id_usuario']];
        }
        $consulta = $conexion->prepare($sql);
        $consulta->execute($valores);

        // Si se escribió una contraseña nueva al editar, se cambia
        if (!$esNuevo && $contrasena != '') {
            $consulta = $conexion->prepare("UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?");
            $consulta->execute([password_hash($contrasena, PASSWORD_DEFAULT), $cuenta['id_usuario']]);
        }

        registrarActividad(($esNuevo ? 'Creó' : 'Editó') . ' el usuario ' . $cuenta['correo']);
        header('Location: usuarios.php?guardado=1');
        exit;
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int) $_GET['eliminar'];
    if ($id == $idPropio) {
        $error = t('error_propio_usuario');
    } else {
        try {
            $consulta = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
            $consulta->execute([$id]);
            registrarActividad("Eliminó el usuario #$id");
            $mensaje = t('registro_eliminado');
        } catch (PDOException $e) {
            // Tiene pedidos: no se borra para no perder el historial, solo se desactiva
            $consulta = $conexion->prepare("UPDATE usuarios SET activo = 0 WHERE id_usuario = ?");
            $consulta->execute([$id]);
            registrarActividad("Desactivó el usuario #$id (tiene pedidos)");
            $mensaje = t('usuario_desactivado');
        }
    }
}

if (isset($_GET['editar'])) {
    $consulta = $conexion->prepare("SELECT id_usuario, id_rol, nombre, apellido, correo, telefono, activo
                                    FROM usuarios WHERE id_usuario = ?");
    $consulta->execute([(int) $_GET['editar']]);
    $cuenta = $consulta->fetch() ?: $cuenta;
}
if (isset($_GET['guardado'])) {
    $mensaje = t('registro_guardado');
}

$roles = $conexion->query("SELECT * FROM roles")->fetchAll();
$usuarios = $conexion->query("SELECT u.*, r.nombre AS rol FROM usuarios u
                              INNER JOIN roles r ON r.id_rol = u.id_rol
                              ORDER BY r.id_rol, u.nombre")->fetchAll();

$titulo = t('nav_usuarios');
$paginaActiva = 'admin-usuarios';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_usuarios') ?></h1>

    <?php if ($mensaje): ?><p class="alerta alerta-exito"><?= $mensaje ?></p><?php endif; ?>
    <?php if ($error): ?><p class="alerta alerta-error"><?= $error ?></p><?php endif; ?>

    <form method="post" class="tarjeta form-producto">
        <h2><?= $cuenta['id_usuario'] ? t('editar') : t('nuevo_usuario') ?></h2>
        <input type="hidden" name="id_usuario" value="<?= $cuenta['id_usuario'] ?>">
        <div class="fila-campos">
            <div>
                <label><?= t('nombre') ?></label>
                <input type="text" name="nombre" value="<?= e($cuenta['nombre']) ?>" required>
            </div>
            <div>
                <label><?= t('apellido') ?></label>
                <input type="text" name="apellido" value="<?= e($cuenta['apellido']) ?>" required>
            </div>
            <div>
                <label><?= t('rol') ?></label>
                <select name="id_rol">
                    <?php foreach ($roles as $rol): ?>
                        <option value="<?= $rol['id_rol'] ?>" <?= $rol['id_rol'] == $cuenta['id_rol'] ? 'selected' : '' ?>><?= t('rol_' . $rol['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fila-campos">
            <div>
                <label><?= t('correo') ?></label>
                <input type="email" name="correo" value="<?= e($cuenta['correo']) ?>" required>
            </div>
            <div>
                <label><?= t('telefono') ?></label>
                <input type="tel" name="telefono" value="<?= e($cuenta['telefono']) ?>">
            </div>
            <div>
                <label><?= t('contrasena') ?> <?= $cuenta['id_usuario'] ? '(' . t('dejar_vacio') . ')' : '' ?></label>
                <input type="password" name="contrasena" minlength="8" <?= $cuenta['id_usuario'] ? '' : 'required' ?>>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="activo" <?= $cuenta['activo'] ? 'checked' : '' ?>> <?= t('activo') ?></label>
        <button type="submit" class="btn btn-verde"><?= t('guardar') ?></button>
        <?php if ($cuenta['id_usuario']): ?>
            <a href="usuarios.php" class="btn btn-borde"><?= t('cancelar') ?></a>
        <?php endif; ?>
    </form>

    <table class="tabla">
        <tr>
            <th><?= t('nombre') ?></th>
            <th><?= t('correo') ?></th>
            <th><?= t('rol') ?></th>
            <th><?= t('activo') ?></th>
            <th><?= t('registro') ?></th>
            <th></th>
        </tr>
        <?php foreach ($usuarios as $fila): ?>
            <tr class="<?= $fila['activo'] ? '' : 'inactivo' ?>">
                <td><?= e($fila['nombre'] . ' ' . $fila['apellido']) ?></td>
                <td><?= e($fila['correo']) ?></td>
                <td><?= t('rol_' . $fila['rol']) ?></td>
                <td><?= $fila['activo'] ? t('si') : t('no') ?></td>
                <td><?= date('d/m/Y', strtotime($fila['fecha_registro'])) ?></td>
                <td class="acciones">
                    <a href="?editar=<?= $fila['id_usuario'] ?>" class="btn btn-borde btn-chico"><?= t('editar') ?></a>
                    <?php if ($fila['id_usuario'] != $idPropio): ?>
                        <a href="?eliminar=<?= $fila['id_usuario'] ?>" class="btn btn-rojo btn-chico js-confirmar"><?= t('eliminar') ?></a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<script>const TEXTO_CONFIRMAR = "<?= t('confirmar_eliminar') ?>";</script>
<script src="../js/admin.js"></script>
<?php require '../includes/footer.php'; ?>
