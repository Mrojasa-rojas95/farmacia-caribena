<?php
session_start();
require_once __DIR__ . '/conexion.php';

// ---------- Registro de errores y actividad (logs) ----------
function escribirLog($archivo, $texto) {
    $linea = date('Y-m-d H:i:s') . ' | ' . $texto . PHP_EOL;
    $file = fopen(CARPETA_LOGS . $archivo, 'a');
    if ($file) {
        fwrite($file, $linea);
        fclose($file);
    }
}

// Guarda quién hizo qué en logs/actividad.log
function registrarActividad($accion) {
    $usuario = $_SESSION['usuario'] ?? null;
    $quien = $usuario ? $usuario['nombre'] . ' (' . $usuario['rol'] . ')' : 'Visitante';
    escribirLog('actividad.log', $quien . ' | ' . $accion);
}

// Manejador propio: los avisos de PHP también se guardan en logs/errores.log
function manejadorErrores($numero, $mensaje, $archivo, $linea) {
    escribirLog('errores.log', "[$numero] $mensaje en " . basename($archivo) . " línea $linea");
    // false = PHP también lo muestra (solo en modo desarrollo)
    return !MODO_DESARROLLO;
}
set_error_handler('manejadorErrores');

// ---------- Cierre de sesión por inactividad ----------
if (isset($_SESSION['usuario'])) {
    if (isset($_SESSION['ultima_actividad']) && time() - $_SESSION['ultima_actividad'] > MINUTOS_SESION * 60) {
        $idiomaGuardado = $_SESSION['idioma'] ?? 'es';
        session_unset();
        $_SESSION['idioma'] = $idiomaGuardado;
        $_SESSION['sesion_expirada'] = true;
    } else {
        $_SESSION['ultima_actividad'] = time();
    }
}

// ---------- Idioma ----------
if (isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'en'])) {
    $_SESSION['idioma'] = $_GET['lang'];

    // Si hay sesión iniciada, se guarda la preferencia del usuario en la BD
    if (isset($_SESSION['usuario'])) {
        $consulta = $conexion->prepare("UPDATE usuarios SET idioma = ? WHERE id_usuario = ?");
        $consulta->execute([$_GET['lang'], $_SESSION['usuario']['id']]);
    }
}
if (!isset($_SESSION['idioma'])) {
    $_SESSION['idioma'] = 'es';
}
$idioma = $_SESSION['idioma'];
$textos = require __DIR__ . '/../lang/' . $idioma . '.php';

// Devuelve el texto traducido según la clave
function t($clave) {
    global $textos;
    return $textos[$clave] ?? $clave;
}

// Devuelve el campo de la BD en el idioma activo (nombre_es o nombre_en)
function campo($fila, $nombre) {
    global $idioma;
    return $fila[$nombre . '_' . $idioma];
}

// Enlace para cambiar de idioma manteniendo la misma página
function enlaceIdioma($nuevo) {
    $parametros = $_GET;
    $parametros['lang'] = $nuevo;
    return '?' . http_build_query($parametros);
}

// ---------- Utilidades ----------
function e($texto) {
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function colones($monto) {
    global $idioma;
    $sep = $idioma == 'es' ? '.' : ',';
    return '₡' . number_format($monto, 0, '', $sep);
}

function fecha($valor) {
    return date('d/m/Y H:i', strtotime($valor));
}

// Ícono que se muestra cuando un producto no tiene foto
function iconoCategoria($codigo) {
    $iconos = [
        'medicamentos' => '💊',
        'venta-libre' => '🩹',
        'cuidado-personal' => '🧴',
        'bebes' => '🍼',
        'vitaminas' => '🍊',
        'equipo-medico' => '🩺'
    ];
    return $iconos[$codigo] ?? '💊';
}

// Sube la foto de un producto y devuelve el nombre del archivo guardado.
// Lanza una excepción si el archivo no es válido.
function subirImagen($archivo) {
    if ($archivo['error'] != UPLOAD_ERR_OK) {
        throw new Exception(t('error_imagen'));
    }
    if ($archivo['size'] > TAMANO_MAXIMO_IMAGEN) {
        throw new Exception(t('error_imagen_tamano'));
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
    // getimagesize confirma que realmente es una imagen y no otro archivo renombrado
    if (!in_array($extension, $permitidas) || @getimagesize($archivo['tmp_name']) === false) {
        throw new Exception(t('error_imagen_tipo'));
    }

    $nombreNuevo = 'producto_' . uniqid() . '.' . $extension;
    if (!move_uploaded_file($archivo['tmp_name'], CARPETA_IMAGENES . $nombreNuevo)) {
        throw new Exception(t('error_imagen'));
    }
    return $nombreNuevo;
}

// Revisa si el producto ya tiene otra promoción activa en esas fechas
function promocionCruzada($promocion) {
    global $conexion;
    $sql = "SELECT COUNT(*) FROM promociones
            WHERE id_producto = ? AND activo = 1 AND id_promocion <> ?
              AND fecha_inicio <= ? AND fecha_fin >= ?";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([$promocion['id_producto'], (int) $promocion['id_promocion'],
                        $promocion['fecha_fin'], $promocion['fecha_inicio']]);
    return $consulta->fetchColumn() > 0;
}

// Cancela un pedido y devuelve las unidades al inventario (todo o nada)
function cancelarPedido($idPedido) {
    global $conexion;
    try {
        $conexion->beginTransaction();

        $consulta = $conexion->prepare("UPDATE pedidos SET estado = 'cancelado' WHERE id_pedido = ?");
        $consulta->execute([$idPedido]);

        $sql = "UPDATE productos p
                INNER JOIN detalle_pedido d ON d.id_producto = p.id_producto
                SET p.stock = p.stock + d.cantidad
                WHERE d.id_pedido = ?";
        $consulta = $conexion->prepare($sql);
        $consulta->execute([$idPedido]);

        $conexion->commit();
        registrarActividad("Canceló el pedido #$idPedido");
        return true;
    } catch (PDOException $e) {
        $conexion->rollBack();
        error_log($e->getMessage());
        return false;
    }
}

// ---------- Sesión y roles ----------
function usuarioActual() {
    return $_SESSION['usuario'] ?? null;
}

function tieneRol($roles) {
    $usuario = usuarioActual();
    return $usuario && in_array($usuario['rol'], $roles);
}

// Si el usuario no tiene alguno de los roles indicados, no puede entrar a la página
function exigirRol($roles) {
    global $conexion;

    // Si la cuenta se desactivó mientras la sesión estaba abierta, se cierra
    if (usuarioActual()) {
        $consulta = $conexion->prepare("SELECT activo FROM usuarios WHERE id_usuario = ?");
        $consulta->execute([usuarioActual()['id']]);
        if ($consulta->fetchColumn() != 1) {
            unset($_SESSION['usuario'], $_SESSION['carrito']);
        }
    }

    if (!usuarioActual()) {
        header('Location: ' . rutaBase() . 'login.php');
        exit;
    }
    if (!tieneRol($roles)) {
        registrarActividad('Intento de acceso sin permiso a ' . basename($_SERVER['PHP_SELF']));
        http_response_code(403);
        die(t('sin_permiso'));
    }
}

// Ruta relativa a la raíz del sitio (las páginas de admin están un nivel abajo)
function rutaBase() {
    return basename(dirname($_SERVER['PHP_SELF'])) == 'admin' ? '../' : '';
}
