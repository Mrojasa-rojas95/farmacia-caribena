<?php
require_once '../includes/funciones.php';
exigirRol(['administrador', 'empleado']);

// Marcar una consulta como atendida
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $consulta = $conexion->prepare("UPDATE consultas SET estado = 'atendida' WHERE id_consulta = ?");
    $consulta->execute([(int) $_POST['id_consulta']]);
    registrarActividad('Marcó como atendida la consulta #' . (int) $_POST['id_consulta']);
}

$consultas = $conexion->query("SELECT * FROM consultas ORDER BY estado DESC, fecha DESC")->fetchAll();

$titulo = t('nav_consultas');
$paginaActiva = 'admin-consultas';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_consultas') ?></h1>

    <?php if (count($consultas) == 0): ?>
        <p><?= t('sin_consultas') ?></p>
    <?php else: ?>
        <table class="tabla">
            <tr>
                <th><?= t('fecha') ?></th>
                <th><?= t('nombre') ?></th>
                <th><?= t('nav_contacto') ?></th>
                <th><?= t('mensaje') ?></th>
                <th><?= t('estado') ?></th>
            </tr>
            <?php foreach ($consultas as $fila): ?>
                <tr>
                    <td><?= fecha($fila['fecha']) ?></td>
                    <td><?= e($fila['nombre']) ?></td>
                    <td><?= e($fila['correo']) ?><br><small><?= e($fila['telefono']) ?></small></td>
                    <td><?= nl2br(e($fila['mensaje'])) ?></td>
                    <td>
                        <?php if ($fila['estado'] == 'pendiente'): ?>
                            <form method="post">
                                <input type="hidden" name="id_consulta" value="<?= $fila['id_consulta'] ?>">
                                <button type="submit" class="btn btn-verde btn-chico"><?= t('marcar_atendida') ?></button>
                            </form>
                        <?php else: ?>
                            <span class="estado estado-entregado"><?= t('estado_atendida') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</main>
<?php require '../includes/footer.php'; ?>
