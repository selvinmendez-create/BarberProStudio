
<?php

session_start();

if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    header("Location: ../index.php");
    exit;
}

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../servicios.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: ../servicios.php?error=1");
    exit;
}

$sql = "UPDATE servicios
        SET estado = IF(estado = 'Activo', 'Inactivo', 'Activo')
        WHERE id = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute() && $stmt->affected_rows === 1) {
    header("Location: ../servicios.php?estado=1");
} else {
    header("Location: ../servicios.php?error=1");
}

$stmt->close();
exit;
