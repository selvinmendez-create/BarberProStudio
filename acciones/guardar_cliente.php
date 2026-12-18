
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

$nombre = trim($_POST["nombre"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$correo = trim($_POST["correo"] ?? "");

if ($nombre === "" || $telefono === "" ||
    strlen($nombre) > 100 || strlen($telefono) > 20 ||
    strlen($correo) > 150 ||
    ($correo !== "" && !filter_var($correo, FILTER_VALIDATE_EMAIL))) {

    header("Location: ../clientes.php?error=1");
    exit;
}

if ($correo === "") {
    $correo = null;
}

$sql = "INSERT INTO clientes (nombre, telefono, correo)
        VALUES (?, ?, ?)";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("sss", $nombre, $telefono, $correo);

if ($stmt->execute()) {
    header("Location: ../clientes.php?guardado=1");
    exit;
}

header("Location: ../clientes.php?error=1");
exit;

?>
