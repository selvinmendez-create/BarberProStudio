
<?php
session_start();

// Verificar que el usuario sea administrador
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    header("Location: index.php");
    exit;
}

require_once "config/conexion.php";

// Datos del administrador y sección activa
$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "citas";

// Obtener el ID de la cita
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: citas.php?error=1");
    exit;
}

// Buscar la cita pendiente
$sql = "SELECT * FROM citas WHERE id = ? AND estado = 'Pendiente'";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$cita = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cita) {
    header("Location: citas.php?error=1");
    exit;
}

// Obtener clientes
$clientes = $conexion->query(
    "SELECT id, nombre FROM clientes ORDER BY nombre ASC"
);

// Obtener barberos
$barberos = $conexion->query(
    "SELECT id, nombre FROM barberos ORDER BY nombre ASC"
);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar cita - BarberProStudio</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <header class="app-header">
            <div>
                <h1>Editar cita</h1>
                <p>Modifica los datos de la cita seleccionada.</p>
            </div>
        </header>

        <section class="seccion-panel">

            <h2>Información de la cita</h2>

            <form action="acciones/actualizar_cita.php" method="POST">

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$cita["id"]; ?>"
                >

                <label>Seleccionar cliente</label>

                <select name="cliente_id" required>

                    <?php while ($cliente = $clientes->fetch_assoc()): ?>

                        <option
                            value="<?php echo (int)$cliente["id"]; ?>"
                            <?php echo ($cliente["id"] == $cita["cliente_id"]) ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars($cliente["nombre"], ENT_QUOTES, "UTF-8"); ?>
                        </option>

                    <?php endwhile; ?>

                </select>

                <label>Seleccionar barbero</label>

                <select name="barbero_id" required>

                    <?php while ($barbero = $barberos->fetch_assoc()): ?>

                        <option
                            value="<?php echo (int)$barbero["id"]; ?>"
                            <?php echo ($barbero["id"] == $cita["barbero_id"]) ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?>
                        </option>

                    <?php endwhile; ?>

                </select>

                <label>Fecha de la cita</label>

                <input
                    type="date"
                    name="fecha"
                    min="<?php echo date('Y-m-d'); ?>"
                    value="<?php echo htmlspecialchars($cita["fecha"], ENT_QUOTES, "UTF-8"); ?>"
                    required
                >

                <label>Hora de la cita</label>

                <input
                    type="time"
                    name="hora"
                    value="<?php echo htmlspecialchars(substr($cita["hora"], 0, 5), ENT_QUOTES, "UTF-8"); ?>"
                    required
                >

                <label>Servicio solicitado</label>

                <input
                    type="text"
                    name="servicio"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($cita["servicio"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                    required
                >

                <div class="acciones-registro">

                    <button type="submit" class="boton-guardar">
                        Guardar cambios
                    </button>

                    <a href="citas.php" class="boton">
                        Volver a citas
                    </a>

                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
