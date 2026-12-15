<?php
require_once __DIR__ . '/config.php';

try {
    $conexion = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4', DB_USUARIO, DB_CLAVE);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // El detalle técnico queda en el log; al visitante solo se le muestra un aviso
    error_log('Error de conexión: ' . $e->getMessage());
    die(MODO_DESARROLLO ? 'Error al conectar con la base de datos: ' . $e->getMessage()
                        : 'El sitio no está disponible en este momento. Intente más tarde.');
}
