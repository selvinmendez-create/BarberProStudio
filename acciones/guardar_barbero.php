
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

$nombre = trim($_POST["nombre"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$especialidad = trim($_POST["especialidad"] ?? "");

if (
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

$sql = "INSERT INTO barberos (nombre, telefono, especialidad)
        VALUES (?, ?, ?)";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("sss", $nombre, $telefono, $especialidad);

if ($stmt->execute()) {
    header("Location: ../barberos.php?guardado=1");
    exit;
}

header("Location: ../barberos.php?error=1");
exit;
?>
