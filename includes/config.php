<?php
// Configuración del sitio.
// En producción (hosting) solo se cambian estos valores, no el resto del código.

// Base de datos
define('DB_HOST', 'localhost');
define('DB_NOMBRE', 'farmacia_caribena');
define('DB_USUARIO', 'root');
define('DB_CLAVE', '');

// true mientras se desarrolla en XAMPP; false al publicar el sitio
define('MODO_DESARROLLO', true);

// Datos del negocio
define('WHATSAPP', '50661809890');

// Minutos sin actividad antes de cerrar la sesión
define('MINUTOS_SESION', 30);

// Imágenes de productos
define('CARPETA_IMAGENES', __DIR__ . '/../img/productos/');
define('TAMANO_MAXIMO_IMAGEN', 2 * 1024 * 1024); // 2 MB

// Carpeta de archivos de registro (logs)
define('CARPETA_LOGS', __DIR__ . '/../logs/');

// Zona horaria de Costa Rica para fechas y registros
date_default_timezone_set('America/Costa_Rica');

// Manejo de errores según el entorno
error_reporting(E_ALL);
ini_set('display_errors', MODO_DESARROLLO ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', CARPETA_LOGS . 'errores.log');
