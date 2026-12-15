<?php
require_once '../includes/funciones.php';
exigirRol(['administrador']);

// Se lee el archivo línea por línea y se muestran las 100 más recientes
$archivoLog = CARPETA_LOGS . 'actividad.log';
$lineas = [];

if (file_exists($archivoLog)) {
    $file = fopen($archivoLog, 'r');
    while (!feof($file)) {
        $linea = trim(fgets($file));
        if ($linea != '') {
            $lineas[] = explode(' | ', $linea);
        }
    }
    fclose($file);
}
$lineas = array_slice(array_reverse($lineas), 0, 100);

$titulo = t('nav_bitacora');
$paginaActiva = 'admin-bitacora';
require '../includes/header.php';
require '../includes/menu-admin.php';
?>
<main class="contenedor seccion">
    <h1><?= t('nav_bitacora') ?></h1>
    <p><?= t('bitacora_texto') ?></p>

    <?php if (count($lineas) == 0): ?>
        <p><?= t('sin_datos') ?></p>
    <?php else: ?>
        <table class="tabla">
            <tr><th><?= t('fecha') ?></th><th><?= t('usuario') ?></th><th><?= t('accion') ?></th></tr>
            <?php foreach ($lineas as $linea): ?>
                <tr>
                    <td><?= e($linea[0] ?? '') ?></td>
                    <td><?= e($linea[1] ?? '') ?></td>
                    <td><?= e($linea[2] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</main>
<?php require '../includes/footer.php'; ?>
