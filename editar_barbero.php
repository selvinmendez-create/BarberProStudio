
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

// Nombre del administrador y sección activa
$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "barberos";

// Obtener el ID del barbero
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: barberos.php?error=1");
    exit;
}

// Buscar los datos del barbero
$sql = "SELECT * FROM barberos WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$barbero = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$barbero) {
    header("Location: barberos.php?error=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar barbero - BarberProStudio</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <header class="app-header">
            <div>
                <h1>Editar barbero</h1>
                <p>Modifica la información del barbero registrado.</p>
            </div>
        </header>

        <section class="seccion-panel">

            <h2>Información del barbero</h2>

            <form action="acciones/actualizar_barbero.php" method="POST">

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$barbero["id"]; ?>"
                >

                <label>Nombre completo</label>
                <input
                    type="text"
                    name="nombre"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?>"
                    required
                >

                <label>Teléfono</label>
                <input
                    type="tel"
                    name="telefono"
                    maxlength="20"
                    value="<?php echo htmlspecialchars($barbero["telefono"], ENT_QUOTES, "UTF-8"); ?>"
                    required
                >

                <label>Especialidad</label>
                <input
                    type="text"
                    name="especialidad"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($barbero["especialidad"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                >

                <div class="acciones-registro">

                    <button type="submit" class="boton-guardar">
                        Guardar cambios
                    </button>

                    <a href="barberos.php" class="boton">
                        Volver a barberos
                    </a>

                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
