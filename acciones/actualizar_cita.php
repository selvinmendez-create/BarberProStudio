```php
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

// Verificar que el formulario se haya enviado
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../citas.php");
    exit;
}

// Obtener los datos del formulario
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$cliente_id = filter_input(INPUT_POST, "cliente_id", FILTER_VALIDATE_INT);
$barbero_id = filter_input(INPUT_POST, "barbero_id", FILTER_VALIDATE_INT);

$fecha = $_POST["fecha"] ?? "";
$hora = $_POST["hora"] ?? "";
$servicio = trim($_POST["servicio"] ?? "");

// Validar los datos
$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);

if (
    !$id || $id < 1 ||
    !$cliente_id || $cliente_id < 1 ||
    !$barbero_id || $barbero_id < 1 ||
    !$fechaValida ||
    $fechaValida->format("Y-m-d") !== $fecha ||
    $fecha < date("Y-m-d") ||
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora) ||
    $servicio === "" ||
    strlen($servicio) > 100
) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Comprobar que la cita exista y siga pendiente
$sql = "SELECT id FROM citas
        WHERE id = ? AND estado = 'Pendiente'";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Comprobar que el cliente exista
$sql = "SELECT id FROM clientes WHERE id = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Comprobar que el barbero exista
$sql = "SELECT id FROM barberos WHERE id = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $barbero_id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Actualizar la cita
$sql = "UPDATE citas
        SET cliente_id = ?,
            barbero_id = ?,
            fecha = ?,
            hora = ?,
            servicio = ?
        WHERE id = ? AND estado = 'Pendiente'";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iisssi",
    $cliente_id,
    $barbero_id,
    $fecha,
    $hora,
    $servicio,
    $id
);

try {

    $stmt->execute();

    header("Location: ../citas.php?reprogramada=1");
    exit;

} catch (mysqli_sql_exception $e) {

    // Error 1062: el barbero ya tiene una cita en ese horario
    if ($e->getCode() == 1062) {
        header("Location: ../citas.php?ocupado=1");
        exit;
    }

    header("Location: ../citas.php?error=1");
    exit;
}

?>
```