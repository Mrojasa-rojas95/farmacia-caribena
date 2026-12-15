<?php
require_once '../includes/funciones.php';
exigirRol(['administrador']);

$mensaje = '';
$error = '';
$servicio = ['id_servicio' => '', 'nombre_es' => '', 'nombre_en' => '',
             'descripcion_es' => '', 'descripcion_en' => '', 'icono' => '💊'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($servicio as $campo => $valor) {
        $servicio[$campo] = trim($_POST[$campo] ?? '');
    }

    // Revisar que ningún campo quede vacío
    $vacios = array_filter($servicio, function ($valor, $campo) {
        return $campo != 'id_servicio' && $valor == '';
    }, ARRAY_FILTER_USE_BOTH);

    if (count($vacios) > 0) {
        $error = t('error_campos');
    } else {
        $valores = [$servicio['nombre_es'], $servicio['nombre_en'], $servicio['descripcion_es'],
                    $servicio['descripcion_en'], $servicio['icono']];
        if ($servicio['id_servicio'] == '') {
            $sql = "INSERT INTO servicios (nombre_es, nombre_en, descripcion_es, descripcion_en, icono)
                    VALUES (?, ?, ?, ?, ?)";
        } else {
            $sql = "UPDATE servicios SET nombre_es = ?, nombre_en = ?, descripcion_es = ?,
                           descripcion_en = ?, icono = ? WHERE id_servicio = ?";
            $valores[] = $servicio['id_servicio'];
        }
        $consulta = $conexion->prepare($sql);
        $consulta->execute($valores);
        registrarActividad('Guardó el servicio ' . $servicio['nombre_es']);
        header('Location: servicios.php?guardado=1');
        exit;
    }
}

if (isset($_GET['eliminar'])) {
    $consulta = $conexion->prepare("DELETE FROM servicios WHERE id_servicio = ?");
    $consulta->execute([(int) $_GET['eliminar']]);
    registrarActividad('Eliminó el servicio #' . (int) $_GET['eliminar']);
    $mensaje = t('registro_eliminado');
}

if (isset($_GET['editar'])) {
    $consulta = $conexion->prepare("SELECT * FROM servicios WHERE id_servicio = ?");
    $consulta->execute([(int) $_GET['editar']]);
    $servicio = $consulta->fetch() ?: $servicio;
}
if (isset($_GET['guardado'])) {
    $mensaje = t('registro_guardado');
}

$servicios = $conexion->query("SELECT * FROM servicios")->fetchAll();

$titulo = t('nav_servicios');
$paginaActiva = 'admin-servicios';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_servicios') ?></h1>

    <?php if ($mensaje): ?><p class="alerta alerta-exito"><?= $mensaje ?></p><?php endif; ?>
    <?php if ($error): ?><p class="alerta alerta-error"><?= $error ?></p><?php endif; ?>

    <form method="post" class="tarjeta form-producto">
        <h2><?= $servicio['id_servicio'] ? t('editar') : t('nuevo_servicio') ?></h2>
        <input type="hidden" name="id_servicio" value="<?= $servicio['id_servicio'] ?>">
        <div class="fila-campos">
            <div>
                <label><?= t('nombre') ?> (ES)</label>
                <input type="text" name="nombre_es" value="<?= e($servicio['nombre_es']) ?>" required>
            </div>
            <div>
                <label><?= t('nombre') ?> (EN)</label>
                <input type="text" name="nombre_en" value="<?= e($servicio['nombre_en']) ?>" required>
            </div>
            <div>
                <label><?= t('icono') ?></label>
                <input type="text" name="icono" value="<?= e($servicio['icono']) ?>" maxlength="10" class="input-corto" required>
            </div>
        </div>
        <div class="fila-campos">
            <div>
                <label><?= t('descripcion') ?> (ES)</label>
                <input type="text" name="descripcion_es" value="<?= e($servicio['descripcion_es']) ?>" required>
            </div>
            <div>
                <label><?= t('descripcion') ?> (EN)</label>
                <input type="text" name="descripcion_en" value="<?= e($servicio['descripcion_en']) ?>" required>
            </div>
        </div>
        <button type="submit" class="btn btn-verde"><?= t('guardar') ?></button>
        <?php if ($servicio['id_servicio']): ?>
            <a href="servicios.php" class="btn btn-borde"><?= t('cancelar') ?></a>
        <?php endif; ?>
    </form>

    <table class="tabla">
        <tr>
            <th></th>
            <th><?= t('nombre') ?></th>
            <th><?= t('descripcion') ?></th>
            <th></th>
        </tr>
        <?php foreach ($servicios as $fila): ?>
            <tr>
                <td class="icono-tabla"><?= $fila['icono'] ?></td>
                <td><?= e(campo($fila, 'nombre')) ?></td>
                <td><?= e(campo($fila, 'descripcion')) ?></td>
                <td class="acciones">
                    <a href="?editar=<?= $fila['id_servicio'] ?>" class="btn btn-borde btn-chico"><?= t('editar') ?></a>
                    <a href="?eliminar=<?= $fila['id_servicio'] ?>" class="btn btn-rojo btn-chico js-confirmar"><?= t('eliminar') ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<script>const TEXTO_CONFIRMAR = "<?= t('confirmar_eliminar') ?>";</script>
<script src="../js/admin.js"></script>
<?php require '../includes/footer.php'; ?>
