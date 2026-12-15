<?php
require_once 'includes/funciones.php';
exigirRol(['cliente', 'empleado', 'administrador']);

$idUsuario = usuarioActual()['id'];
$mensaje = '';
$errores = [];

// Actualizar datos personales
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_datos'])) {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $telefono = trim($_POST['telefono']);
    $nuevoIdioma = $_POST['idioma'] == 'en' ? 'en' : 'es';

    if ($nombre == '' || $apellido == '') {
        $errores[] = t('error_nombre');
    } elseif ($telefono != '' && !preg_match('/^[0-9]{4}-?[0-9]{4}$/', $telefono)) {
        $errores[] = t('error_telefono');
    } else {
        $consulta = $conexion->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, telefono = ?, idioma = ?
                                        WHERE id_usuario = ?");
        $consulta->execute([$nombre, $apellido, $telefono, $nuevoIdioma, $idUsuario]);

        $_SESSION['usuario']['nombre'] = $nombre;
        $_SESSION['idioma'] = $nuevoIdioma;
        registrarActividad('Actualizó sus datos');
        header('Location: perfil.php?guardado=1');
        exit;
    }
}

// Cambiar contraseña: primero se verifica la actual
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_contrasena'])) {
    $consulta = $conexion->prepare("SELECT contrasena FROM usuarios WHERE id_usuario = ?");
    $consulta->execute([$idUsuario]);
    $hashActual = $consulta->fetchColumn();

    if (!password_verify($_POST['actual'], $hashActual)) {
        $errores[] = t('error_contrasena_actual');
    } elseif (strlen($_POST['nueva']) < 8) {
        $errores[] = t('error_contrasena');
    } elseif ($_POST['nueva'] != $_POST['confirmar']) {
        $errores[] = t('error_contrasena_confirmar');
    } else {
        $consulta = $conexion->prepare("UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?");
        $consulta->execute([password_hash($_POST['nueva'], PASSWORD_DEFAULT), $idUsuario]);
        registrarActividad('Cambió su contraseña');
        $mensaje = t('contrasena_cambiada');
    }
}

if (isset($_GET['guardado'])) {
    $mensaje = t('registro_guardado');
}

$consulta = $conexion->prepare("SELECT nombre, apellido, correo, telefono, idioma FROM usuarios WHERE id_usuario = ?");
$consulta->execute([$idUsuario]);
$datos = $consulta->fetch();

$titulo = t('mi_perfil');
$paginaActiva = 'perfil';
require 'includes/header.php';
?>
<main class="contenedor seccion">
    <h1><?= t('mi_perfil') ?></h1>

    <?php if ($mensaje): ?><p class="alerta alerta-exito"><?= $mensaje ?></p><?php endif; ?>
    <?php foreach ($errores as $error): ?><p class="alerta alerta-error"><?= $error ?></p><?php endforeach; ?>

    <div class="contacto">
        <form method="post" class="tarjeta formulario">
            <h2><?= t('mis_datos') ?></h2>
            <label><?= t('correo') ?></label>
            <input type="email" value="<?= e($datos['correo']) ?>" disabled>
            <div class="fila-campos">
                <div>
                    <label for="nombre"><?= t('nombre') ?></label>
                    <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>" required>
                </div>
                <div>
                    <label for="apellido"><?= t('apellido') ?></label>
                    <input type="text" id="apellido" name="apellido" value="<?= e($datos['apellido']) ?>" required>
                </div>
            </div>
            <div class="fila-campos">
                <div>
                    <label for="telefono"><?= t('telefono') ?></label>
                    <input type="tel" id="telefono" name="telefono" value="<?= e($datos['telefono']) ?>" placeholder="8888-8888">
                </div>
                <div>
                    <label for="idioma"><?= t('idioma_preferido') ?></label>
                    <select id="idioma" name="idioma">
                        <option value="es" <?= $datos['idioma'] == 'es' ? 'selected' : '' ?>>Español</option>
                        <option value="en" <?= $datos['idioma'] == 'en' ? 'selected' : '' ?>>English</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="guardar_datos" class="btn btn-verde"><?= t('guardar') ?></button>
        </form>

        <form method="post" class="tarjeta info-contacto">
            <h2><?= t('cambiar_contrasena') ?></h2>
            <label for="actual"><?= t('contrasena_actual') ?></label>
            <input type="password" id="actual" name="actual" required>
            <label for="nueva"><?= t('contrasena_nueva') ?></label>
            <input type="password" id="nueva" name="nueva" minlength="8" required>
            <label for="confirmar"><?= t('contrasena_confirmar') ?></label>
            <input type="password" id="confirmar" name="confirmar" minlength="8" required>
            <button type="submit" name="cambiar_contrasena" class="btn btn-borde ancho"><?= t('cambiar_contrasena') ?></button>
        </form>
    </div>
</main>
<?php require 'includes/footer.php'; ?>
