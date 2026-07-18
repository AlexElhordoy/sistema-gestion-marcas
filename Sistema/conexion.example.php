<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Copia este archivo como conexion.php y completa tus datos locales.
$host = "localhost";
$user = "TU_USUARIO";
$pass = "TU_CONTRASENA";
$db   = "TU_BASE_DE_DATOS";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_errno) {
    die("Lo sentimos, este sitio web esta experimentando problemas. Error: " . $conn->connect_error);
}

function obtenerUsuarioId(): ?int
{
    if (!empty($_SESSION['usuario_id'])) {
        return (int) $_SESSION['usuario_id'];
    }

    return null;
}

$usuarioId = obtenerUsuarioId();
$auditoriaValor = $usuarioId !== null ? (int) $usuarioId : 'NULL';

if ($auditoriaValor === 'NULL') {
    $conn->query("SET @auditoria_usuario := NULL");
} else {
    $conn->query("SET @auditoria_usuario := {$auditoriaValor}");
}
