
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
    header("Location: ../clientes.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$nombre = trim($_POST["nombre"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$correo = trim($_POST["correo"] ?? "");

if (
    !$id || $id < 1 ||
    $nombre === "" ||
    $telefono === "" ||
    strlen($nombre) > 100 ||
    strlen($telefono) > 20 ||
    strlen($correo) > 150 ||
    ($correo !== "" && !filter_var($correo, FILTER_VALIDATE_EMAIL))
) {
    header("Location: ../clientes.php?error=1");
    exit;
}

if ($correo === "") {
    $correo = null;
}

$sql = "UPDATE clientes
        SET nombre = ?, telefono = ?, correo = ?
        WHERE id = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("sssi", $nombre, $telefono, $correo, $id);

if ($stmt->execute() && $stmt->affected_rows >= 0) {
    header("Location: ../clientes.php?actualizado=1");
    exit;
}

header("Location: ../clientes.php?error=1");
exit;
?>
