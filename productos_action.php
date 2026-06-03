<?php
session_start();
include 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'agregar') {
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = intval($_POST['precio'] ?? 0);

        if ($nombre !== '' && $precio > 0) {
            $stmt = $conexion->prepare("INSERT INTO productos (nombre, precio) VALUES (?, ?)");
            $stmt->bind_param("si", $nombre, $precio);
            $stmt->execute();
        }

    } elseif ($accion === 'editar') {
        $id     = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = intval($_POST['precio'] ?? 0);

        if ($id > 0 && $nombre !== '' && $precio > 0) {
            $stmt = $conexion->prepare("UPDATE productos SET nombre = ?, precio = ? WHERE id = ?");
            $stmt->bind_param("sii", $nombre, $precio, $id);
            $stmt->execute();
        }

    } elseif ($accion === 'eliminar') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conexion->prepare("DELETE FROM productos WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }
}

header("Location: productos.php");
exit();