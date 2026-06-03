<?php
session_start();
include 'config/conexion.php';

if ($_POST) {
    $usuario = trim($_POST['usuario']);
    $password = trim($_POST['password']);

    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Compara tanto texto plano como hash
        if ($password === $row['password'] || password_verify($password, $row['password'])) {
            $_SESSION['usuario_id'] = $row['id'];
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['rol'] = $row['rol'];

            header("Location: dashboard.php");
            exit();
        }
    }

    header("Location: index.php?error=1");
    exit();
}
?>