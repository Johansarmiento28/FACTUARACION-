<?php
$host = 'localhost';
$db   = 'facturacion_db';
$user = 'root';
$pass = '';   // Deja vacío si no tienes contraseña

$conexion = new mysqli($host, $user, $pass, $db);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
$conexion->set_charset("utf8mb4");
?>