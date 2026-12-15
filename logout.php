<?php
require_once 'includes/funciones.php';
registrarActividad('Cerró sesión');

session_unset();
session_destroy();

// Se conserva el idioma que tenía elegido
session_start();
$_SESSION['idioma'] = $idioma;

header('Location: index.php');
exit;
