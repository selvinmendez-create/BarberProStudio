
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
$nombre = trim($_POST["nombre"] ?? "");
$precio = $_POST["precio"] ?? "";
$descripcion = trim($_POST["descripcion"] ?? "");

if (
    !$id ||
    $id <= 0 ||
    $nombre === "" ||
    strlen($nombre) > 100 ||
    !is_numeric($precio) ||
    (float)$precio <= 0 ||
    (float)$precio > 99999999.99 ||
    strlen($descripcion) > 255
) {
    header("Location: ../servicios.php?error=1");
    exit;
}

$precio = (float)$precio;

$sql = "UPDATE servicios
        SET nombre = ?, precio = ?, descripcion = ?
        WHERE id = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("sdsi", $nombre, $precio, $descripcion, $id);

if ($stmt->execute() && $stmt->affected_rows >= 0) {
    header("Location: ../servicios.php?actualizado=1");
} else {
    header("Location: ../servicios.php?error=1");
}

$stmt->close();
exit;
