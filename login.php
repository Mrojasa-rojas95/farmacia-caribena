<?php
require_once 'includes/funciones.php';

$error = '';
$intentos = $_SESSION['intentos_login'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $intentos >= 5 && time() < ($_SESSION['bloqueo_hasta'] ?? 0)) {
    // Después de 5 intentos fallidos se espera 5 minutos
    $error = t('error_bloqueo');
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $correo = trim($_POST['correo']);
    $contrasena = $_POST['contrasena'];

    $sql = "SELECT u.id_usuario, u.nombre, u.contrasena, u.activo, u.idioma, r.nombre AS rol
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            WHERE u.correo = ?";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([$correo]);
    $usuario = $consulta->fetch();

    if ($usuario && $usuario['activo'] == 1 && password_verify($contrasena, $usuario['contrasena'])) {
        // Si PHP recomienda un algoritmo más nuevo, se actualiza el hash guardado
        if (password_needs_rehash($usuario['contrasena'], PASSWORD_DEFAULT)) {
            $consulta = $conexion->prepare("UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?");
            $consulta->execute([password_hash($contrasena, PASSWORD_DEFAULT), $usuario['id_usuario']]);
        }

        session_regenerate_id(true);
        unset($_SESSION['intentos_login'], $_SESSION['bloqueo_hasta']);
        $_SESSION['ultima_actividad'] = time();
        $_SESSION['usuario'] = [
            'id' => $usuario['id_usuario'],
            'nombre' => $usuario['nombre'],
            'rol' => $usuario['rol']
        ];
        $_SESSION['idioma'] = $usuario['idioma'];
        registrarActividad('Inició sesión');

        // Cada rol entra a su página principal
        if ($usuario['rol'] == 'cliente') {
            header('Location: productos.php');
        } else {
            header('Location: admin/index.php');
        }
        exit;
    } else {
        $_SESSION['intentos_login'] = $intentos + 1;
        if ($_SESSION['intentos_login'] >= 5) {
            $_SESSION['bloqueo_hasta'] = time() + 5 * 60;
        }
        escribirLog('actividad.log', 'Visitante | Intento fallido de inicio de sesión con ' . $correo);
        $error = t('error_login');
    }
}

$titulo = t('nav_ingresar');
$paginaActiva = '';
require 'includes/header.php';
?>
<main class="contenedor seccion">
    <div class="tarjeta caja-login">
        <h1><?= t('nav_ingresar') ?></h1>
        <?php if (isset($_GET['registrado'])): ?>
            <p class="alerta alerta-exito"><?= t('registro_exitoso') ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="alerta alerta-error"><?= $error ?></p>
        <?php endif; ?>
        <form method="post">
            <label for="correo"><?= t('correo') ?></label>
            <input type="email" id="correo" name="correo" required>
            <label for="contrasena"><?= t('contrasena') ?></label>
            <input type="password" id="contrasena" name="contrasena" required>
            <button type="submit" class="btn btn-verde ancho"><?= t('nav_ingresar') ?></button>
        </form>
        <p class="nota"><?= t('sin_cuenta') ?> <a href="registro.php"><?= t('registrarse') ?></a></p>
    </div>
</main>
<?php require 'includes/footer.php'; ?>
