<?php
require_once 'includes/funciones.php';

$errores = [];
$enviado = false;
$datos = ['nombre' => '', 'correo' => '', 'telefono' => '', 'mensaje' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? '');
    }

    // Validación en el servidor (por si el navegador no ejecuta JavaScript)
    if ($datos['nombre'] == '') {
        $errores['nombre'] = t('error_nombre');
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = t('error_correo');
    }
    if (!preg_match('/^[0-9]{4}-?[0-9]{4}$/', $datos['telefono'])) {
        $errores['telefono'] = t('error_telefono');
    }
    if ($datos['mensaje'] == '') {
        $errores['mensaje'] = t('error_mensaje');
    }

    if (count($errores) == 0) {
        $usuario = usuarioActual();
        $sql = "INSERT INTO consultas (id_usuario, nombre, correo, telefono, mensaje)
                VALUES (?, ?, ?, ?, ?)";
        $consulta = $conexion->prepare($sql);
        $consulta->execute([
            $usuario ? $usuario['id'] : null,
            $datos['nombre'], $datos['correo'], $datos['telefono'], $datos['mensaje']
        ]);
        $enviado = true;
        registrarActividad('Envió una consulta desde el formulario de contacto');
        $datos = ['nombre' => '', 'correo' => '', 'telefono' => '', 'mensaje' => ''];
    }
}

$titulo = t('nav_contacto');
$paginaActiva = 'contacto';
require 'includes/header.php';
?>
<main>
    <section class="cabecera-pagina">
        <div class="contenedor">
            <h1><?= t('contacto_titulo') ?></h1>
            <p><?= t('contacto_texto') ?></p>
        </div>
    </section>

    <section class="contenedor contacto">
        <div class="tarjeta formulario">
            <h2><?= t('envienos_mensaje') ?></h2>
            <p class="nota"><?= t('campos_obligatorios') ?></p>

            <?php if ($enviado): ?>
                <p class="alerta alerta-exito"><?= t('mensaje_enviado') ?></p>
            <?php endif; ?>

            <form id="formContacto" method="post" novalidate>
                <label for="nombre"><?= t('nombre') ?> *</label>
                <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>" placeholder="Ej. María Hernández">
                <small class="error" id="error-nombre"><?= $errores['nombre'] ?? '' ?></small>

                <div class="fila-campos">
                    <div>
                        <label for="correo"><?= t('correo') ?> *</label>
                        <input type="email" id="correo" name="correo" value="<?= e($datos['correo']) ?>" placeholder="nombre@correo.com">
                        <small class="error" id="error-correo"><?= $errores['correo'] ?? '' ?></small>
                    </div>
                    <div>
                        <label for="telefono"><?= t('telefono') ?> *</label>
                        <input type="tel" id="telefono" name="telefono" value="<?= e($datos['telefono']) ?>" placeholder="8888-8888">
                        <small class="error" id="error-telefono"><?= $errores['telefono'] ?? '' ?></small>
                    </div>
                </div>

                <label for="mensaje"><?= t('mensaje') ?> *</label>
                <textarea id="mensaje" name="mensaje" rows="5"><?= e($datos['mensaje']) ?></textarea>
                <small class="error" id="error-mensaje"><?= $errores['mensaje'] ?? '' ?></small>

                <button type="submit" class="btn btn-verde"><?= t('enviar_mensaje') ?></button>
            </form>
        </div>

        <div class="tarjeta info-contacto">
            <h2><?= t('info_contacto') ?></h2>
            <p>📍 <strong><?= t('direccion_titulo') ?>:</strong> <?= t('direccion') ?></p>
            <p>📞 <strong><?= t('telefono') ?>:</strong> 2758-1991</p>
            <p>💬 <strong>WhatsApp:</strong> 6180-9890</p>
            <p>✉️ <strong><?= t('correo') ?>:</strong> farmaciascaribena@gmail.com</p>
            <p>🕗 <strong><?= t('horario_titulo') ?>:</strong> <?= t('horario') ?></p>
            <p>💳 <strong><?= t('metodos_pago') ?>:</strong> <?= t('pago_efectivo') ?>, <?= t('pago_tarjeta') ?>, SINPE Móvil</p>
        </div>
    </section>

    <section class="contenedor seccion">
        <h2><?= t('como_llegar') ?></h2>
        <iframe class="mapa" src="https://maps.google.com/maps?q=Super%20Sam%20Lim%C3%B3n%20Costa%20Rica&z=16&output=embed"
                loading="lazy" title="Mapa"></iframe>
    </section>
</main>
<script>
    const ERRORES = {
        nombre: "<?= t('error_nombre') ?>",
        correo: "<?= t('error_correo') ?>",
        telefono: "<?= t('error_telefono') ?>",
        mensaje: "<?= t('error_mensaje') ?>"
    };
</script>
<script src="js/contacto.js"></script>
<?php require 'includes/footer.php'; ?>
