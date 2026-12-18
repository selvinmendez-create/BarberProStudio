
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
    header("Location: ../citas.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$estado = $_POST["estado"] ?? "";

if (
    !$id ||
    !in_array($estado, ["Completada", "Cancelada"], true)
) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Solo se pueden modificar citas que estén pendientes.
$sql = "UPDATE citas
        SET estado = ?
        WHERE id = ? AND estado = 'Pendiente'";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("si", $estado, $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    header("Location: ../citas.php?actualizada=1");
} else {
    header("Location: ../citas.php?error=1");
}

exit;
?>
