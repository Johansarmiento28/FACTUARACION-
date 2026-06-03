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
        $nombre    = trim($_POST['nombre'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $telefono  = trim($_POST['telefono'] ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $ciudad    = trim($_POST['ciudad'] ?? '');
        if ($nombre !== '') {
            $stmt = $conexion->prepare("INSERT INTO clientes (nombre, email, telefono, documento, ciudad) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nombre, $email, $telefono, $documento, $ciudad);
            $stmt->execute();
        }

    } elseif ($accion === 'editar') {
        $id        = intval($_POST['id'] ?? 0);
        $nombre    = trim($_POST['nombre'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $telefono  = trim($_POST['telefono'] ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $ciudad    = trim($_POST['ciudad'] ?? '');
        if ($id > 0 && $nombre !== '') {
            $stmt = $conexion->prepare("UPDATE clientes SET nombre=?, email=?, telefono=?, documento=?, ciudad=? WHERE id=?");
            $stmt->bind_param("sssssi", $nombre, $email, $telefono, $documento, $ciudad, $id);
            $stmt->execute();
        }

    } elseif ($accion === 'eliminar') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conexion->prepare("DELETE FROM clientes WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }
}

header("Location: clientes.php");
exit();