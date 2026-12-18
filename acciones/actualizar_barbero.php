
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
    header("Location: ../barberos.php");
    exit;
}

// Obtener los datos del formulario
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

$nombre = trim($_POST["nombre"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$especialidad = trim($_POST["especialidad"] ?? "");

// Validar los datos
if (
    !$id ||
    $id < 1 ||
    $nombre === "" ||
    $telefono === "" ||
    strlen($nombre) > 100 ||
    strlen($telefono) > 20 ||
    strlen($especialidad) > 100
) {
    header("Location: ../barberos.php?error=1");
    exit;
}

if ($especialidad === "") {
    $especialidad = null;
}

// Actualizar el registro
$sql = "UPDATE barberos
        SET nombre = ?, telefono = ?, especialidad = ?
        WHERE id = ?";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "sssi",
    $nombre,
    $telefono,
    $especialidad,
    $id
);

if ($stmt->execute()) {
    header("Location: ../barberos.php?actualizado=1");
    exit;
}

header("Location: ../barberos.php?error=1");
exit;

?>
