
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

$cliente_id = filter_input(INPUT_POST, "cliente_id", FILTER_VALIDATE_INT);
$barbero_id = filter_input(INPUT_POST, "barbero_id", FILTER_VALIDATE_INT);
$servicio_id = filter_input(INPUT_POST, "servicio_id", FILTER_VALIDATE_INT);

$fecha = trim($_POST["fecha"] ?? "");
$hora = trim($_POST["hora"] ?? "");

$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);
$horaValida = DateTime::createFromFormat("!H:i", $hora);

if (
    !$cliente_id ||
    !$barbero_id ||
    !$servicio_id ||
    !$fechaValida ||
    $fechaValida->format("Y-m-d") !== $fecha ||
    !$horaValida ||
    $horaValida->format("H:i") !== $hora ||
    $fecha < date("Y-m-d")
) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Verificar que el cliente exista
$stmt = $conexion->prepare(
    "SELECT id FROM clientes WHERE id = ?"
);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Verificar que el barbero exista
$stmt = $conexion->prepare(
    "SELECT id FROM barberos WHERE id = ?"
);
$stmt->bind_param("i", $barbero_id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../citas.php?error=1");
    exit;
}

// Obtener el servicio y su precio directamente de la base de datos
$stmt = $conexion->prepare(
    "SELECT nombre, precio
     FROM servicios
     WHERE id = ? AND estado = 'Activo'"
);

$stmt->bind_param("i", $servicio_id);
$stmt->execute();

$servicioSeleccionado = $stmt->get_result()->fetch_assoc();

if (!$servicioSeleccionado) {
    header("Location: ../citas.php?error=1");
    exit;
}

$servicio = $servicioSeleccionado["nombre"];
$precio = (float)$servicioSeleccionado["precio"];

// Registrar la cita con el precio del servicio
$sql = "INSERT INTO citas
        (cliente_id, barbero_id, fecha, hora, servicio_id, servicio, precio)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iissisd",
    $cliente_id,
    $barbero_id,
    $fecha,
    $hora,
    $servicio_id,
    $servicio,
    $precio
);

try {

    $stmt->execute();

    header("Location: ../citas.php?guardado=1");
    exit;

} catch (mysqli_sql_exception $e) {

    // Código 1062: el barbero ya tiene una cita en ese horario.
    if ($e->getCode() === 1062) {
        header("Location: ../citas.php?ocupado=1");
    } else {
        header("Location: ../citas.php?error=1");
    }

    exit;
}

?>
