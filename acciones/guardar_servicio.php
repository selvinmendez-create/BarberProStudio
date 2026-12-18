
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

$nombre = trim($_POST["nombre"] ?? "");
$precio = $_POST["precio"] ?? "";
$descripcion = trim($_POST["descripcion"] ?? "");

if (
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

$sql = "INSERT INTO servicios (nombre, precio, descripcion, estado)
        VALUES (?, ?, ?, 'Activo')";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("sds", $nombre, $precio, $descripcion);

if ($stmt->execute()) {
    header("Location: ../servicios.php?guardado=1");
} else {
    header("Location: ../servicios.php?error=1");
}

$stmt->close();
exit;

