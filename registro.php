<?php
require_once 'includes/funciones.php';

$errores = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $correo = trim($_POST['correo']);
    $telefono = trim($_POST['telefono']);
    $contrasena = $_POST['contrasena'];

    if ($nombre == '' || $apellido == '') {
        $errores[] = t('error_nombre');
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = t('error_correo');
    }
    if (strlen($contrasena) < 8) {
        $errores[] = t('error_contrasena');
    }

    // Revisar que el correo no esté registrado
    $consulta = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = ?");
    $consulta->execute([$correo]);
    if ($consulta->fetchColumn() > 0) {
        $errores[] = t('error_correo_existe');
    }

    if (count($errores) == 0) {
        // Todo registro nuevo queda con el rol de cliente
        $idRol = $conexion->query("SELECT id_rol FROM roles WHERE nombre = 'cliente'")->fetchColumn();
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (id_rol, nombre, apellido, correo, telefono, contrasena, idioma)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $consulta = $conexion->prepare($sql);
        $consulta->execute([$idRol, $nombre, $apellido, $correo, $telefono, $hash, $idioma]);

        escribirLog('actividad.log', "$nombre $apellido (cliente) | Se registró con $correo");
        header('Location: login.php?registrado=1');
        exit;
    }
}

$titulo = t('registrarse');
$paginaActiva = '';
require 'includes/header.php';
?>
<main class="contenedor seccion">
    <div class="tarjeta caja-login">
        <h1><?= t('registrarse') ?></h1>
        <?php foreach ($errores as $error): ?>
            <p class="alerta alerta-error"><?= $error ?></p>
        <?php endforeach; ?>
        <form method="post">
            <label for="nombre"><?= t('nombre') ?></label>
            <input type="text" id="nombre" name="nombre" required>
            <label for="apellido"><?= t('apellido') ?></label>
            <input type="text" id="apellido" name="apellido" required>
            <label for="correo"><?= t('correo') ?></label>
            <input type="email" id="correo" name="correo" required>
            <label for="telefono"><?= t('telefono') ?></label>
            <input type="tel" id="telefono" name="telefono" placeholder="8888-8888">
            <label for="contrasena"><?= t('contrasena') ?></label>
            <input type="password" id="contrasena" name="contrasena" minlength="8" required>
            <button type="submit" class="btn btn-verde ancho"><?= t('crear_cuenta') ?></button>
        </form>
    </div>
</main>
<?php require 'includes/footer.php'; ?>
